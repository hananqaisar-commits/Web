# Deploy Axxis Travels on Cloudflare Pages

GitHub checks pull requests and pushes to `main`. Production releases run manually from `main` against the GitHub `production` environment. The workflow builds with sample packages disabled and uploads the static site plus the enquiry Function. A Cloudflare Quick Tunnel is suitable for temporary previews.

## Set up Cloudflare

1. In the account that owns the .com zone, create a Pages **Direct Upload** project with production branch `main`. You can use the dashboard or the commands below. For an existing Pages project connected to GitHub, turn off automatic production and preview builds before using this workflow. [Cloudflare Direct Upload instructions](https://developers.cloudflare.com/pages/get-started/direct-upload/)
2. Add your chosen .com hostname under the Pages project's **Custom domains** tab. For an apex domain such as `example.com`, add the zone to the same Cloudflare account and follow its nameserver instructions. Copy existing MX, SPF, DKIM and DMARC records before switching nameservers if the domain already handles email. The domain can be attached before the first release. [Cloudflare custom domain instructions](https://developers.cloudflare.com/pages/configuration/custom-domains/)
3. Create a Cloudflare API token with **Cloudflare Pages Edit** permission for the account that owns the project. Get the account ID from that account. [Cloudflare token setup](https://developers.cloudflare.com/pages/how-to/use-direct-upload-with-continuous-integration/)

```sh
npm ci
npx --no-install wrangler login
npx --no-install wrangler pages project create YOUR_PROJECT_NAME --production-branch main
```

## Configure the GitHub production environment

Open **Settings → Environments → production** in the GitHub repository. Use the final lowercase HTTPS URL that should serve the site directly. If you redirect between the apex and www, use the destination hostname here.

| Name | Where to add it | Value |
| --- | --- | --- |
| `CLOUDFLARE_ACCOUNT_ID` | Environment secret | Cloudflare account ID |
| `CLOUDFLARE_API_TOKEN` | Environment secret | Account-scoped Pages token |
| `CLOUDFLARE_PAGES_PROJECT` | Environment variable | Pages project name from Cloudflare |
| `PRODUCTION_URL` | Environment variable | Final HTTPS .com origin such as `https://example.com` |
| `PUBLIC_EMAIL` | Optional environment variable | Public enquiry address |
| `PUBLIC_WHATSAPP` | Optional environment variable | Country code and number in digits |
| `PUBLIC_TURNSTILE_SITE_KEY` | Optional environment variable | Public widget key for direct form delivery |

Use at least one working enquiry channel. You can also set public contact details in `content/site.json`. With only a public email configured, the enquiry form opens an email draft that visitors can send themselves. WhatsApp opens a chat from the published number.

### Optional direct enquiry delivery

Create a Turnstile widget for the .com hostname and verify the sender domain in Resend. In **Cloudflare Pages → Settings → Variables and Secrets**, select **Production** and add the following before setting the public widget key in GitHub.

| Pages binding | Value |
| --- | --- |
| `ALLOWED_HOSTS` | Comma-separated allowed hostnames without a scheme or path |
| `MAIL_FROM` | Verified sender address |
| `MAIL_TO` | Real enquiry inbox |
| `TURNSTILE_SECRET` | Encrypted secret from Turnstile |
| `RESEND_API_KEY` | Encrypted Resend API key |

Configure and test direct delivery in a separate staging environment first if it is part of launch. After publishing, send one test enquiry from the custom domain and confirm the inbox receives it. The release check verifies the Function is available without sending mail. [Turnstile](https://developers.cloudflare.com/turnstile/get-started/) · [Resend domain verification](https://resend.com/docs/dashboard/domains/introduction)

### Optional OpenRouter search for tawk.to

1. Set the encrypted **Pages runtime secrets** `OPENROUTER_API_KEY` and `TURNSTILE_SECRET`. Use a dedicated OpenRouter key. Set `ALLOWED_HOSTS` to the comma-separated public hostnames that can use the chat.
2. Set `PUBLIC_CHAT_SITE_KEY` in the GitHub production environment to the public Turnstile site key matching that secret. If direct email is enabled, use the same widget for both public keys. The two flows use separate tokens and actions.
3. Configure Cloudflare rate limiting for POST requests to `/api/chat` across the zone. The Function also limits requests per IP to eight per minute within each running instance. Keep `CHAT_LOCAL_PREVIEW` exclusive to the local development command.
4. Test in staging with an ordinary travel question. Check that the POST to `/api/chat` returns 200 with search preferences, then follow the offered package link. The Function tries `liquid/lfm-3-1.7b:free` followed by `openrouter/free`, filters providers by data policy and accepts only structured search fields and short translated interface strings. Package links and prices come from the build. A timeout, unavailable provider or exhausted quota falls back to on-device search. Review the chat privacy notice and provider settings with the client.

Leave the public chat key unset to run just the catalogue and FAQ assistant. The public static build contains published offers and service information. A new build and deployment refreshes the guide. [OpenRouter free router](https://openrouter.ai/docs/guides/routing/routers/free-router) · [Turnstile verification](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/)

## Run and verify a release

1. Review approved offers in `content/packages.json` with `sample: false`, business details, images and legal drafts before publishing. [Launch checklist](launch-review.md)
2. Open **Actions → Axxis Travels CI and release → Run workflow**, select `main`, then start the workflow. Build, browser and enquiry checks must pass before the release job runs. Regular pushes run those checks automatically.
3. The release verifies the selected Pages project, production branch and attached .com domain. It then uploads `dist/` with the enquiry Function. The job checks that the custom domain serves the expected release marker, key pages, stylesheet, security headers, 404 and enquiry response.
4. If the release check fails after upload, open the production deployment in Cloudflare and check the custom domain, DNS/TLS status and any access or cache rules. Open the site from mobile and verify the chosen enquiry channel.

## Roll back

In Cloudflare Pages **Deployments**, open the menu on the previous successful production deployment and choose **Rollback to this deployment**. Verify the custom domain, contact flow and `/release.json` afterward. GitHub also retains each checked production build for 14 days. [Cloudflare Pages rollback instructions](https://developers.cloudflare.com/pages/configuration/rollbacks/)
