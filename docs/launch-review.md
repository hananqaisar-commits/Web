# Axxis Travel review before publication

## Content and licences

[Asset register](asset-register.csv) records the files shipped or retained in the source tree, the inline icon paths and two text symbols. Each digest covers the file, the SVG path string or the UTF-8 character. The local font binaries match Fontsource Variable 5.3.1. Keep the two SIL OFL licences. The three SVG glyphs match the original digital RGB files from the [Meta WhatsApp pack](https://www.meta.com/brand/resources/whatsapp/whatsapp-brand/). The site switches between the supplied green and white files. Meta has not endorsed the site or the interaction.

Review the following before using assets commercially.

- The original starter archive contained an identical `family.jpg`. Its photographer and permission are unknown. It is unused and excluded from the Docker build.
- The current logo uses the supplied PNG with the site’s burgundy palette. The original is retained in the asset register. The former SVG mark and inline interface icons first appear in the project history. Confirm rights for the inline icons and clear the Axxis Travel name and mark.
- Confirm the rights to use the supplied references for the [generated images](../axxis-travel/assets/images/README.md). Check architecture and religious details with the client. All 77 package covers are illustrations. Use verified hotel images and written permissions before representing specific accommodation.
- Keep sample prices labelled and turn off the demo catalogue on public hosts. Confirm live package availability, dates, inclusions, occupancy and the basis for each price. No customer reviews have been manufactured.

## Client decisions for the legal drafts

The privacy, cookie, terms and booking pages are explicitly marked for review. The booking page explains the enquiry stage. The client must supply binding booking conditions before taking bookings.

| Decision | Confirmation required |
| --- | --- |
| Responsible business | Legal name, company and trading addresses, registration information, privacy contact, organiser or agent role and actual contracting party |
| Handling data | Document lawful grounds, retention and deletion periods for leads, logs, failed alerts and backups. Confirm hosting, email, CDN and other processors, destination countries and transfer safeguards. Review any processing that could reveal religious beliefs or health information with a qualified adviser. |
| Cookies and storage | Verify the production CDN and integrations in a clean browser. Update the notice and implement any required choices before adding optional technologies. The app itself sets a session cookie for forms and stores a 180-day acknowledgement locally. |
| Travel contracts | Supply the payment and deposit schedule, quotation validity, cancellation charges, refund deadlines, complaints, dispute resolution and assistance contacts for each organiser. Check the applicable pre-contract information and forms. |
| Protection | Verify the organiser, actual coverage, certificate procedure and any required insolvency arrangements. Do not publish a licence number or claim without evidence. |

Sources for review include [ICO privacy information](https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/the-right-to-be-informed/what-methods-can-we-use-to-provide-privacy-information/), [ICO browser storage guidance](https://ico.org.uk/for-organisations/direct-marketing-and-privacy-and-electronic-communications/guidance-on-the-use-of-storage-and-access-technologies/what-are-the-exceptions/), the [UK package travel guidance](https://www.gov.uk/government/publications/package-holidays-complying-with-regulations-guidance-for-businesses) and [ATOL checks](https://www.atol.org/check-for-atol/). Obtain client and legal sign-off before removing draft labels.

## Dependency review on 25 December 2026

- The repository uses vendored frontend files. GSAP and ScrollTrigger 3.15.1 and Lenis 1.3.30 matched their installed distribution files byte for byte. Retain [GSAP's standard licence](https://gsap.com/standard-license/) notices and the Lenis MIT notice.
- The local npm lock used to source those packages and run Playwright returned zero known advisories in 12 dependencies with `npm audit --ignore-scripts`. This was a point-in-time check of that lock. There is no Composer dependency tree.
- The local container checks used PHP 8.4.29, Apache 2.4.72, HAProxy 3.2.28 and a separate MySQL 8.4.11 test instance. Check the [PHP releases](https://www.php.net/releases/), [Apache advisories](https://httpd.apache.org/security/vulnerabilities_24.html) and [HAProxy maintenance notes](https://www.haproxy.org/bugs/bugs-3.2.28.html) when refreshing the images. A full OS package vulnerability scan remains a release check. Docker Scout was unavailable locally. Scan the exact production image digests and managed database version in the deployment environment.

The cached proxy image was behind the [Alpine 3.24 security feed](https://secdb.alpinelinux.org/v3.24/main.json). The new edge build upgraded libcrypto3 and libssl3 from 3.5.9-r1 to 3.5.10-r0 and BusyBox from 1.37.0-r31 to 1.37.0-r35. These versions describe the local build. Rebuild without cache and check the images again before release.

A local version comparison with the [Debian security tracker](https://security-tracker.debian.org/tracker/) covered 103 source packages in the PHP image. No resolved tracker entry with a newer fixed version was identified in that comparison. There were 1,155 open and four undetermined source-package records, including 837 under the Linux source package. These records need applicability checks against the installed binaries and container host. They are not a count of confirmed vulnerabilities in this website. The automated cross-check of container versions is outstanding. This review does not establish that the system is free of vulnerabilities.
