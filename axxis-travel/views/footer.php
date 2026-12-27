<footer class="site-footer">
    <div class="footer-body">
        <div class="wrap footer-main">
            <div class="footer-brand">
                <?php brand() ?>
                <p>Your travel partner for Umrah.</p>
            </div>
            <nav class="footer-links" aria-label="Quick links">
                <h2>Quick Links</h2>
                <?php pageLink('Home'); foreach (array_keys($catalogSections) as $section) pageLink($section); ?>
            </nav>
            <nav class="footer-links" aria-label="Important links">
                <h2>Important</h2>
                <?php pageLink('About Us'); pageLink('Contact Us','Contact','contact-message') ?>
                <?php if ($faqUrl): ?><a href="<?=h($faqUrl)?>">FAQs</a><?php endif ?>
                <a href="<?=h($termsUrl)?>">Terms &amp; Conditions</a>
                <?php pageLink('Booking Conditions'); pageLink('B2B Travel Agents','Travel Agents') ?>
            </nav>
            <div class="footer-links">
                <h2>Contact Us</h2>
                <?php foreach ($contactMethods as $icon => [$label,$value,$url]): ?>
                    <?php if ($icon === 'whatsapp' && $url): ?>
                        <a class="footer-whatsapp whatsapp-action" href="<?=h($url)?>"><?php whatsappGlyph() ?><?=h($value)?></a>
                    <?php elseif ($url): ?><a href="<?=h($url)?>"><?php icon($icon) ?><?=h($value)?></a>
                    <?php else: ?><p><?php icon($icon) ?><?=h($value)?></p><?php endif ?>
                <?php endforeach ?>
                <a href="<?=h(linkpage('Contact Us'))?>#contact-message"><?php icon('mail') ?>Send a message</a>
            </div>
            <?php if ($socialLinks): ?>
            <nav class="footer-links" aria-label="Social links">
                <h2>Follow Us</h2>
                <div class="footer-socials">
                    <?php foreach ($socialLinks as $name => $url): ?>
                        <a href="<?=h($url)?>"><?=h($name)?></a>
                    <?php endforeach ?>
                </div>
            </nav>
            <?php endif ?>
        </div>
        <div class="footer-base">
            <div class="wrap footer-bottom">
                <small class="footer-company">&copy; <?=date('Y')?> Axxis Travels. All rights reserved.
                    <span>AXXIS TRAVEL LTD · Company number 17582867 · Maywood, Woodford New Road, Woodford Green, England, IG8 9DX</span>
                </small>
                <nav aria-label="Legal links">
                    <a href="<?=h($privacyUrl)?>">Privacy Policy</a>
                    <a href="<?=h($termsUrl)?>">Terms &amp; Conditions</a>
                    <a href="<?=h(linkpage('Cookie Policy'))?>">Cookie Policy</a>
                    <button type="button" class="cookie-settings" aria-controls="cookie-notice" aria-expanded="false" hidden>Cookie settings</button>
                </nav>
                <div class="animation-settings" id="animation-settings" hidden>
                    <label for="animation-preference">Animations</label>
                    <select id="animation-preference" name="animation-preference">
                        <option value="on" selected>On</option>
                        <option value="system">Follow device</option>
                        <option value="off">Off</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</footer>
