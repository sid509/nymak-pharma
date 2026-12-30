# Deployment

Production and staging both run on the hardened VPS `103.56.210.90` with
nginx, PHP 8.5-FPM, MySQL 8.4, database-backed queues, and a supervised
Inertia SSR renderer for each environment. SSR is required: public page copy,
headings, links, tables and schema must be present in the first HTML response
for search and AI retrieval, not only after client-side JavaScript runs.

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
systemctl restart <environment-ssr-service>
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
INERTIA_SSR_ENABLED=true
INERTIA_SSR_URL=http://127.0.0.1:13714       # beta uses port 13715
INERTIA_SSR_PORT=13714                       # beta uses 13715; consumed by the SSR node process
INERTIA_SSR_HOST=127.0.0.1
TRUSTED_PROXIES=*                            # safe only while origin web ports are Cloudflare-only
MAIL_MAILER=log                              # until authenticated SMTP is deliberately configured
NYMAK_GTM_ID=                                # production container; keep beta empty unless testing analytics
```

Staging is not a public indexable copy of production: nginx sends noindex
headers, serves a disallowing robots response, and requires basic auth before any
app content or admin login can be reached.

Production public pages emit these dataLayer conversion events for GTM to forward:
`generate_lead` once on the protected thank-you page after a successful enquiry,
`click_phone`, `click_email`, `click_whatsapp`, `download_brochure`, and
`view_certification`. Contact/brochure/certificate events include a `location`;
brochures also include `file_path`, and certificate views include
`certification_name` plus `issuer` when known. Link-based conversion attributes
are server-rendered and handled by a document-level delegated listener so the
events do not depend on React hydration completing first. Keep staging
`NYMAK_GTM_ID` empty so test traffic does not enter production analytics.

## Inertia SSR services

Production uses `nymak-ssr.service` on loopback port 13714. Staging uses
`nymak-beta-ssr.service` on loopback port 13715 because both applications share
the VPS. The services execute the built node bundle directly; example unit:

```ini
[Unit]
Description=Nymak Pharma production Inertia SSR
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=3
Environment=INERTIA_SSR_HOST=127.0.0.1
Environment=INERTIA_SSR_PORT=13714
WorkingDirectory=/var/www/nymakpharma.com
ExecStart=/usr/bin/node /var/www/nymakpharma.com/bootstrap/ssr/ssr.js
NoNewPrivileges=true
PrivateTmp=true
ProtectHome=true
ProtectSystem=full

[Install]
WantedBy=multi-user.target
```

The beta unit is the same shape with `nymak-beta-ssr.service`, port 13715, and
`/var/www/beta.nymakpharma.com` paths. `INERTIA_SSR_URL` in each `.env` must
point at the matching port. The deploy scripts restart the SSR service after
`npm run build` because the node process cannot pick up a newly hashed/changed
`bootstrap/ssr` bundle while it is already running. Admin routes are deliberately
excluded from SSR; they are authenticated tooling and their lazy rich-text
editor hydrates on the client.

Useful checks:

```bash
systemctl status nymak-ssr.service nymak-beta-ssr.service
curl -fsS http://127.0.0.1:13714/health
curl -fsS http://127.0.0.1:13715/health
journalctl -u nymak-ssr.service -n 100 --no-pager
```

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
- `npm run build` regenerates responsive image derivatives. Tracked assets go
  into the committed manifest; untracked files already present under
  `public/images` are treated as admin uploads and written to the runtime
  manifest in `storage/app/responsive-images.json`. Do not commit generated
  `*-320w.webp`-style derivatives.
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

- [ ] `https://nymakpharma.com/`, a category landing page, `/contact`,
      `/sitemap.xml`, `/robots.txt`, and `/admin/login` return 200
- [ ] Raw production HTML contains `data-server-rendered`, a rendered `<h1>`,
      the home hero `<img>`, and catalogue table rows on `/product/iv-fluids/products`;
      `systemctl is-active nymak-ssr.service` is `active`
- [ ] `https://www.nymakpharma.com` 301s to the apex host
- [ ] `https://beta.nymakpharma.com` requires staging basic auth, then loads
- [ ] `https://nymak.hitee.ai` 301s to the corresponding apex production URL
      until the legacy host is decommissioned
- [ ] Browser-test admin login and a real contact-form submission; confirm the
      queue worker processes the notification job
- [ ] Raw beta HTML (after basic auth) also contains `data-server-rendered`, and
      `systemctl is-active nymak-beta-ssr.service` is `active`
- [ ] Confirm production and beta are on the expected git commits
- [ ] Confirm Google MX/SPF records remain unchanged
