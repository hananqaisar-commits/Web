# Axxis Travels on Hostinger

The [GitHub workflow](https://github.com/hananqaisar-commits/Web/actions/workflows/pages.yml) builds the public catalogue for `https://axxistravel.com`. The website opens an email draft addressed to `info@axxistravel.com`. The visitor sends it in their own mail app. No server-side email provider, database, chatbot or Cloudflare account is required.

## 1. Check the hosting account

1. Open **Websites → axxistravel.com → Manage site**. Confirm this is a PHP/HTML web hosting site with File Manager access. Check [SSH Access](https://www.hostinger.com/support/1583645-how-to-enable-ssh-access-in-hostinger/) under **Advanced**. If the plan lacks SSH, use the ZIP procedure below.
2. Under **FTP Accounts** check the [document root](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/). The default target is `~/domains/axxistravel.com/public_html`. The pipeline also supports `~/public_html` when explicitly selected. It refuses symlinks. A Website Builder project needs a compatible hosting target before this workflow can publish.
3. Save a separate, verified backup of the old site and any database before cutover. The first release requires an empty web root except for `.well-known`. If files exist, the workflow stops. Review the old site with the owner before moving it outside the public folder. Leave mailboxes, MX, SPF, DKIM and DMARC alone.
4. Confirm that the domain points to this web hosting account, HTTPS works and hPanel forces HTTPS. The .com apex must serve the site directly. Keep any www or .co.uk redirects in hPanel. Configure them separately only after confirming the client's preferred destination and testing HTTPS on each hostname.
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

Only if the verified .com root is `~/public_html`, add the **environment variable** `HOSTINGER_ROOT` with value `public_html`. The runner checks the host fingerprint before it authenticates. For a mismatch, verify the new fingerprint directly with Hostinger before updating the secret.

## 3. Check and publish

In [Actions → Axxis Travels CI and Hostinger](https://github.com/hananqaisar-commits/Web/actions/workflows/pages.yml), select **Run workflow** on `main` and choose an operation.

| Operation | Effect |
| --- | --- |
| `check` | Runs security, lint, build, content, SEO, mobile, desktop, Apache and recovery tests. Produces a ZIP and SHA-256 checksum. |
| `preflight` | Tests SSH, remote tools, target and file state. Creates a private lock and working directory outside the web root. Leaves published files alone. |
| `deploy` | Runs CI, downloads that run's tested ZIP, verifies its checksum locally and on the server, publishes and checks HTTPS. |
| `rollback` | Restores the prior managed snapshot. Requires the currently active release ID. Runs without rebuilding a possibly broken main branch. |

Run **preflight**, then **deploy**. Verify the live [release marker](https://axxistravel.com/release.json), home, package search, contact and email draft on mobile and desktop. The release ID is `run-attempt`, e.g. `123456789-1`. Smoke checks verify the ID, HTTPS, key pages, content, branded 404, headers and versioned CSS. They never submit customer messages.

Under [Settings → Secrets and variables → Actions → Variables](https://github.com/hananqaisar-commits/Web/settings/variables/actions), set **repository variables** as needed. They are visible to builds. Only publish approved public values.

| Variable | Default and purpose |
| --- | --- |
| `HOSTINGER_AUTO_DEPLOY` | Set to `true` after the first successful manual deployment to deploy passing pushes to main. Set to `false` to pause automatic releases. |
| `PUBLIC_EMAIL` | Defaults to `info@axxistravel.com`. Use a verified @axxistravel.com inbox. |
| `PUBLIC_WHATSAPP` | Optional international digits without +. If empty, use the contact settings in content/site.json. |
| `GOOGLE_SITE_VERIFICATION` | Optional public Search Console token. |
| `MONITOR_URL` | Optional `https://axxistravel.com` after a manual ZIP launch. Normally inferred from a successful production deployment. |

The job checks that the commit is still at the tip of main. A GitHub concurrency group and server lock prevent concurrent writes. SSH requires Bash, rsync, flock, unzip, sha256sum, realpath and standard Unix utilities. Files stage privately under `~/.axxis-travel`. Local rsync delays replacements and stale-file removal until transfer finishes. The update is file-based, so a brief mix of versions is possible. The next deploy stops if the site has been edited outside CI. Keep unrelated files outside this root.

## 4. Recover a deployment

- If HTTPS checks fail after publishing, the workflow attempts to restore the previous snapshot and rechecks it. A recovered run still reports failure. The very first deployment has no previous managed snapshot. Use the pre-launch backup for that case.
- For a manual restore, pause automatic deployments and run **preflight** to read the active release ID. Choose **rollback** and enter that ID in **active_release**. A changed release ID blocks a stale rollback. Verify the public site and fix or revert the offending commit before resuming automatic deployments.
- After an interrupted run, run preflight and inspect the private snapshots if it detects differences. Avoid forcing a sync over unknown content. A lost SSH connection or a server failure can require manual recovery.
- Each tested main build is retained for 30 days. [Site availability and recovery](https://github.com/hananqaisar-commits/Web/actions/workflows/operations.yml) archives tracked source daily at 02:41 UTC, verifies checksums and rebuilds the Hostinger ZIP in a clean directory. Archives expire after 14 days. Keep an independent backup of hosting settings, email and private credentials.
- After launch, scheduled checks target the .com site about every 15 minutes. GitHub may delay schedules. Failures or less than seven days of TLS validity open a GitHub issue. Recovery closes it. Enable GitHub notifications for issues and failed Actions runs for the operator.

## Manual ZIP fallback

Download the successful main run's `hostinger-…` artifact and unpack the **outer** GitHub archive. Verify the enclosed ZIP with `sha256sum --check SHA256SUMS`. Back up the existing website. Extract only `axxis-hostinger-website.zip` into the correct empty .com web root in File Manager. Check that `index.html` and `.htaccess` are directly inside `public_html`. Verify HTTPS and the enquiry draft. A manual upload has no managed rollback snapshot. Before switching to SSH automation, preserve that site separately and prepare a clean target.
