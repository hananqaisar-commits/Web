<footer class="site-footer" id="site-footer">
    <div class="footer-body">
        <div class="wrap footer-main">
            <div class="footer-brand">
                <?php brand() ?>
                <p>UK-based travel agency helping individuals, families and groups plan Umrah, international tours, hotel stays and visa enquiries.</p>
                <div class="footer-tools">
                    <?php if ($socialLinks || $whatsappUrl): ?>
                    <nav class="footer-socials" aria-label="Social links">
                        <?php foreach ($socialLinks as $name => $url): ?>
                            <a href="<?=h($url)?>"><?=h($name)?></a>
                        <?php endforeach ?>
                        <?php if ($whatsappUrl): ?>
                            <a class="footer-social-whatsapp" href="<?=h($whatsappUrl)?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp">
                                <img src="/assets/brand/Digital_Glyph_White_RGB_2026.svg" width="20" height="20" alt="">
                            </a>
                        <?php endif ?>
                    </nav>
                    <?php endif ?>
                    <button type="button" class="motion-switch" role="switch" aria-checked="false" hidden>
                        Motion <span aria-hidden="true"></span>
                    </button>
                </div>
            </div>
            <nav class="footer-links" aria-label="Travel services">
                <h2>Travel services</h2>
                <?php foreach (array_keys($catalogSections) as $section) pageLink($section); ?>
                <?php foreach (['International Tours', 'Hotels', 'Visa Assistance'] as $service) pageLink($service); ?>
            </nav>
            <nav class="footer-links" aria-label="Company">
                <h2>Company</h2>
                <?php pageLink('Home'); pageLink('About Us'); pageLink('Contact Us','Contact','contact-message') ?>
                <?php pageLink('FAQs') ?>
                <?php pageLink('Booking Conditions'); pageLink('B2B Travel Agents','Travel Agents') ?>
            </nav>
            <div class="footer-links footer-contact">
                <h2>Contact</h2>
                <?php foreach ($contactMethods as $icon => [$label,$value,$url]): ?>
                    <?php if (in_array($icon, ['whatsapp', 'pin'], true)) continue; ?>
                    <?php if ($url): ?><a href="<?=h($url)?>"><?=h($value)?></a>
                    <?php else: ?><p><?=h($value)?></p><?php endif ?>
                <?php endforeach ?>
                <a href="<?=h(linkpage('Contact Us'))?>#contact-message">Send a message</a>
            </div>
        </div>
        <?php if (!$production) require __DIR__.'/footer-preview-marks.php'; ?>
        <div class="footer-base">
            <div class="wrap footer-bottom">
                <small class="footer-company">&copy; <?=date('Y')?> Axxis Travels. All rights reserved.
                    <span>AXXIS TRAVEL LTD · <a href="<?=h(COMPANY_REGISTER_URL)?>">Company number 17582867</a> · Maywood, Woodford New Road, Woodford Green, England, IG8 9DX</span>
                </small>
                <nav aria-label="Legal links">
                    <a href="<?=h($privacyUrl)?>">Privacy Policy</a>
                    <a href="<?=h($termsUrl)?>">Terms &amp; Conditions</a>
                    <a href="<?=h(linkpage('Cookie Policy'))?>">Cookie Policy</a>
                    <button type="button" class="cookie-settings" aria-controls="cookie-notice" aria-expanded="false" hidden>Cookie settings</button>
                </nav>
            </div>
        </div>
    </div>
</footer>
