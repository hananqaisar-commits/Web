<?php
function enquiryAction(): string {
    global $hostingerMail;
    return $hostingerMail ? '/api/enquiry.php' : '/api/enquiry';
}

function enquiryFields(?string $topic = null): void {
    global $page, $package, $enquiryService, $siteKey, $email, $whatsappUrl, $hostingerMail;
    $topic ??= $enquiryService ?: ($page === 'Get a Quote' ? 'Umrah' : $page);
    ?>
    <?php if ($topic !== 'Contact Us'): ?><input type="hidden" name="topic" value="<?=h($topic)?>"><?php endif ?>
    <input type="hidden" name="itinerary" value="<?=h($package['title']??'')?>">
    <label hidden>Leave blank<input name="company_website" autocomplete="off" tabindex="-1"></label>
    <noscript><p>Enable JavaScript to prepare your enquiry.
        <?php if ($whatsappUrl): ?><a href="<?=h($whatsappUrl)?>" target="_blank" rel="noopener noreferrer">Open WhatsApp</a><?php endif ?>
        <?php if (!$whatsappUrl && $email): ?><a href="mailto:<?=h($email)?>">Email us</a><?php endif ?>
    </p></noscript>
    <?php if (!$siteKey && !$hostingerMail && !$email && !$whatsappUrl): ?>
        <p class="catalog-note">Online enquiries are not available yet. You can prepare and copy a draft below.</p>
    <?php endif;
}

function enquiryEmailField(): void {
    global $whatsappUrl, $hostingerMail;
    if ($whatsappUrl && !$hostingerMail) return;
    ?>
    <label>Email address <?=$whatsappUrl ? '(for email replies)' : '*'?>
        <input type="email" name="email" maxlength="254" autocomplete="email" <?=$whatsappUrl ? '' : 'required'?>>
    </label>
    <?php
}

function deliveryLabel(): string {
    global $siteKey, $email, $hostingerMail, $whatsappUrl;
    if ($whatsappUrl) return 'Continue on WhatsApp';
    if ($siteKey || $hostingerMail) return 'Send message';
    return $email ? 'Open email app' : 'Copy enquiry';
}

function deliveryOptions(): void {
    global $siteKey, $email, $supportEmail, $whatsappUrl, $hostingerMail;
    ?>
    <?php if ($siteKey): ?>
        <div class="cf-turnstile" data-sitekey="<?=h($siteKey)?>" data-action="enquiry" data-size="flexible"></div>
        <script async defer src="https://challenges.cloudflare.com/turnstile/v0/api.js"></script>
    <?php endif ?>
    <div class="delivery-options" data-whatsapp="<?=h($whatsappUrl)?>"
         <?php if (!$whatsappUrl): ?> data-email="<?=h($email)?>" data-support-email="<?=h($supportEmail)?>"<?php endif ?>
         data-direct="<?=$siteKey || $hostingerMail ? '1' : '0'?>" data-turnstile="<?=$siteKey ? '1' : '0'?>">
        <?php if ($whatsappUrl): ?>
            <p><?=$hostingerMail ? 'Send by email here, or review your message in WhatsApp and tap Send.' : 'Review your completed enquiry in WhatsApp and tap Send when you’re ready.'?></p>
        <?php endif ?>
    </div>
    <?php
}

function enquiryFeedback(): void { ?>
    <?php global $whatsappUrl, $hostingerMail ?>
    <?php if ($whatsappUrl && $hostingerMail): ?>
        <button type="submit" class="email-submit" value="email" disabled><?php icon('mail') ?> Send by email</button>
    <?php endif ?>
    <div class="enquiry-feedback">
        <div class="enquiry-progress">
            <span class="enquiry-loader" hidden><?php loadingDots() ?></span>
            <p class="enquiry-status" role="status"></p>
        </div>
        <button class="enquiry-correct" type="button" hidden>Go to field</button>
        <?php if (!$whatsappUrl): ?>
            <button class="enquiry-correct enquiry-email-fallback" type="button" hidden>Open email app</button>
        <?php endif ?>
        <textarea aria-label="Enquiry draft" readonly hidden rows="6"></textarea>
    </div>
<?php }

function enquiryToast(): void { ?>
    <!-- The persistent inline status announces the same result to assistive technology. -->
    <div class="enquiry-toast" aria-hidden="true">
        <span class="enquiry-toast__badge">
            <?php icon('check') ?>
            <svg class="enquiry-toast__burst" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                <path d="M32 2v7M53 11l-5 5M62 32h-7M53 53l-5-5M32 62v-7M11 53l5-5M2 32h7M11 11l5 5"/>
            </svg>
        </span>
        <div class="enquiry-toast__copy">
            <strong></strong>
            <p></p>
        </div>
    </div>
<?php }
