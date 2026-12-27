# Axxis Travel

The public site is a static travel catalogue. PHP 8.2+ renders the existing templates at build time. Hosting the generated pages requires no PHP server, database, sessions or admin account.

## Preview locally

Run these commands from the repository root. The build replaces the generated contents of `dist/`.

```sh
php build.php
python3 -m http.server 18910 --bind 127.0.0.1 --directory dist
```

Open [the local preview](http://127.0.0.1:18910/). Rebuild after editing templates, assets or content. The preview serves static pages only.

## Project structure

| Path | Responsibility |
| --- | --- |
| [build.php](build.php) | Load settings, validate content and render each route |
| [content/](content/) | Package data and public business details |
| [axxis-travel/app/](axxis-travel/app/) | Build helpers for routes, content, assets and output |
| [axxis-travel/views/](axxis-travel/views/) | Shared layout, page templates and components |
| [axxis-travel/assets/](axxis-travel/assets/) | Styles, browser scripts, images, fonts and vendor files |
| [functions/api/enquiry.js](functions/api/enquiry.js) | Optional email delivery on Cloudflare Pages |
| [deploy/headers](deploy/headers) | HTTP headers copied into the build |
| [tests/](tests/) | Link, browser and delivery tests |

The existing restricted PHP LAN preview uses [index.php](axxis-travel/index.php) to read generated pages through its root-only router. The normal local preview and Cloudflare use `dist/` directly. Never publish the source directory.

## Update packages and contact details

- Edit [packages.json](content/packages.json). Keep each package ID stable for bookmarked links. The 77 preview packages have sample prices. Use `sample: false` only on approved offers. Build with `SHOW_SAMPLES=0 php build.php` for launch. Until real packages are added the live catalogue will then be empty.
- Edit [site.json](content/site.json) for **public** information only. Publish only approved reviews with permission. The email and WhatsApp number can also be supplied at build time via `PUBLIC_EMAIL` and `PUBLIC_WHATSAPP`. Use international digits including the country code without a plus sign. For an official WhatsApp URL, set `whatsapp_url` instead. The build-time number overrides either setting.
- WhatsApp opens a chat with the public package or service topic. Visitors add personal details in the chat. Email opens a draft for the visitor to review and send in their email app. Long drafts can be copied. With no email or direct delivery configured, the form only prepares a copyable draft.

## Publish both domains

1. Build once and publish only `dist/` as the static site. Never serve the repository root. Use one [Cloudflare Pages project](https://developers.cloudflare.com/pages/get-started/direct-upload/) and attach both client-owned domains under [Custom domains](https://developers.cloudflare.com/pages/configuration/custom-domains/). Preserve existing email DNS records. Decide which domain should be primary with the client before configuring any redirects.
2. For optional direct delivery, configure a Turnstile widget for the intended hosts and set `PUBLIC_TURNSTILE_SITE_KEY` during the build. Configure the Pages Function runtime with `ALLOWED_HOSTS` (comma-separated hostnames without schemes), a verified `MAIL_FROM`, the client's `MAIL_TO`, and encrypted secrets `TURNSTILE_SECRET` and `RESEND_API_KEY`. Keep these values out of public content and source control.
3. To include [the email function](functions/api/enquiry.js), run `npx wrangler pages deploy dist --project-name YOUR_PROJECT` from the repository root after the build. The function handles only `/api/enquiry`. It validates [Turnstile](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/) and sends via [Resend](https://resend.com/docs/api-reference/emails/send-email). Provider acceptance does not guarantee inbox delivery. The form stores no database records. Agree mailbox retention and privacy wording with the client.
4. Work through the [client review checklist](docs/launch-review.md). Before launch, verify HTTPS, package links, sample removal, contact details, protection against form abuse and test delivery on staging. Keep the previous deployment available for rollback.

## Static checks

After building, run `python3 tests/static-links.py` and `node tests/static-mail.mjs`. For browser checks use the default sample build, the local server above and a Node installation with Playwright and Chromium. Run `node tests/static-browser.cjs` and `node tests/static-delivery.cjs`. Set `CHROMIUM_BIN` if using a system Chromium executable. The delivery tests use simulated providers.
