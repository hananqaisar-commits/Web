# Axxis Travels on Hostinger

The [GitHub workflow](https://github.com/hananqaisar-commits/Web/actions/workflows/pages.yml) builds the public catalogue separately for `https://axxistravel.co.uk` and `https://axxistravel.com`. Forms use a single **Submit Query** action. The Hostinger PHP endpoint sends general enquiries and quotes to info@axxistravel.co.uk and existing booking requests to support@axxistravel.co.uk. Separate WhatsApp shortcuts still open chat.

## 1. Check the hosting account

1. Open **Websites → axxistravel.co.uk → Manage site**. Confirm this is a PHP/HTML web hosting site with File Manager access. Check [SSH Access](https://www.hostinger.com/support/1583645-how-to-enable-ssh-access-in-hostinger/) under **Advanced**. If the plan lacks SSH, use the ZIP procedure below.
2. Under **FTP Accounts** check the [document root](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/). The default target is `~/domains/axxistravel.co.uk/public_html`. The worldwide target is `~/domains/axxistravel.com/public_html`. Only these two roots are accepted. It refuses symlinks. A Website Builder project needs a compatible hosting target before this workflow can publish.
3. Save a separate, verified backup of the old site and any database before cutover. The first release preserves `.well-known` and backs up the exact known Hostinger placeholder before replacement. Other site files block deployment. If files exist, the workflow stops. Review the old site with the owner before moving it outside the public folder. Leave mailboxes, MX, SPF, DKIM and DMARC alone.
4. Confirm that the domain points to this web hosting account, HTTPS works and hPanel forces HTTPS. The .co.uk apex must serve the site directly. Keep both apex domains independent. Each www hostname redirects to its own apex.
5. Review the [launch checklist](launch-review.md), contact address, prices and legal drafts before publishing.

## 2. Set up a dedicated SSH key

Use a unique deployment key on a trusted machine. Keep the private key out of the repository, site files, logs, screenshots and chat. This command uses a fresh directory and an unattended deployment key. Protect the directory and revoke the key if it is exposed.

```sh
mkdir -m 700 "$HOME/.ssh/axxis-hostinger-ci"
ssh-keygen -t ed25519 -N '' -C axxis-github-deploy -f "$HOME/.ssh/axxis-hostinger-ci/deploy"
cat "$HOME/.ssh/axxis-hostinger-ci/deploy.pub"
```

In hPanel [add the public key](https://www.hostinger.com/support/5634532-how-to-generate-ssh-keys-and-add-them-to-hostinger-dashboard/) under **SSH Access**. The account may have access to multiple sites. Limit who can change the deployment workflow, push to main or edit its environment. Keep the **production** environment limited to the `main` branch. Use [GitHub deployment protection rules](https://docs.github.com/en/actions/concepts/workflows-and-actions/deployment-environments) if the owner requires release approval.

Open [Settings → Environments → production](https://github.com/hananqaisar-commits/Web/settings/environments). Create these **environment secrets**. [Hostinger SSH details](https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger/) supplies the first four values.

| Secret | Value |
| --- | --- |
| `HOSTINGER_HOST` | Server IP shown in SSH Access |
| `HOSTINGER_PORT` | SSH port from the same panel |
| `HOSTINGER_USER` | SSH username |
| `HOSTINGER_FINGERPRINT` | ED25519 server fingerprint in `SHA256:…` format from hPanel |
| `HOSTINGER_SSH_KEY` | Entire private key including the BEGIN and END lines |

With GitHub CLI you can store the private key directly without printing it.

```sh
gh secret set HOSTINGER_SSH_KEY --env production --repo hananqaisar-commits/Web < "$HOME/.ssh/axxis-hostinger-ci/deploy"
```

Select **both** for a shared release. The workflow verifies the UK site before publishing the worldwide ZIP from the same commit. Select **uk** or **com** for a single site or rollback. Each has independent snapshots and a private sibling `.axxis-mail` folder. Configure SMTP separately for each site. Each site has its own canonical URLs, sitemap, link previews, redirects and enquiry origin. UK pages target en-GB and worldwide pages target en and x-default. A failure on the second site does not roll back the first. The runner checks the host fingerprint before it authenticates. For a mismatch, verify the new fingerprint directly with Hostinger before updating the secret.

## 3. Check and publish

In [Actions → Axxis Travels CI and Hostinger](https://github.com/hananqaisar-commits/Web/actions/workflows/pages.yml), select **Run workflow** on `main` and choose an operation.

| Operation | Effect |
| --- | --- |
| `check` | Runs security, lint, build, content, SEO, mobile, desktop, Apache and recovery tests. Produces two ZIP files with separate SHA-256 checksums. |
| `preflight` | Tests SSH, remote tools, target and file state. Creates a private lock and working directory outside the web root. Leaves published files alone. |
| `deploy` | Runs CI, downloads that run's tested ZIP, verifies its checksum locally and on the server, publishes and checks HTTPS. |
| `rollback` | Restores the prior managed snapshot. Requires the currently active release ID. Runs without rebuilding a possibly broken main branch. |

Run **preflight**, then **deploy**. Verify the live [release marker](https://axxistravel.co.uk/release.json), home, package search, contact and enquiry delivery on mobile and desktop. The release ID is `run-attempt`, e.g. `123456789-1`. Smoke checks verify the ID, HTTPS, key pages, content, branded 404, headers and versioned CSS. They never submit customer messages.

Under [Settings → Secrets and variables → Actions → Variables](https://github.com/hananqaisar-commits/Web/settings/variables/actions), set **repository variables** as needed. They are visible to builds. Only publish approved public values.

| Variable | Default and purpose |
| --- | --- |
| `HOSTINGER_AUTO_DEPLOY` | Set to `true` after the first successful manual deployment to deploy passing pushes to main. Set to `false` to pause automatic releases. |
| `PUBLIC_WHATSAPP` | Optional international digits without +. If empty, use the contact settings in content/site.json. |
| `GOOGLE_SITE_VERIFICATION` | Optional public UK Search Console token. |
| `GOOGLE_SITE_VERIFICATION_COM` | Optional public worldwide Search Console token. |
| `MONITOR_URL` | Optional `https://axxistravel.co.uk` after a manual ZIP launch. Normally inferred from a successful production deployment. |

The job checks that the commit is still at the tip of main. A GitHub concurrency group and server lock prevent concurrent writes. SSH requires Bash, rsync, flock, unzip, sha256sum, realpath and standard Unix utilities. Files stage privately under `~/.axxis-travel-uk`. Local rsync delays replacements and stale-file removal until transfer finishes. The update is file-based, so a brief mix of versions is possible. The next deploy stops if the site has been edited outside CI. Keep unrelated files outside this root.

### Check caching and Google indexing after a release

The site publishes static HTML. Hostinger CDN can share public pages for 60 seconds while browsers revalidate. The response allows up to five minutes of stale HTML on origin errors where supported. Contact, quote and trade forms, release markers and error documents send `no-store`. Catalogue filters and the airport quote form run in the browser. Never embed personal data or visitor-specific tokens in shared HTML.

1. Request the same public page twice and inspect the [Hostinger CDN headers](https://www.hostinger.com/support/how-hostinger-cdn-caching-works/). A warm edge should show `HIT`. For persistent `DYNAMIC`, check the response policy and CDN status in hPanel under **Performance → CDN**. Flush after urgent price changes or rollback. Recheck the actual page and assets.

   ```sh
   for attempt in 1 2; do
       curl -fsS -D - -o /dev/null https://axxistravel.co.uk/umrah-packages/ | grep -Ei '^(cache-control|x-hcdn-cache-status|age):'
   done
   ```

2. Verify both properties in [Google Search Console](https://search.google.com/search-console/). Submit `https://axxistravel.co.uk/sitemap.xml` to the UK property and `https://axxistravel.com/sitemap.xml` to the worldwide property. Inspect the homepage, catalogue, Umrah guide and a package with **Test live URL**. Check Google's chosen canonical after indexing. Keep preview and quote URLs out of the index.
3. Compare UK impressions, clicks and queries by landing page in Search Console. Review the scheduled monitor for blocked crawling, incorrect canonical URLs, response times and cache status. If cached pages still overload the origin, check hPanel resource usage and origin errors before considering a second synchronised origin and health-checked failover.

### Direct delivery and optional authenticated SMTP

The production ZIP uses the hosting account’s native PHP mail transport unless a private SMTP password is present. Confirm PHP mail is enabled on the plan. The web process must be able to create or write `../.axxis-mail` outside the web root for rate limits. If SMTP is configured, transport failures never automatically retry through another provider. A 202 response means the server accepted the submission. Verify actual receipt and spam filtering separately.

To use authenticated SMTP, follow the steps below.

On Hostinger SSH, enter the .co.uk site's verified `public_html`. Run the following from that directory. The password prompt takes the mailbox password for `info@axxistravel.co.uk`, which authenticates both routes. The password is stored beside `public_html` in a private directory. Use PHP 8.1 or newer with OpenSSL enabled.

```bash
(
    set -e
    umask 077
    mkdir -p ../.axxis-mail
    chmod 700 ../.axxis-mail
    composer2 --working-dir=../.axxis-mail require 'phpmailer/phpmailer:^7' --no-interaction --no-scripts --no-plugins
    read -r -s -p 'Password for info@axxistravel.co.uk: ' axxis_mail_password
    printf '\n'
    test -n "$axxis_mail_password"
    printf '%s' "$axxis_mail_password" > ../.axxis-mail/smtp-password
    chmod 600 ../.axxis-mail/smtp-password
)
```

Submit two clearly labelled tests on Contact Us, one per enquiry type, and confirm each inbox received its message. The app uses [Hostinger authenticated SMTP](https://www.hostinger.com/support/1575756-how-to-get-email-account-configuration-details-for-hostinger-email/) with TLS when configured. On failure, the form retains the enquiry for a retry.

## 4. Recover a deployment

- If HTTPS checks fail after publishing, the workflow attempts to restore the previous snapshot and rechecks it. A recovered run still reports failure. The very first deployment has no previous managed snapshot. Use the pre-launch backup for that case.
- For a manual restore, pause automatic deployments and run **preflight** to read the active release ID. Choose **rollback** and enter that ID in **active_release**. A changed release ID blocks a stale rollback. Verify the public site and fix or revert the offending commit before resuming automatic deployments.
- After an interrupted run, run preflight and inspect the private snapshots if it detects differences. Avoid forcing a sync over unknown content. A lost SSH connection or a server failure can require manual recovery.
- Each tested main build is retained for 30 days. [Site availability and recovery](https://github.com/hananqaisar-commits/Web/actions/workflows/operations.yml) archives tracked source daily at 02:41 UTC, verifies checksums and rebuilds the Hostinger ZIP in a clean directory. Archives expire after 14 days. Keep an independent backup of hosting settings, email and private credentials.
- After launch, scheduled checks target both sites about every 15 minutes. GitHub may delay schedules. Failures or less than seven days of TLS validity open a GitHub issue. Recovery closes it. Enable GitHub notifications for issues and failed Actions runs for the operator.

## Search and public reading copies

Run `bash deploy/build-sites.sh` with the release variables described in the workflow. Each run overwrites `dist/` and produces `output/hostinger/{uk,com}/` packages. Keep full Git history on the build runner. Sitemap dates reflect the latest commit affecting a page's source files, including shared templates and catalogue data. A restore build without Git omits dates instead of inventing timestamps.

Only indexable production pages have an `index.md` alternate. The agent directory at `/llms.txt` links to the travel guides and catalogue. The public robots policy permits search and AI answers and requests no model training. These preferences depend on crawler cooperation. WebMCP search is read-only on catalogue pages and requires a compatible browser. There is no remote MCP server.

## Manual ZIP fallback

Download the successful main run's `hostinger-…` artifact and unpack the **outer** GitHub archive. Choose the `uk/` or `com/` subfolder for the destination. In that folder verify the ZIP with `sha256sum --check SHA256SUMS`. Back up the existing website. Extract only `axxis-hostinger-website.zip` into the matching empty domain web root in File Manager. Check that `index.html` and `.htaccess` are directly inside `public_html`. Verify HTTPS and the enquiry flow. A manual upload has no managed rollback snapshot. Before switching to SSH automation, preserve that site separately and prepare a clean target.
