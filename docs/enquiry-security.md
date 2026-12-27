# Enquiry security checks

27 December 2026 · Local PHP and disposable MySQL only

New messages require an approved HTTPS host, working session, rate-limit tables and a private encryption key. This review covered application code and local integration tests. Public hosting, DNS, certificate issuance, backups and external infrastructure remain outside the test.

| ID | Priority | Finding and resolution |
| --- | --- | --- |
| E1 | High | Contact, Umrah and B2B stored readable customer information. [All new submissions](../axxis-travel/app/actions.php#L47) now encrypt the contact fields and message before insert. Existing records need a [separate migration](../README.md#existing-enquiries). |
| E2 | High | The form signature used the visible CSRF token and did not cover the intended service. [The signature](../axxis-travel/app/enquiry.php#L4) now uses an independent server-side session secret, covers the form context and rejects altered package and category values. |
| E3 | High | Some forms could previously operate on HTTP or without rate-limit tables. [Request checks](../axxis-travel/app/request.php#L35) and [availability checks](../axxis-travel/app/bootstrap.php#L74) reject insecure writes and missing prerequisites. Only approved hosts may serve forms. |
| E4 | Medium | A bare PHP preview could serve project files. Use the [preview router](../deploy/preview-router.php) or [Apache restrictions](../deploy/umrah.conf) and keep secrets outside the web root. |
| E5 | Open | Firefox cannot authenticate the self-signed local certificate by default. The preview now keeps localhost navigation on loopback. Use a trusted certificate for staging and production. Do not submit real data through a certificate warning. |

## Verification

- [Browser tests](../tests/browser.cjs) passed in Chromium at six viewport sizes. Checks covered staff permissions, cookies, idle expiry, encrypted submissions and readback, changed service and package, cross-origin requests, missing keys, duplicate submissions, rate limits and JavaScript-free forms. The disposable test context accepts its temporary certificate. This does not verify Firefox trust.
- The local preview returned HTTP 200 for five enquiry routes on each of localhost, 127.0.0.1 and LAN over HTTPS with the test certificate supplied explicitly to curl. An empty HTTP form submission returned 403.
- [Encryption tests](../tests/private-enquiry.php) and [migration tests](../tests/enquiry-migration.cjs) covered record integrity, key mismatch, dry runs, repeat execution and rollback in an isolated database. No existing enquiries were migrated.
- Before deployment configure the real hostnames, keep the origin accessible only through the approved HTTPS edge, protect the key separately from backups, verify staff access and test the certificate chain from an ordinary browser.
