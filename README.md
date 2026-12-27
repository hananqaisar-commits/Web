# Axxis Travels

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
| [functions/api/chat.js](functions/api/chat.js) | Optional OpenRouter interpretation of travel questions |
| [deploy/headers](deploy/headers) | HTTP headers copied into the build |
| [tests/](tests/) | Link, browser and delivery tests |

The existing restricted PHP LAN preview uses [index.php](axxis-travel/index.php) to read generated pages through its root-only router. The normal local preview and Cloudflare use `dist/` directly. Never publish the source directory.

## Update packages and contact details

- Edit [packages.json](content/packages.json). Keep each package ID stable for bookmarked links. The catalogue contains 88 distinct offers with from-prices in GBP per person from the supplied price cards. Use `sample: false` only on approved offers. Build with `SHOW_SAMPLES=0 php build.php` for launch. Demo packages are kept in the CI fixture.
- Package dropdowns show the stay split and hotel category from the catalogue. For an approved offer, use `hotels` with `makkah` and/or `madinah` entries, each with integer `stars` and optional `name`. Set `price_basis` to `per_person` or `per_package` when the offer states the price basis. For `inclusions`, use only the confirmed keys `document_guide`, `arabian_meals`, `transport`, `visa` and `return_flights`.
- Edit [site.json](content/site.json) for **public** information only. Publish only approved reviews with permission. The email and WhatsApp number can also be supplied at build time via `PUBLIC_EMAIL` and `PUBLIC_WHATSAPP`. Use international digits including the country code without a plus sign. For an official WhatsApp URL, set `whatsapp_url` instead. The build-time number overrides either setting.
- WhatsApp opens a chat with the public package or service topic. Visitors add personal details in the chat. Email opens a draft for the visitor to review and send in their email app. Long drafts can be copied. With no email or direct delivery configured, the form only prepares a copyable draft.

## tawk.to

The build creates a versioned public guide from approved packages and travel services. Edit the normal catalogue and rebuild to refresh chat. For confirmed departure days use an optional `"departures": ["2027-02-05", "2027-02-12"]` array on an offer. Dates use the UK calendar. Leave it out for month-only offers. Each entry shares the offer’s starting price.

The display name tawk.to identifies our own assistant. No third-party chat widget is loaded. Voice dictation uses browser speech recognition where available. Review the transcript before sending. English, Urdu, Roman Urdu and Arabic have local replies. Other languages use OpenRouter for search and navigation translations when configured. Prices, links and dates always come from the published guide.

The static preview supports FAQs, local search and follow-up filters. To try natural-language search with OpenRouter, run `npm run chat:connect` and paste your key at the hidden prompt. This writes only to the ignored root `.dev.vars` file and starts the local preview. On later runs use `npm run chat:dev`. Open [the private development preview](http://127.0.0.1:8788/). Restart after changing secrets. Keep this port on loopback. Public previews require the protected Pages setup in [the deployment guide](docs/deployment.md).

## Launch on your .com domain

GitHub Actions checks each pull request and push to `main`. Start a production release manually from the Actions tab after configuring the `production` environment and Cloudflare Pages. See the [production deployment guide](docs/deployment.md) for setup, verification and rollback.

## Static checks

After building, run `python3 tests/static-links.py` and `node tests/static-mail.mjs`. Install the locked browser tooling with `npm ci` and `npx playwright install chromium`. Use the local server above and run `node tests/static-catalogue.cjs` against the launch catalogue. Run `node tests/static-browser.cjs`, `node tests/static-services.cjs` and `node tests/static-delivery.cjs` against the CI demo build. Set `CHROMIUM_BIN` if using a system Chromium executable. The delivery tests use simulated providers.
