<?php
function enquiryFields(): void {
    global $page, $package, $enquiryService, $siteKey, $email, $whatsappUrl;
    $topic = $enquiryService ?: ($page === 'Get a Quote' ? 'Umrah' : $page);
    ?>
    <input type="hidden" name="topic" value="<?=h($topic)?>">
    <input type="hidden" name="itinerary" value="<?=h($package['title']??'')?>">
    <label hidden>Leave blank<input name="company_website" autocomplete="off" tabindex="-1"></label>
    <noscript><p>Enable JavaScript to prepare your enquiry.
        <?php if ($email): ?><a href="mailto:<?=h($email)?>">Email us</a><?php endif ?>
        <?php if ($whatsappUrl): ?><a href="<?=h($whatsappUrl)?>">Open WhatsApp</a><?php endif ?>
    </p></noscript>
    <?php if (!$siteKey && !$email && !$whatsappUrl): ?>
        <p class="catalog-note">Online enquiries are not available yet. You can prepare and copy a draft below.</p>
    <?php endif;
}

function deliveryLabel(): string {
    global $siteKey, $email;
    if ($siteKey) return 'Send message';
    return $email ? 'Open email app' : 'Copy enquiry';
}

function deliveryOptions(): void {
    global $siteKey,$email,$whatsappUrl,$page,$enquiryService,$package;
    $description = $package ? $package['title'].' ('.$package['id'].')' :
        ($enquiryService ?: ($page === 'Get a Quote' ? 'Umrah' : $page));
    ?>
    <?php if ($siteKey): ?>
        <div class="cf-turnstile" data-sitekey="<?=h($siteKey)?>" data-action="enquiry" data-size="flexible"></div>
        <script async defer src="https://challenges.cloudflare.com/turnstile/v0/api.js"></script>
    <?php endif ?>
    <div class="delivery-options" data-email="<?=h($email)?>" data-direct="<?=$siteKey?'1':'0'?>">
        <?php if ($whatsappUrl): ?>
            <a class="btn whatsapp-action" href="<?=h($whatsappUrl.'?text='.rawurlencode('Hello Axxis Travel, I would like to ask about '.$description.'.'))?>">
                <?php whatsappGlyph() ?> Ask on WhatsApp
            </a>
            <p>WhatsApp opens with the enquiry topic only. Add your details in the chat.</p>
        <?php endif ?>
    </div>
    <?php
}

function enquiryFeedback(): void { ?>
    <div class="enquiry-feedback">
        <div class="enquiry-progress">
            <span class="enquiry-loader" hidden><?php loadingDots() ?></span>
            <p class="enquiry-status" role="status"></p>
        </div>
        <button class="enquiry-correct" type="button" hidden>Go to field</button>
        <textarea aria-label="Enquiry draft" readonly hidden rows="6"></textarea>
    </div>
<?php }
