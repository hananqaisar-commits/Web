# Axxis Travel

Axxis Travel is a PHP website for UK Umrah travellers. The original UK airports, pound prices, PDO database, package and admin routes, and quote-enquiry workflow remain in place. No payment provider, reservation inventory or live messaging service is connected.

## Run the application

1. Use PHP 8.2+ with Sodium, PDO MySQL and MySQL 8. Back up an existing database. Import [upgrade.sql](axxis-travel/upgrade.sql) for an existing starter installation or [schema.sql](axxis-travel/schema.sql) for an empty database. Use an application database user with SELECT, INSERT, UPDATE and DELETE permissions on the application database. Use a separate account for schema changes.
2. Copy [config.example.php](axxis-travel/config.example.php) to a private location outside the document root and set the DSN, credentials, timezone and admin hash. Set the hash with PHP's `password_hash` using a strong password. Keep secrets out of source control. The original `axxis-travel/config.php` is still supported. Set `allowed_hosts` to the exact lowercase HTTPS authorities, including non-standard ports. Replace the loopback example entries before deployment. Configure the enquiry key below before enabling the site.
3. For a local preview run `UMRAH_CONFIG=/absolute/path/site.php php -S 127.0.0.1:8080 -t axxis-travel deploy/preview-router.php` for browsing. All forms and staff access require HTTPS. For hosting use the supplied Apache image or restrict public files to `index.php`, `ready.php` and `assets/`. Keep application code, SQL and configuration inaccessible over HTTP. No frontend build is required.
4. Visit `/?page=Admin` over HTTPS to manage packages, enquiry status and publication of reviews. Visitors can request a quote directly from the header or a package page. Public content remains browsable without a database. The server refuses to collect personal data if the required security services are unavailable.

## Data and customer experience

- The catalog uses real database packages. With none published, the homepage keeps the three original tailor-made enquiry options. The listing provides a quote link for empty results. The sample catalog is explicitly labelled. Reviews are real and staff-moderated.
- The catalog has Axxis Travel pages for all packages, UK departure airports, Ramadan, families, and Umrah with a holiday. Listings show eight cards at a time, with two large cards per row beside the desktop sidebar. Small screens use a search and filter sheet. Live lists use a filtered count and a bounded, stable SQL query. The sample preview includes a bounded merge when sorted by price. Filters carry forward to package details and quotes.
- Search by package name, price range, hotel class, stay length, travellers, airport or category. Prices can be sorted in either direction. On an existing installation, rerun [upgrade.sql](axxis-travel/upgrade.sql) to add optional hotel class, group size and cover selectors in Admin. Existing star categories keep their hotel classification. Packages without a recorded group size appear when no group filter is selected.
- Filters use the same server-rendered catalogue URL with or without JavaScript. With JavaScript, results update in place, browser history remains available and motion follows the visitor’s reduced-motion preference.
- Each sample itinerary has its own illustrative cover. Staff can select covers for live packages in Admin. Packages without an explicit selection use the Makkah and Madinah cover collection.
- The preview catalog includes 77 labelled samples across the airport, Ramadan, family and holiday groups. It loads automatically under the PHP development server unless disabled. Set `demo_packages` in the private configuration to control visibility. Public deployments default to hidden.
- Airport, category and budget are searchable fields. Date, destination and pilgrim preferences travel through package details to the quote form. The existing database cannot confirm live availability. The quote form distinguishes adults, children and infants.
- Each form has a unique request token. Retries use the existing unique lead reference. Staff can view submitted enquiries in Admin.
- Contact Us accepts questions without travel preferences. Submissions appear in Admin under Customer enquiries with a Contact Us source. Set the optional contact, social and external page links in [config.example.php](axxis-travel/config.example.php) when the official details are available.
- Set the official `whatsapp_url` in the private PHP configuration to enable WhatsApp on the homepage, package cards, package details, Contact Us and the footer. An international `whatsapp` number is also supported. Until configured, the homepage control and package icons indicate that WhatsApp is unavailable.
- Terms & Conditions describes the website enquiry flow. Review the wording and approve the business and booking details before publishing it. Cookie Policy documents the essential form and staff session cookie. Anonymous browsing does not start a session, and the cookie notice only saves an acknowledgement in the visitor’s browser.
- Privacy Policy describes the website and enquiry stage. Before public launch, confirm the legal controller identity and privacy contact, enquiry retention schedule, hosting providers and any international transfers. The current application does not automatically delete stored enquiries.
- Staff can moderate genuine reviews collected from pilgrims who consented to publication. Reviews already stored in the database remain available to staff. Only published reviews on completed journeys appear on the homepage. Published content changes reach anonymous visitors after the edge cache expires, within 15 seconds. No customer contact details are shown. Confirm the journey and check for private information before publishing.
- The landing page loads local GSAP 3.15.1, ScrollTrigger and Lenis 1.3.30. Touch devices use native vertical scrolling. The carousel only moves with arrows, keyboard focus, touch or drag. The desktop hero uses three WebP layers with no change of scale. Phones request the static portrait only. Animations default to On on each deployment. The footer saves an explicit On, Off or Follow device choice in the current browser. With JavaScript disabled, cards are horizontally scrollable, navigation is expandable and forms continue to submit.
- Local typefaces are Newsreader and DM Sans. Their licences are under `assets/fonts`. The architectural artwork was generated from the supplied references. See [asset notes](axxis-travel/assets/images/README.md). It does not verify a particular hotel's appearance or location.

## Notifications and production settings

- Set `personal_enquiry_key` to a random 32-byte key encoded as 64 hex characters in the private PHP configuration. Generate it with `openssl rand -hex 32` in a trusted terminal and store it in your secret manager. Use the same key on all app replicas and retain a protected backup separately from the database. Replacing the key without migrating existing encrypted records makes them unreadable. All new contact, Umrah, B2B and personalised enquiries require HTTPS, Sodium and the rate-limit migration. The application encrypts contact details, travel preferences and the message before insert. Reference, status and timestamps remain available for workflow management. Existing plaintext rows and backups remain unchanged. Restrict access and plan their migration or deletion in line with the approved retention policy. Staff alerts carry only the reference.
- An HTTP preview can set `personal_enquiry_https_origin` to the trusted HTTPS listener. This also allows that host for forms. Only GET and HEAD navigation redirects. Plain HTTP submissions are rejected. A loopback PHP preview uses localhost or 127.0.0.1 on the configured IP listener's TLS port. Configure the certificate for those names. Self-signed certificates can trigger browser warnings. Use test data only and use a trusted staging certificate for device checks. Do not disable certificate checks or mark an HTTP listener as secure. Set `UMRAH_HTTPS=1` only on a private upstream behind a TLS terminator.
- On upgrade, reopen previously loaded forms and sign in again to the staff area. Sessions use a host-only Secure cookie. Enquiry forms are signed for the current session, host, page, action, service, package and category. The signature key stays on the server.
- Apply [upgrade.sql](axxis-travel/upgrade.sql) before enabling staff alerts. It adds the outbox and is safe to run again. Leave `notification_email` empty to keep the existing enquiry-only workflow. To enable alerts, supply the private staff address, verified sender, SMTP URL, user and password in the external configuration. Never add credentials to the checkout. Use a TLS mail relay reachable by the worker.
- Start the extra worker with `docker compose -f deploy/compose.yaml --profile mail up -d --build`. On non-Docker hosts with PHP CLI, PDO MySQL and curl, run `php axxis-travel/app/mail-worker.php` under a supervisor with the same private configuration. Add `--once` to process at most one due item. Use a test relay in staging.
- One committed lead produces one queued reference. The message to staff omits customer contact details and message text. The worker leases a row for two minutes, uses mandatory TLS and retries failures after 1, 2, 4 and 8 minutes. Monitor `SELECT lead_id,attempts,available_at FROM enquiry_outbox WHERE sent_at IS NULL`. Check rows at five attempts before manually requeuing. A crash after SMTP acceptance and before acknowledgement can repeat a message. The message ID stays stable. This is a staff alert, not a booking confirmation.
- Static assets use a browser TTL of one hour and a CDN TTL of one day. Apache compresses text assets. The Docker build precomputes the content hashes used to version first-party CSS and JS. Configure the CDN to respect [origin cache control](https://developers.cloudflare.com/cache/concepts/cache-control/), include query strings in the cache key and bypass HTML, PHP, session responses, non-GET requests and errors. Purge replaced images and vendor files on release. Never set a whole-site cache rule.
- The PHP image uses OPcache and assumes immutable code. Recreate the app containers after rebuilding or changing the mounted PHP configuration. Deploying via a plain PHP server skips the manifest and keeps content-based asset versioning.
- Compose enables [persistent PDO connections](https://www.php.net/manual/en/features.persistent-connections.php) per Apache prefork worker. With one DSN, two replicas and 16 workers each, allow up to 32 retained web connections plus worker, maintenance and monitoring capacity. This is per-process pooling. Set `persistent_connections` to false to disable it. Do not leave transactions, locks or temporary tables open.
- The application checks form signatures, same origin when provided, CSRF, input values and a honeypot. The migrated database limits enquiries and admin logins in separate ten-minute windows of 12 attempts per IP. HAProxy limits POST bursts to 20 per ten seconds per source per listener. Keep `UMRAH_TRUST_EDGE` off outside the private proxy network. If a CDN is added, enforce trusted ingress and authenticated client IP forwarding first. Otherwise visitors behind an edge may share its IP limit.
- Use [the asset register](docs/asset-register.csv) and [client review checklist](docs/launch-review.md) before publishing. The optional worker and static caching have been exercised locally. External SMTP, actual CDN hits and production capacity need checks on the chosen host.

## Existing enquiries

Use the private configuration for the intended database. The command below checks encrypted records with the current key and reports only the number of older records requiring migration. It makes no writes by default.

```sh
UMRAH_CONFIG=/secure/site.php php axxis-travel/app/encrypt-existing.php
```

Before applying, verify a restore of the database backup and secure a separate copy of the encryption key. During a maintenance window, run the same command with `--apply` to migrate older records in one InnoDB transaction. This locks rows until completion. Recheck the count and verify staff readback. The operation leaves existing backups and database logs untouched. Protect them separately.

## Load balancer

[Compose](deploy/compose.yaml) and [HAProxy](deploy/haproxy.cfg) adapt the Desktop Load-Balancer-Reference starter, source commit `176d8918166ba80544a9c282e711f792673211be`. Two loopback HTTPS listeners balance across two private PHP/Apache replicas using least connections, readiness checks, bounded queues, replaced forwarding headers and no automatic request retries. The own-network DNS alias is `app`. Both replicas use a shared PHP session volume on one Docker host.

Each listener stores up to 16 MB of anonymous HTML for 15 seconds. The allowlist covers the homepage, the first unfiltered page of each package section, and canonical package detail URLs. Browsers and any downstream CDN receive `private, no-store` for HTML. Requests with cookies, authorization or search filters bypass the edge cache, as do forms, writes and errors. `X-Axxis-Cache` identifies a hit or miss on eligible responses. Redis is not part of this single-host stack. Its cache is local to each edge and its session files are shared by the two app replicas.

Use a dedicated private Docker network with a reachable MySQL database. Set the PHP configuration DSN to the database's private hostname. The TLS secret must contain the certificate chain and private key for the intended hostname. Keep both secret files in protected directories outside the checkout with read permissions for the corresponding container user. Run from the repository root.

```sh
export ORIGIN_NETWORK=your_private_network
export UMRAH_CONFIG_PATH=/secure/site.php
export TLS_PEM_PATH=/secure/edge.pem
docker compose -f deploy/compose.yaml config --quiet
docker compose -f deploy/compose.yaml build --pull --no-cache
docker compose -f deploy/compose.yaml up -d --no-build
docker compose -f deploy/compose.yaml ps
```

Check `/ready.php` over HTTPS on both ports 8443 and 9443 using the certificate hostname and a trusted CA. The probe checks the schema, database, session directory, Sodium, key format and presence of a configured form host. Verify the actual public hostname and certificate separately. Keep origins private. Use `docker compose -f deploy/compose.yaml down` to stop the stack. Retain the database and session volume. A rollback to the pre-upgrade code can leave the review and admin rate-limit tables in place. Existing databases from the customer-account release retain their tables and records. The application no longer reads from or writes to those account tables.

The included topology covers process failure on one host. Multi-host failover needs independent nodes, a shared session store and a health-checking ingress. Size connections and queues against measured demand. These settings make no throughput guarantee.

## Verification

Run `php tests/private-enquiry.php` to check encrypted enquiry storage and authenticated readback.

[The browser suite](tests/browser.cjs) uses Node, Playwright, Chromium, PHP with PDO MySQL, and the MySQL client. Run from the repository root with **an isolated disposable MySQL instance only**. It uses socket-only root access without a password, creates a randomly named test database and removes only that database. It never reads the application's live configuration. The temporary PHP listener uses port 18753 behind a loopback HTTPS proxy on 18754. OpenSSL generates a temporary test certificate. Only the disposable Playwright context accepts this certificate without chain validation. No machine trust store is changed. Install Playwright 1.61.1 in a development directory, set NODE_PATH to its node_modules, and run the following.

```sh
UMRAH_TEST_SOCKET=/path/to/test.sock PHP_BIN=php node tests/enquiry-migration.cjs
UMRAH_TEST_SOCKET=/path/to/test.sock PHP_BIN=php CHROMIUM_BIN=/usr/bin/chromium node tests/browser.cjs
```

The suite checks secure cookies, encrypted storage, staff readback, altered form routes, unavailable encryption keys, six viewport sizes, touch swipes, carousel lengths, a duplicate guest submission, retired account routes, admin access controls, review moderation with an inert escaping marker, no-JavaScript submission, reduced motion and animation lifecycle. No test data is loaded by application startup or either SQL file.

## Before public launch

Supply verified travel inventory, contact information, branding and photography approvals, and company-reviewed policy text. The legacy policy pages are drafts. Configure HTTPS, off-host backups and monitoring. Review staff authentication, abuse protection and retention with the operator. Test with the intended hosting and physical devices, including iOS Safari. Local browser and failover tests do not establish production capacity.
