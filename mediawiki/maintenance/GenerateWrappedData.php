<?php
/**
 * Generates the precomputed WikiOasis Wrapped statistics for the current wiki
 * and writes them out as a .sql file that can be imported into the central
 * Wrapped database (see the Laravel app's database/migrations).
 *
 * Intended home: WikiOasisMagic/maintenance/GenerateWrappedData.php
 *
 * Usage (once per wiki):
 *   php run.php WikiOasisMagic:GenerateWrappedData --wiki=examplewiki --year=2026 \
 *       --output=/srv/wrapped/2026/examplewiki.sql
 *
 * And once more on the central wiki with --global to export network-wide
 * data (global groups, global locks, global blocks):
 *   php run.php WikiOasisMagic:GenerateWrappedData --wiki=metawiki --year=2026 --global \
 *       --output=/srv/wrapped/2026/_global.sql
 *
 * Every file is idempotent: it deletes this wiki's rows for the year before
 * inserting, so re-running and re-importing is safe.
 *
 * All read queries go to a replica. Timestamps are bucketed in UTC; the app
 * shifts them into the user's timezone (stored from their preferences).
 */

namespace WikiOasis\WikiOasisMagic\Maintenance;

use Maintenance;
use MediaWiki\Extension\CentralAuth\CentralAuthServices;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;
use MediaWiki\WikiMap\WikiMap;
use Wikimedia\Rdbms\IReadableDatabase;

$IP = getenv( 'MW_INSTALL_PATH' );
if ( $IP === false ) {
	$IP = __DIR__ . '/../../..';
}
require_once "$IP/maintenance/Maintenance.php";

class GenerateWrappedData extends Maintenance {

	/** Tags MediaWiki core adds to edits that revert something. */
	private const REVERT_TAGS = [ 'mw-rollback', 'mw-undo', 'mw-manual-revert' ];

	/** Tag MediaWiki core adds to an edit once it has been reverted. */
	private const REVERTED_TAG = 'mw-reverted';

	/** Groups that make someone count as an admin on a wiki. */
	private const ADMIN_GROUPS = [ 'sysop' ];

	/** Users in these groups are skipped entirely. */
	private const EXCLUDED_GROUPS = [ 'bot' ];

	/** Number of bytes needed for a 366-day bitmap. */
	private const DAY_BYTES = 46;

	private IReadableDatabase $dbr;
	private string $start;
	private string $end;
	private int $year;

	/** @var array<int,array> Per local user id */
	private array $stats = [];

	/** @var array<int,int[]> local user id => page ids created this year */
	private array $createdPages = [];

	/** @var array<int,string[]> local user id => file titles uploaded this year */
	private array $uploadedFiles = [];

	/** @var array<int,int> local user id => actor id */
	private array $actorIds = [];

	public function __construct() {
		parent::__construct();
		$this->addDescription( 'Export precomputed WikiOasis Wrapped stats for this wiki as SQL.' );
		$this->addOption( 'year', 'Year to export (defaults to the current year)', false, true );
		$this->addOption( 'output', 'File to write SQL to (defaults to ./wrapped-<wiki>-<year>.sql)', false, true );
		$this->addOption( 'global', 'Also export network-wide data (run on the central wiki only)' );
		$this->setBatchSize( 1000 );
	}

	public function execute() {
		$this->year = (int)$this->getOption( 'year', gmdate( 'Y' ) );
		$this->start = sprintf( '%04d0101000000', $this->year );
		$this->end = sprintf( '%04d0101000000', $this->year + 1 );
		$this->dbr = $this->getReplicaDB();

		$wikiId = WikiMap::getCurrentWikiId();
		$output = $this->getOption( 'output', "wrapped-$wikiId-{$this->year}.sql" );

		$this->output( "Collecting {$this->year} stats for $wikiId...\n" );

		$excluded = $this->usersInGroups( self::EXCLUDED_GROUPS );
		$admins = $this->usersInGroups( self::ADMIN_GROUPS );

		$this->collectRevisions( $excluded );
		$this->collectLogs( $excluded );
		$this->collectPagesWithOtherEditors();
		$this->collectWidelyUsedFiles();
		$this->collectTimezones();
		$this->markTopContributor();

		foreach ( $this->stats as $userId => &$row ) {
			$row['is_admin'] = isset( $admins[$userId] ) ? 1 : 0;
		}
		unset( $row );

		$centralIds = $this->centralIds( array_column( $this->stats, 'user_name' ) );

		$sql = $this->buildWikiSql( $wikiId, $centralIds );

		if ( $this->hasOption( 'global' ) ) {
			$sql .= $this->buildGlobalSql();
		}

		if ( file_put_contents( $output, $sql ) === false ) {
			$this->fatalError( "Could not write to $output" );
		}

		$this->output( sprintf( "Wrote %d users to %s\n", count( $this->stats ), $output ) );
	}

	/**
	 * Walk every revision made this year, in rev_id batches.
	 *
	 * @param array<int,true> $excluded
	 */
	private function collectRevisions( array $excluded ): void {
		[ $minId, $maxId ] = $this->revisionRange();
		if ( !$minId ) {
			$this->output( "No revisions this year.\n" );
			return;
		}

		$tagIds = $this->tagIds( array_merge( self::REVERT_TAGS, [ self::REVERTED_TAG ] ) );
		$revertedTagId = $tagIds[self::REVERTED_TAG] ?? null;
		$revertTagIds = array_values( array_intersect_key( $tagIds, array_flip( self::REVERT_TAGS ) ) );

		$batch = $this->getBatchSize();
		for ( $from = $minId; $from <= $maxId; $from += $batch ) {
			$to = min( $from + $batch - 1, $maxId );

			$rows = $this->dbr->newSelectQueryBuilder()
				->select( [
					'rev_id' => 'r.rev_id',
					'rev_timestamp' => 'r.rev_timestamp',
					'rev_len' => 'r.rev_len',
					'rev_parent_id' => 'r.rev_parent_id',
					'rev_page' => 'r.rev_page',
					'rev_actor' => 'r.rev_actor',
					'parent_len' => 'p.rev_len',
					'actor_user',
					'actor_name',
					'page_namespace',
					'page_title',
				] )
				->from( 'revision', 'r' )
				->join( 'actor', null, 'actor_id = r.rev_actor' )
				->join( 'page', null, 'page_id = r.rev_page' )
				->leftJoin( 'revision', 'p', 'p.rev_id = r.rev_parent_id' )
				->where( [
					$this->dbr->expr( 'r.rev_id', '>=', $from ),
					$this->dbr->expr( 'r.rev_id', '<=', $to ),
					$this->dbr->expr( 'r.rev_timestamp', '>=', $this->start ),
					$this->dbr->expr( 'r.rev_timestamp', '<', $this->end ),
					$this->dbr->expr( 'actor_user', '!=', null ),
				] )
				->caller( __METHOD__ )
				->fetchResultSet();

			$revIds = [];
			foreach ( $rows as $row ) {
				$revIds[] = (int)$row->rev_id;
			}
			$tags = $this->tagsFor( $revIds, array_filter( array_merge( $revertTagIds, [ $revertedTagId ] ) ) );

			foreach ( $rows as $row ) {
				$userId = (int)$row->actor_user;
				if ( isset( $excluded[$userId] ) ) {
					continue;
				}

				$s = &$this->userStats( $userId, $row->actor_name );
				$this->actorIds[$userId] = (int)$row->rev_actor;

				$s['edits']++;
				$delta = (int)$row->rev_len - (int)( $row->parent_len ?? 0 );
				if ( $delta > 0 ) {
					$s['bytes_added'] += $delta;
				} else {
					$s['bytes_removed'] -= $delta;
				}

				if ( (int)$row->rev_parent_id === 0 ) {
					$s['pages_created']++;
					$this->createdPages[$userId][] = (int)$row->rev_page;
				}
				if ( (int)$row->page_namespace === NS_FILE ) {
					$s['file_edits']++;
				}

				if ( $delta > $s['biggest_edit_bytes'] ) {
					$s['biggest_edit_bytes'] = $delta;
					$s['biggest_edit_rev'] = (int)$row->rev_id;
					$s['biggest_edit_page'] = Title::makeTitle(
						(int)$row->page_namespace,
						$row->page_title
					)->getPrefixedText();
				}

				$revTags = $tags[(int)$row->rev_id] ?? [];
				if ( array_intersect( $revTags, $revertTagIds ) ) {
					$s['reverts_made']++;
				}
				if ( $revertedTagId !== null && in_array( $revertedTagId, $revTags, true ) ) {
					$s['edits_reverted']++;
				}

				$this->recordActivity( $s, $row->rev_timestamp, true );
				unset( $s );
			}

			$this->output( "  revisions $from-$to\n" );
		}
	}

	/**
	 * Uploads and admin actions from the logging table.
	 *
	 * @param array<int,true> $excluded
	 */
	private function collectLogs( array $excluded ): void {
		$wanted = [
			'upload' => [ 'upload', 'overwrite' ],
			'patrol' => [ 'patrol' ],
			'block' => [ 'block' ],
			'delete' => [ 'delete' ],
			'protect' => [ 'protect' ],
		];

		$lastId = 0;
		do {
			$rows = $this->dbr->newSelectQueryBuilder()
				->select( [ 'log_id', 'log_type', 'log_action', 'log_timestamp', 'log_title', 'log_actor', 'actor_user', 'actor_name' ] )
				->from( 'logging' )
				->join( 'actor', null, 'actor_id = log_actor' )
				->where( [
					$this->dbr->expr( 'log_id', '>', $lastId ),
					$this->dbr->expr( 'log_timestamp', '>=', $this->start ),
					$this->dbr->expr( 'log_timestamp', '<', $this->end ),
					'log_type' => array_keys( $wanted ),
					$this->dbr->expr( 'actor_user', '!=', null ),
				] )
				->orderBy( 'log_id' )
				->limit( $this->getBatchSize() )
				->caller( __METHOD__ )
				->fetchResultSet();

			foreach ( $rows as $row ) {
				$lastId = (int)$row->log_id;
				$userId = (int)$row->actor_user;
				if ( isset( $excluded[$userId] ) || !in_array( $row->log_action, $wanted[$row->log_type], true ) ) {
					continue;
				}

				$s = &$this->userStats( $userId, $row->actor_name );
				$this->actorIds[$userId] ??= (int)$row->log_actor;

				switch ( $row->log_type ) {
					case 'upload':
						$s['uploads']++;
						if ( $row->log_action === 'upload' ) {
							$this->uploadedFiles[$userId][] = $row->log_title;
						}
						break;
					case 'patrol':
						$s['patrols']++;
						break;
					case 'block':
						$s['blocks']++;
						break;
					case 'delete':
						$s['deletes']++;
						break;
					case 'protect':
						$s['protects']++;
						break;
				}

				// Log actions count towards streaks, but not the hourly chart.
				$this->recordActivity( $s, $row->log_timestamp, false );
				unset( $s );
			}
		} while ( $rows->numRows() === $this->getBatchSize() );
	}

	/**
	 * For pages each user started this year: how many now have 5+ other editors.
	 */
	private function collectPagesWithOtherEditors(): void {
		foreach ( $this->createdPages as $userId => $pageIds ) {
			$count = 0;
			foreach ( array_chunk( array_unique( $pageIds ), 500 ) as $chunk ) {
				$count += $this->dbr->newSelectQueryBuilder()
					->select( 'rev_page' )
					->from( 'revision' )
					->where( [
						'rev_page' => $chunk,
						$this->dbr->expr( 'rev_actor', '!=', $this->actorIds[$userId] ),
					] )
					->groupBy( 'rev_page' )
					->having( 'COUNT(DISTINCT rev_actor) >= 5' )
					->caller( __METHOD__ )
					->fetchResultSet()
					->numRows();
			}
			$this->stats[$userId]['pages_started_5plus'] = $count;
		}
	}

	/**
	 * For files each user uploaded this year: how many are used on 3+ pages.
	 */
	private function collectWidelyUsedFiles(): void {
		// imagelinks moved to linktarget in newer MediaWiki versions.
		$useLinkTarget = $this->dbr->fieldExists( 'imagelinks', 'il_target_id', __METHOD__ );

		foreach ( $this->uploadedFiles as $userId => $titles ) {
			$count = 0;
			foreach ( array_chunk( array_unique( $titles ), 500 ) as $chunk ) {
				$qb = $this->dbr->newSelectQueryBuilder()->from( 'imagelinks' );
				if ( $useLinkTarget ) {
					$qb->select( 'lt_title' )
						->join( 'linktarget', null, 'lt_id = il_target_id' )
						->where( [ 'lt_namespace' => NS_FILE, 'lt_title' => $chunk ] )
						->groupBy( 'lt_title' );
				} else {
					$qb->select( 'il_to' )
						->where( [ 'il_to' => $chunk ] )
						->groupBy( 'il_to' );
				}
				$count += $qb->having( 'COUNT(DISTINCT il_from) >= 3' )
					->caller( __METHOD__ )
					->fetchResultSet()
					->numRows();
			}
			$this->stats[$userId]['files_used_3plus'] = $count;
		}
	}

	/**
	 * Read each user's timezone preference so the app can show local hours.
	 * Format is "ZoneInfo|60|Europe/London", "Offset|60" or "System|0".
	 */
	private function collectTimezones(): void {
		foreach ( array_chunk( array_keys( $this->stats ), 500 ) as $chunk ) {
			$rows = $this->dbr->newSelectQueryBuilder()
				->select( [ 'up_user', 'up_value' ] )
				->from( 'user_properties' )
				->where( [ 'up_user' => $chunk, 'up_property' => 'timecorrection' ] )
				->caller( __METHOD__ )
				->fetchResultSet();

			foreach ( $rows as $row ) {
				$parts = explode( '|', (string)$row->up_value );
				if ( isset( $parts[1] ) && is_numeric( $parts[1] ) ) {
					$this->stats[(int)$row->up_user]['tz_offset'] = (int)$parts[1];
				}
			}
		}
	}

	private function markTopContributor(): void {
		$topId = null;
		$topEdits = 0;
		foreach ( $this->stats as $userId => $s ) {
			if ( $s['edits'] > $topEdits ) {
				$topEdits = $s['edits'];
				$topId = $userId;
			}
		}
		if ( $topId !== null ) {
			$this->stats[$topId]['top_contributor'] = 1;
		}
	}

	private function buildWikiSql( string $wikiId, array $centralIds ): string {
		$config = $this->getConfig();
		$q = fn ( $v ) => $this->dbr->addQuotes( $v );

		$columns = [
			'year', 'wiki', 'wiki_name', 'wiki_url', 'central_id', 'user_name',
			'edits', 'pages_created', 'uploads', 'file_edits', 'reverts_made', 'edits_reverted',
			'bytes_added', 'bytes_removed', 'biggest_edit_bytes', 'biggest_edit_page', 'biggest_edit_rev',
			'months', 'hour_week', 'active_days',
			'patrols', 'blocks', 'deletes', 'protects', 'is_admin',
			'pages_started_5plus', 'files_used_3plus', 'top_contributor', 'tz_offset',
		];

		$sql = $this->header( $wikiId );
		$sql .= sprintf(
			"DELETE FROM wiki_user_stats WHERE year = %d AND wiki = %s;\n",
			$this->year,
			$q( $wikiId )
		);

		$values = [];
		foreach ( $this->stats as $s ) {
			$values[] = '(' . implode( ', ', [
				$this->year,
				$q( $wikiId ),
				$q( $config->get( 'Sitename' ) ),
				$q( $config->get( 'Server' ) ),
				(int)( $centralIds[$s['user_name']] ?? 0 ),
				$q( $s['user_name'] ),
				$s['edits'],
				$s['pages_created'],
				$s['uploads'],
				$s['file_edits'],
				$s['reverts_made'],
				$s['edits_reverted'],
				$s['bytes_added'],
				$s['bytes_removed'],
				$s['biggest_edit_bytes'],
				$s['biggest_edit_page'] === null ? 'NULL' : $q( $s['biggest_edit_page'] ),
				$s['biggest_edit_rev'] ?? 'NULL',
				$q( json_encode( $s['months'] ) ),
				$q( json_encode( $s['hour_week'] ) ),
				$q( bin2hex( pack( 'C*', ...$s['active_days'] ) ) ),
				$s['patrols'],
				$s['blocks'],
				$s['deletes'],
				$s['protects'],
				$s['is_admin'],
				$s['pages_started_5plus'],
				$s['files_used_3plus'],
				$s['top_contributor'],
				$s['tz_offset'] ?? 'NULL',
			] ) . ')';
		}

		foreach ( array_chunk( $values, 100 ) as $chunk ) {
			$sql .= 'INSERT INTO wiki_user_stats (' . implode( ', ', $columns ) . ") VALUES\n"
				. implode( ",\n", $chunk ) . ";\n";
		}

		return $sql . "COMMIT;\n";
	}

	/**
	 * Network-wide data: global groups (from CentralAuth), global locks and
	 * global blocks (from the central wiki's logs).
	 */
	private function buildGlobalSql(): string {
		$users = [];

		if ( class_exists( CentralAuthServices::class ) ) {
			$cadb = CentralAuthServices::getDatabaseManager()->getCentralReplicaDB();
			$rows = $cadb->newSelectQueryBuilder()
				->select( [ 'gu_id', 'gu_name', 'gug_group' ] )
				->from( 'global_user_groups' )
				->join( 'globaluser', null, 'gu_id = gug_user' )
				->where( $cadb->orExpr( [
					$cadb->expr( 'gug_expiry', '=', null ),
					$cadb->expr( 'gug_expiry', '>', $cadb->timestamp() ),
				] ) )
				->caller( __METHOD__ )
				->fetchResultSet();
			foreach ( $rows as $row ) {
				$u = &$this->globalUser( $users, $row->gu_name );
				$u['central_id'] = (int)$row->gu_id;
				$u['groups'][] = $row->gug_group;
				unset( $u );
			}
		} else {
			$this->output( "CentralAuth not loaded; skipping global groups.\n" );
		}

		$rows = $this->dbr->newSelectQueryBuilder()
			->select( [ 'log_type', 'log_action', 'log_params', 'actor_name' ] )
			->from( 'logging' )
			->join( 'actor', null, 'actor_id = log_actor' )
			->where( [
				$this->dbr->expr( 'log_timestamp', '>=', $this->start ),
				$this->dbr->expr( 'log_timestamp', '<', $this->end ),
				'log_type' => [ 'globalauth', 'gblblock' ],
			] )
			->caller( __METHOD__ )
			->fetchResultSet();

		foreach ( $rows as $row ) {
			if ( $row->log_type === 'globalauth' && $row->log_action === 'setstatus' && $this->addsLock( $row->log_params ) ) {
				$u = &$this->globalUser( $users, $row->actor_name );
				$u['locks']++;
				unset( $u );
			} elseif ( $row->log_type === 'gblblock' && in_array( $row->log_action, [ 'gblock', 'gblock2' ], true ) ) {
				$u = &$this->globalUser( $users, $row->actor_name );
				$u['blocks']++;
				unset( $u );
			}
		}

		$centralIds = $this->centralIds( array_keys( $users ) );
		$q = fn ( $v ) => $this->dbr->addQuotes( $v );

		$sql = "\n-- Network-wide data\nSTART TRANSACTION;\n";
		$sql .= sprintf( "DELETE FROM global_user_stats WHERE year = %d;\n", $this->year );

		$values = [];
		foreach ( $users as $name => $u ) {
			$values[] = sprintf(
				'(%d, %d, %s, %s, %d, %d)',
				$this->year,
				$u['central_id'] ?: (int)( $centralIds[$name] ?? 0 ),
				$q( $name ),
				$q( implode( ',', array_unique( $u['groups'] ) ) ),
				$u['locks'],
				$u['blocks']
			);
		}
		foreach ( array_chunk( $values, 100 ) as $chunk ) {
			$sql .= "INSERT INTO global_user_stats (year, central_id, user_name, global_groups, global_locks, global_blocks) VALUES\n"
				. implode( ",\n", $chunk ) . ";\n";
		}

		return $sql . "COMMIT;\n";
	}

	private function addsLock( ?string $params ): bool {
		$params = \LogEntryBase::extractParams( (string)$params );
		foreach ( $params as $key => $value ) {
			if ( str_contains( (string)$key, 'added' ) && in_array( 'locked', (array)$value, true ) ) {
				return true;
			}
		}
		// Very old entries store "locked|..." as a plain string.
		return is_array( $params ) && isset( $params[0] ) && str_contains( (string)$params[0], 'locked' );
	}

	private function &globalUser( array &$users, string $name ): array {
		$users[$name] ??= [ 'central_id' => 0, 'groups' => [], 'locks' => 0, 'blocks' => 0 ];
		return $users[$name];
	}

	private function &userStats( int $userId, string $name ): array {
		$this->stats[$userId] ??= [
			'user_name' => $name,
			'edits' => 0,
			'pages_created' => 0,
			'uploads' => 0,
			'file_edits' => 0,
			'reverts_made' => 0,
			'edits_reverted' => 0,
			'bytes_added' => 0,
			'bytes_removed' => 0,
			'biggest_edit_bytes' => 0,
			'biggest_edit_page' => null,
			'biggest_edit_rev' => null,
			'months' => array_fill( 0, 12, 0 ),
			'hour_week' => array_fill( 0, 168, 0 ),
			'active_days' => array_fill( 0, self::DAY_BYTES, 0 ),
			'patrols' => 0,
			'blocks' => 0,
			'deletes' => 0,
			'protects' => 0,
			'is_admin' => 0,
			'pages_started_5plus' => 0,
			'files_used_3plus' => 0,
			'top_contributor' => 0,
			'tz_offset' => null,
		];
		return $this->stats[$userId];
	}

	private function recordActivity( array &$s, string $timestamp, bool $isEdit ): void {
		$unix = (int)wfTimestamp( TS_UNIX, $timestamp );
		$dayOfYear = (int)gmdate( 'z', $unix );
		$s['active_days'][intdiv( $dayOfYear, 8 )] |= 1 << ( $dayOfYear % 8 );

		if ( $isEdit ) {
			$s['months'][(int)gmdate( 'n', $unix ) - 1]++;
			// Monday = 0, hour 0-23, UTC.
			$s['hour_week'][( (int)gmdate( 'N', $unix ) - 1 ) * 24 + (int)gmdate( 'G', $unix )]++;
		}
	}

	/** @return array{0:int,1:int} */
	private function revisionRange(): array {
		$min = $this->dbr->newSelectQueryBuilder()
			->select( 'MIN(rev_id)' )
			->from( 'revision' )
			->where( $this->dbr->expr( 'rev_timestamp', '>=', $this->start ) )
			->caller( __METHOD__ )
			->fetchField();
		$max = $this->dbr->newSelectQueryBuilder()
			->select( 'MAX(rev_id)' )
			->from( 'revision' )
			->where( $this->dbr->expr( 'rev_timestamp', '<', $this->end ) )
			->caller( __METHOD__ )
			->fetchField();
		return [ (int)$min, (int)$max ];
	}

	/** @return array<string,int> tag name => ctd_id */
	private function tagIds( array $names ): array {
		$rows = $this->dbr->newSelectQueryBuilder()
			->select( [ 'ctd_id', 'ctd_name' ] )
			->from( 'change_tag_def' )
			->where( [ 'ctd_name' => $names ] )
			->caller( __METHOD__ )
			->fetchResultSet();
		$ids = [];
		foreach ( $rows as $row ) {
			$ids[$row->ctd_name] = (int)$row->ctd_id;
		}
		return $ids;
	}

	/** @return array<int,int[]> rev_id => tag ids */
	private function tagsFor( array $revIds, array $tagIds ): array {
		if ( !$revIds || !$tagIds ) {
			return [];
		}
		$rows = $this->dbr->newSelectQueryBuilder()
			->select( [ 'ct_rev_id', 'ct_tag_id' ] )
			->from( 'change_tag' )
			->where( [ 'ct_rev_id' => $revIds, 'ct_tag_id' => array_values( $tagIds ) ] )
			->caller( __METHOD__ )
			->fetchResultSet();
		$tags = [];
		foreach ( $rows as $row ) {
			$tags[(int)$row->ct_rev_id][] = (int)$row->ct_tag_id;
		}
		return $tags;
	}

	/** @return array<int,true> */
	private function usersInGroups( array $groups ): array {
		$ids = $this->dbr->newSelectQueryBuilder()
			->select( 'ug_user' )
			->from( 'user_groups' )
			->where( [ 'ug_group' => $groups ] )
			->caller( __METHOD__ )
			->fetchFieldValues();
		return array_fill_keys( array_map( 'intval', $ids ), true );
	}

	/** @return array<string,int> user name => central id (0 if unattached) */
	private function centralIds( array $names ): array {
		if ( !$names ) {
			return [];
		}
		$lookup = MediaWikiServices::getInstance()->getCentralIdLookup();
		return $lookup->lookupUserNames( array_fill_keys( $names, 0 ), $lookup::AUDIENCE_RAW );
	}

	private function header( string $wikiId ): string {
		return "-- WikiOasis Wrapped {$this->year} export for $wikiId\n"
			. '-- Generated ' . gmdate( 'c' ) . "\n"
			. "SET NAMES utf8mb4;\n"
			. "START TRANSACTION;\n";
	}
}

$maintClass = GenerateWrappedData::class;
require_once RUN_MAINTENANCE_IF_MAIN;
