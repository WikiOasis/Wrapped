<?php

namespace Tests\Unit;

use App\Wrapped\DemoData;
use App\Wrapped\WrappedBuilder;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class WrappedBuilderTest extends TestCase
{
    private function build(array $wikis, ?array $global = null, float $percentile = 0): array
    {
        return (new WrappedBuilder)->build('Tester', 2026, $wikis, $global, $percentile, CarbonImmutable::create(2027, 1, 5));
    }

    private function row(array $overrides = []): array
    {
        return array_merge(DemoData::wikis(2026)[0], $overrides);
    }

    public function test_demo_data_reproduces_the_figma_numbers(): void
    {
        $w = $this->build(DemoData::wikis(2026), DemoData::global(2026), 96.4);

        $this->assertFalse($w['empty']);
        $this->assertSame(2847, $w['edits']['total']);
        $this->assertStringContainsString('nearly 8 a day', $w['edits']['blurb']);
        $this->assertStringContainsString('More than 96% of editors', $w['edits']['blurb']);
        $this->assertSame(23, $w['wikis']['count']);
        $this->assertSame('Tidepool Quest Wiki', $w['wikis']['top']['name']);
        $this->assertSame('+ 18 more wikis · 150 edits', $w['wikis']['rest']);
        $this->assertSame("You're a night owl.", $w['rhythm']['title']);
        $this->assertSame('11pm', $w['rhythm']['peakHour']);
        $this->assertSame('Thu', $w['rhythm']['peakDay']);
        $this->assertStringContainsString('October was your biggest month', $w['rhythm']['blurb']);
        $this->assertSame(41, $w['highlights']['streak']['days']);
        $this->assertSame('12 Mar to 21 Apr', $w['highlights']['streak']['range']);
        $this->assertSame('+18.4k', $w['highlights']['biggest']['value']);
        $this->assertSame('You kept the lights on for 4 wikis.', $w['admin']['title']);
        $this->assertSame(['Tidepool Quest', 'Hollow Peaks', 'Cinder Saga', 'Starfall Atlas'], $w['admin']['wikis']);
        $this->assertSame('You helped 23 wikis.', $w['network']['title']);
        $this->assertSame('Gardener', $w['style']['persona']);
        $this->assertSame(100, array_sum(array_column($w['style']['mix'], 'percent')));
        $this->assertSame('The Gardener · night owl · admin on 4 wikis', $w['share']['tagline']);
    }

    public function test_no_activity_gives_the_empty_state(): void
    {
        $this->assertTrue($this->build([])['empty']);
        $this->assertTrue($this->build([$this->row(['edits' => 0, 'uploads' => 0, 'patrols' => 0, 'blocks' => 0, 'deletes' => 0, 'protects' => 0])])['empty']);
    }

    public function test_admin_and_network_slides_only_appear_when_earned(): void
    {
        $w = $this->build([$this->row(['is_admin' => false])], ['global_groups' => '']);

        $this->assertNull($w['admin']);
        $this->assertNull($w['network']);
        $this->assertSame('One wiki had your whole heart.', $w['wikis']['title']);
        $this->assertNull($w['wikis']['rest']);
    }

    public function test_timezone_shifts_the_peak_hour(): void
    {
        $hourWeek = array_fill(0, 168, 0);
        $hourWeek[3 * 24 + 22] = 100; // Thursday 22:00 UTC

        $w = $this->build([$this->row(['hour_week' => $hourWeek, 'tz_offset' => 120])]);

        $this->assertSame('12am', $w['rhythm']['peakHour']);
        $this->assertSame('Fri', $w['rhythm']['peakDay']);
    }

    public function test_streaks_join_up_across_wikis(): void
    {
        $bitmap = function (array $days) {
            $bits = array_fill(0, 46, 0);
            foreach ($days as $d) {
                $bits[intdiv($d, 8)] |= 1 << ($d % 8);
            }

            return bin2hex(pack('C*', ...$bits));
        };

        $w = $this->build([
            $this->row(['wiki' => 'a', 'active_days' => $bitmap(range(0, 4))]),
            $this->row(['wiki' => 'b', 'active_days' => $bitmap(range(5, 9))]),
        ]);

        $this->assertSame(10, $w['highlights']['streak']['days']);
        $this->assertSame('1 Jan to 10 Jan', $w['highlights']['streak']['range']);
    }

    public function test_small_numbers_read_naturally(): void
    {
        $w = $this->build([$this->row([
            'edits' => 1, 'pages_created' => 1, 'uploads' => 0, 'file_edits' => 0,
            'reverts_made' => 0, 'edits_reverted' => 0, 'pages_started_5plus' => 1,
            'files_used_3plus' => 0, 'top_contributor' => false,
        ])]);

        $this->assertSame(['1 new page'], $w['edits']['chips']);
        $this->assertSame('Every single one of them counted.', $w['edits']['blurb']);
        $this->assertSame('page you started now has 5+ other editors', $w['stuck']['rows'][0]['label']);
        $this->assertSame(100, $w['stuck']['percent']);
    }
}
