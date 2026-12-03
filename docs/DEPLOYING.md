# Deploying WikiOasis Wrapped

Wrapped runs at **https://wrapped.wikioasis.org** on apps-us-east-021. The stats it reads live in the `wrapped` schema on db-other-us-east-011.

Three repos are involved:

| Repo | Owns |
| --- | --- |
| **WikiOasis/Wrapped** (this one) | The app, plus the MediaWiki export script in `mediawiki/maintenance/` |
| **WikiOasis/salt** | The box: `.env`, vhost, storage dirs, import dir, haproxy route, the DB schema and grant, sudoers for slop |
| **WikiOasis/slop-conf** | The deploy: build on staging, sync to `/srv/wrapped`, migrate, cache, health checks |

Traffic goes Cloudflare → haproxy (`wrapped` backend, tracking `apps`) → nginx on apps-us-east-021 → the shared php8.4-fpm pool.

Wrapped signs in to MariaDB as **TSPortal's user** (`tsportal_new`). Salt only grants that user the `wrapped` schema, so there's no database secret to add.

---

## 1. One-time setup

### 1.1 Give Wrapped a `main` branch

slop builds `main` (`branch: main` in slop-conf). Merge the Wrapped PR into `main`, then make `main` the repo's default branch in GitHub settings.

### 1.2 Register the OAuth consumer on meta

Go to `https://meta.wikioasis.org/wiki/Special:OAuthConsumerRegistration/propose/oauth2` and fill it in:

- **Application name:** WikiOasis Wrapped
- **OAuth "callback" URL:** `https://wrapped.wikioasis.org/auth/callback`. It must match exactly, with no trailing slash, and leave "Allow consumer to specify a callback" unticked.
- **Client is confidential:** yes
- **Types of grants:** *User identity verification only, no ability to read pages or act on a user's behalf*
- **Request authorization for specific permissions:** none beyond identity

Approve it at `Special:OAuthManageConsumers/proposed`, or have an OAuth admin do it. Keep the **client ID** and **client secret** for the next step. The secret is shown once.

### 1.3 Add the secrets to the salt master

Generate an app key. Either command works:

```bash
php artisan key:generate --show
```

```bash
echo "base64:$(openssl rand -base64 32)"
```

Add this to `pillar/private/init.sls` on the salt master, next to the `tsportal:` block:

```yaml
wrapped:
  app_key: base64:...
  oauth_client_id: ...
  oauth_client_secret: ...
```

`salt/wrapped` refuses to write the `.env` until all three are set, and it also checks that `tsportal:db_password` is present.

### 1.4 DNS

Salt doesn't manage DNS. In Cloudflare, add `wrapped.wikioasis.org` as a **proxied** record pointing at the same origin as `safety.wikioasis.org`. TLS ends at Cloudflare and haproxy routes on the Host header.

---

## 2. Salt

Merge **WikiOasis/salt#38**. Once the master has the merged `main`, apply in this order:

**1. db-other-us-east-011:** creates the `wrapped` schema and grants it to `tsportal_new`.

```bash
sudo salt 'db-other-us-east-011*' state.apply mariadb.wrapped_db
```

**2. staging-us-east-021:** creates `/srv/wrapped-build` for slop.

```bash
sudo salt 'staging*' state.apply slop.master
```

**3. apps-us-east-021:** writes the `.env`, storage dirs, `/srv/wrapped-import`, the vhost and the sudoers rule.

```bash
sudo salt 'apps*' state.apply
```

**4. proxy:** adds the haproxy route.

```bash
sudo salt 'proxy*' state.apply haproxy
```

**5. monitoring (optional):** adds the SLO.

```bash
sudo salt 'monitoring*' state.apply
```

Then check each step landed.

On db-other, `wrapped` should be listed in the grants:

```bash
sudo mysql -e "SHOW GRANTS FOR 'tsportal_new'@'%';"
```

On apps, the `.env` should be `-rw-r----- www-data www-data`:

```bash
ls -l /srv/wrapped/.env
```

On apps, nginx should be serving the new vhost:

```bash
sudo nginx -T 2>/dev/null | grep -A2 'server_name wrapped.wikioasis.org'
```

---

## 3. First deploy

Merge **WikiOasis/slop-conf#3**. CI runs `slop config validate` on the PR, which is the first time the new project gets validated. Then, on staging-us-east-021:

```bash
slop deploy -p wrapped
```

That runs these steps:

1. Builds on staging: `composer install --no-dev`, `npm ci`, `npm run build`. The build also downloads Hanken Grotesk from fonts.bunny.net, so staging needs outbound access to that host.
2. Syncs to `/srv/wrapped` as www-data. It leaves `.env`, `storage/` and `bootstrap/cache` alone.
3. Runs `artisan migrate --force` once. This creates `wiki_user_stats` and `global_user_stats`.
4. Runs `artisan cache:clear` and `artisan optimize` on each host.
5. Checks `/up` and `/` (which must contain "WikiOasis Wrapped") on each host, and rolls back if either fails.

Check it from outside. This should return 200:

```bash
curl -sI https://wrapped.wikioasis.org/up | head -1
```

Then open https://wrapped.wikioasis.org and sign in. With no data imported yet you'll get the "A quiet 2026." empty slide, which means sign-in and the database connection both work.

---

## 4. Loading the year's data

### 4.1 Install the export script (once)

1. Move `mediawiki/maintenance/GenerateWrappedData.php` into WikiOasisMagic as `maintenance/GenerateWrappedData.php`. Its namespace is `WikiOasis\WikiOasisMagic\Maintenance`; adjust it if WikiOasisMagic uses a different one.
2. Deploy MediaWiki as usual: `slop deploy`.

### 4.2 Export (on a task box)

Every wiki writes its own `wrapped-<wiki>-<year>.sql` into the current directory, so run it from a scratch directory www-data can write to:

```bash
sudo install -d -o www-data -g www-data /tmp/wrapped-2026
```

```bash
cd /tmp/wrapped-2026
```

Export every wiki:

```bash
sudo -u www-data php /srv/mediawiki/scripts/mwscript.php WikiOasisMagic:GenerateWrappedData --all --year=2026
```

Then re-run metawiki with `--global`. This overwrites `wrapped-metawiki-2026.sql` with the same wiki rows plus global groups, locks and blocks:

```bash
sudo -u www-data php /srv/mediawiki/scripts/mwscript.php WikiOasisMagic:GenerateWrappedData --wiki=metawiki --year=2026 --global
```

All reads go to replicas. A year with no edits on a wiki still writes a file, which just deletes that wiki's rows.

You can export before the year is over. Each file deletes its wiki's rows for the year before inserting, so re-exporting and re-importing later (for example in early January) just replaces them.

### 4.3 Copy to the apps box

Copy `/tmp/wrapped-2026/*.sql` into `/srv/wrapped-import/2026/` on apps-us-east-021, using whatever you normally use to move files between boxes. `/srv/wrapped-import` is setgid www-data, so anyone in the group can drop files in.

### 4.4 Import

On apps-us-east-021:

```bash
sudo -u www-data php /srv/wrapped/artisan wrapped:import /srv/wrapped-import/2026/*.sql
```

This runs each file against the `wrapped` schema and then clears the story cache, so people see the new numbers on their next visit.

Sanity check on db-other:

```bash
sudo mysql wrapped -e "SELECT COUNT(*) AS rows_, COUNT(DISTINCT wiki) AS wikis, COUNT(DISTINCT central_id) AS people FROM wiki_user_stats WHERE year = 2026; SELECT COUNT(*) FROM global_user_stats WHERE year = 2026;"
```

Sign in again and you should get a full story.

---

## 5. Every year after

1. Bump `wrapped:year` in `pillar/wrapped/init.sls` in salt.
2. Apply apps to rewrite the `.env`:

   ```bash
   sudo salt 'apps*' state.apply wrapped
   ```

3. The config is cached, so a `.env` change only takes effect after `artisan optimize`. Either redeploy (`slop deploy -p wrapped`) or run:

   ```bash
   sudo -u www-data php /srv/wrapped/artisan optimize
   ```

4. Repeat section 4 with the new year.

Older years stay in the database. The app only shows `wrapped:year`.

---

## 6. When things go wrong

- **Take it offline:** set `maintenance: true` on the `wrapped` backend in `pillar/haproxy/init.sls` and apply `proxy*`. Every request then gets the maintenance page and nothing else on apps is affected.
- **Bad deploy:**

  ```bash
  slop rollback -p wrapped
  ```

- **500s:** read `/srv/wrapped/storage/logs/laravel-YYYY-MM-DD.log`. `APP_DEBUG` is off in production on purpose.
- **"Invalid redirect_uri" from meta:** the consumer's callback must be exactly `https://wrapped.wikioasis.org/auth/callback`. If the app is generating `http://` URLs, the vhost's `fastcgi_param HTTPS on` has gone missing.
- **Signed in but empty when there should be data:** stats match on CentralAuth id, falling back to username for rows exported with central id 0. Check the user's rows in `wiki_user_stats`, then clear the cached story:

  ```bash
  sudo -u www-data php /srv/wrapped/artisan cache:clear
  ```

- **TSPortal's DB password changes:** Wrapped uses the same login. After `mariadb.tsportal_db` rotates it, apply `apps*` (both `.env` files get rewritten), then run `artisan optimize` for both apps.
