# Axxis Travel review before publication

## Content and licences

[Asset register](asset-register.csv) records the files shipped or retained in the source tree, the inline icon paths and two text symbols. Each digest covers the file, the SVG path string or the UTF-8 character. The local font binaries match Fontsource Variable 5.3.1. Keep the two SIL OFL licences. The three SVG glyphs match the original digital RGB files from the [Meta WhatsApp pack](https://www.meta.com/brand/resources/whatsapp/whatsapp-brand/). The site switches between the supplied green and white files. Meta has not endorsed the site or the interaction.

Review the following before using assets commercially.

- The original starter archive contained an identical `family.jpg`. Its photographer and permission are unknown. It is excluded from the static build.
- The current logo uses the supplied PNG with the site’s burgundy palette. The original is retained in the asset register. The inline interface icons first appear in the project history. Confirm rights for the inline icons and clear the Axxis Travel name and mark.
- Confirm the rights to use the supplied references for the [generated images](../axxis-travel/assets/images/README.md). Check architecture and religious details with the client. All 77 package covers are illustrations. Use verified hotel images and written permissions before representing specific accommodation.
- Keep sample prices labelled and turn off the demo catalogue on public hosts. Confirm live package availability, dates, inclusions, occupancy and the basis for each price. No customer reviews have been manufactured.

## Client decisions for the legal drafts

The privacy, cookie, terms and booking pages are explicitly marked for review. The booking page explains the enquiry stage. The client must supply binding booking conditions before taking bookings.

| Decision | Confirmation required |
| --- | --- |
| Responsible business | Legal name, company and trading addresses, registration information, privacy contact, organiser or agent role and actual contracting party |
| Handling data | Document lawful grounds, retention and deletion periods for email and WhatsApp enquiries, logs and backups. Confirm hosting, email, CDN and other processors, destination countries and transfer safeguards. Review any processing that could reveal religious beliefs or health information with a qualified adviser. |
| Cookies and storage | Verify the production CDN and integrations in a clean browser. Update the notice and implement any required choices before adding optional technologies. The site stores likes, animation settings and a 180-day acknowledgement locally. Check Turnstile on the deployed forms if direct email is enabled. |
| Travel contracts | Supply the payment and deposit schedule, quotation validity, cancellation charges, refund deadlines, complaints, dispute resolution and assistance contacts for each organiser. Check the applicable pre-contract information and forms. |
| Protection | Verify the organiser, actual coverage, certificate procedure and any required insolvency arrangements. Do not publish a licence number or claim without evidence. |

Sources for review include [ICO privacy information](https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/the-right-to-be-informed/what-methods-can-we-use-to-provide-privacy-information/), [ICO browser storage guidance](https://ico.org.uk/for-organisations/direct-marketing-and-privacy-and-electronic-communications/guidance-on-the-use-of-storage-and-access-technologies/what-are-the-exceptions/), the [UK package travel guidance](https://www.gov.uk/government/publications/package-holidays-complying-with-regulations-guidance-for-businesses) and [ATOL checks](https://www.atol.org/check-for-atol/). Obtain client and legal sign-off before removing draft labels.

## Dependency review on 25 December 2026

- The repository uses vendored frontend files. GSAP and ScrollTrigger 3.15.1 and Lenis 1.3.30 matched their installed distribution files byte for byte. Retain [GSAP's standard licence](https://gsap.com/standard-license/) notices and the Lenis MIT notice.
- The local npm lock used to source those packages and run Playwright returned zero known advisories in 12 dependencies with `npm audit --ignore-scripts`. This was a point-in-time check of that lock. There is no Composer dependency tree.
