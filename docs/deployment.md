# Deployment

Production and staging both run on the hardened VPS `103.56.210.90` with
nginx, PHP 8.5-FPM, MySQL 8.4, and database-backed queues. Inertia SSR is
intentionally disabled (`INERTIA_SSR_ENABLED=false`); there is no SSR process
to supervise.

## Branches and environments

| Branch | Environment | Host | Server docroot | Deploy command |
| --- | --- | --- | --- | --- |
| `main` | production | `https://nymakpharma.com` | `/var/www/nymakpharma.com` | `ssh sudip@103.56.210.90 sudo nymak-deploy` |
| `develop` | staging | `https://beta.nymakpharma.com` | `/var/www/beta.nymakpharma.com` | `ssh sudip@103.56.210.90 sudo nymak-beta-deploy` |

`www.nymakpharma.com` permanently redirects to the apex production host.
`nymak.hitee.ai` is legacy and should only remain as a temporary redirect while
external links and search indexes migrate.

Git is the deployment mechanism. Do not edit source files on the server and do
not deploy with rsync/scp. Server-only files (`.env`, `vendor/`, `node_modules/`,
`storage/`, `bootstrap/cache`, `public/build`) stay outside git.

## Deploy shape

The deploy scripts perform the same controlled sequence:

```bash
git pull --ff-only origin <branch>
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --ignore-scripts --no-audit --no-fund
npm run build
php artisan migrate --force
php artisan config:cache
php artisan view:cache
php artisan event:cache
systemctl reload php8.5-fpm.service
systemctl restart <environment-queue-worker>
```

Do not run `php artisan route:cache`; duplicate route names are intentional in
`routes/web.php`.

## Environment notes

Production uses the `nymak` MySQL database and the `nymak-worker.service`
queue worker. Staging uses the separate `nymak_beta` database and
`nymak-beta-worker.service` queue worker so test jobs/sessions/cache do not mix
with production.

Important production/staging settings:

```env
APP_DEBUG=false
APP_URL=https://nymakpharma.com              # beta uses https://beta.nymakpharma.com
DB_CONNECTION=mysql
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
INERTIA_SSR_ENABLED=false
TRUSTED_PROXIES=*                            # safe only while origin web ports are Cloudflare-only
MAIL_MAILER=log                              # until authenticated SMTP is deliberately configured
```

Staging is not a public indexable copy of production: nginx sends noindex
headers, serves a disallowing robots response, and requires basic auth before any
app content or admin login can be reached.

## Web server notes

- nginx serves each app's `public/` directory and sends non-file requests to
  `index.php`.
- HTTP redirects to HTTPS; `www.nymakpharma.com` redirects to
  `https://nymakpharma.com`.
- TLS certificates are issued by Let's Encrypt after Cloudflare DNS points at
  the VPS. Keep Cloudflare proxying enabled because the origin firewall accepts
  ports 80/443 only from published Cloudflare ranges and loopback.
- Static assets are long-cached. Uploads live under `public/images` and
  `public/files` and are writable by `www-data`.
- Production backups run daily through `nymak-backup.timer` and retain 14 days
  locally under `/var/backups/nymak`. Staging is treated as disposable.

## DNS / email deliverability

`nymakpharma.com` email is Google Workspace/Gmail. Do not replace these records
with cPanel mail records when changing web hosting:

- MX: `aspmx.l.google.com` priority 1
- MX: `alt1.aspmx.l.google.com` priority 5
- MX: `alt2.aspmx.l.google.com` priority 5
- MX: `alt3.aspmx.l.google.com` priority 10
- MX: `alt4.aspmx.l.google.com` priority 10
- SPF TXT: `v=spf1 include:_spf.google.com ~all`

There must be exactly one root SPF record. Google DKIM/DMARC should be added
only from the Google Admin console after DNS is stable.

## Post-deploy checklist

- [ ] `https://nymakpharma.com/`, a product detail page, `/contact`,
      `/sitemap.xml`, `/robots.txt`, and `/admin/login` return 200
- [ ] `https://www.nymakpharma.com` 301s to the apex host
- [ ] `https://beta.nymakpharma.com` requires staging basic auth, then loads
- [ ] `https://nymak.hitee.ai` 301s to the corresponding apex production URL
      until the legacy host is decommissioned
- [ ] Browser-test admin login and a real contact-form submission; confirm the
      queue worker processes the notification job
- [ ] Confirm production and beta are on the expected git commits
- [ ] Confirm Google MX/SPF records remain unchanged
