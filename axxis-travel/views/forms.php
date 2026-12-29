<?php
function enquiryAction(): string {
    global $cloudDelivery;
    return $cloudDelivery ? '/api/enquiry.php' : '#';
}

function enquiryFields(?string $topic = null): void {
    global $page, $package, $enquiryService;
    $topic ??= $enquiryService ?: ($page === 'Get a Quote' ? 'Umrah' : $page);
    ?>
    <?php if ($topic !== 'Contact Us'): ?><input type="hidden" name="topic" value="<?=h($topic)?>"><?php endif ?>
    <input type="hidden" name="itinerary" value="<?=h($package['title']??'')?>">
    <label hidden>Leave blank<input name="company_website" autocomplete="off" tabindex="-1"></label>
    <noscript><p>Enable JavaScript to submit your query, or contact the team using the details below.</p></noscript>
    <?php
}

function enquiryEmailField(): void { ?>
    <label>Email address *<input type="email" name="email" maxlength="254" autocomplete="email" required></label>
<?php }

function deliveryLabel(): string {
    return 'Submit Query';
}

function enquiryFeedback(): void {
    global $whatsappUrl, $cloudDelivery; ?>
    <div class="enquiry-feedback"<?=$cloudDelivery ? '' : ' data-whatsapp="'.h($whatsappUrl).'"'?>>
        <div class="enquiry-progress">
            <span class="enquiry-loader" hidden><?php loadingDots() ?></span>
            <p class="enquiry-status" role="status"></p>
        </div>
        <button class="enquiry-correct" type="button" hidden>Go to field</button>
    </div>
<?php }

function enquiryToast(): void {
    global $whatsappUrl; ?>
    <dialog class="enquiry-toast" aria-labelledby="confirmation-title" aria-describedby="confirmation-message" data-lenis-prevent>
        <button type="button" class="confirmation-close" aria-label="Close confirmation" autofocus><?php icon('close') ?></button>
        <span class="enquiry-toast__badge">
            <?php icon('check') ?>
            <svg class="enquiry-toast__burst" aria-hidden="true" viewBox="0 0 64 64" fill="none">
                <path d="M32 2v7M53 11l-5 5M62 32h-7M53 53l-5-5M32 62v-7M11 53l5-5M2 32h7M11 11l5 5"/>
            </svg>
        </span>
        <div class="enquiry-toast__copy">
            <strong id="confirmation-title">Thank you, <bdi></bdi>!</strong>
            <p id="confirmation-message">We’ve received your request. Our travel team will be in touch shortly.</p>
        </div>
        <?php if ($whatsappUrl): ?>
            <a class="btn whatsapp-action" href="<?=h($whatsappUrl)?>" target="_blank" rel="noopener noreferrer"><?php whatsappGlyph() ?>Chat on WhatsApp</a>
        <?php endif ?>
    </dialog>
<?php }
