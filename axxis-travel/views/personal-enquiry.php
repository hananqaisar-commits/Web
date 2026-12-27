<?php
$formUrl = linkpage('Get a Quote',['service'=>$enquiryService]).'#personal-enquiry';
$secureOrigin = $cfg['personal_enquiry_https_origin'] ?? '';
$value = fn(string $field, string $default = '') => h(post($field, $default));
?>
<div class="contact-layout personal-enquiry-layout">
    <section class="contact-details" aria-labelledby="personal-title">
        <h2 id="personal-title">Tell us your travel plans</h2>
        <p>Let us know where you’d like to go, who’s travelling and what help you need.</p>
        <h2>What happens next</h2>
        <p>We’ll reply using your preferred contact method. Your trip is confirmed only after you agree to the arrangements.</p>
        <h2>Before you send</h2>
        <p>Please keep passport numbers, payment details and sensitive documents out of your enquiry.</p>
    </section>
    <section id="personal-enquiry" class="panel personal-enquiry-card" aria-labelledby="personal-form-title" tabindex="-1">
        <h2 id="personal-form-title">Your personalised enquiry</h2>
        <?php if ($enquiryService !== ''): ?><p class="personal-enquiry-service"><?=h($enquiryService)?></p><?php endif ?>
        <?php notice() ?>
        <?php if (!$personalAvailable): ?>
            <?php if (!$secureTransport && is_string($secureOrigin)
                && preg_match('~^https://[a-z0-9.-]+(?::[0-9]{1,5})?$~iD', $secureOrigin)): ?>
                <p>Open the secure form to enter your travel and contact details.</p>
                <a class="btn raised-action" href="<?=h($secureOrigin.'/'.$formUrl)?>"><?php raisedActionLabel('Open secure enquiry') ?></a>
            <?php elseif (!$secureTransport): ?>
                <p>This form needs an HTTPS connection to accept personal details.</p>
            <?php else: ?>
                <p>Online personalised enquiries are temporarily unavailable. Please try again later.</p>
            <?php endif ?>
        <?php else: ?>
            <p>Fields marked * are required.</p>
            <form class="stack personal-enquiry-form" action="<?=h($formUrl)?>" method="post">
                <?php enquiryFields('personal-enquiry') ?>
                <div class="fields personal-enquiry-fields">
                    <label>Full name *<input required name="name" maxlength="150" autocomplete="name" value="<?=$value('name')?>"></label>
                    <label>Email address *<input required name="email" type="email" maxlength="254" autocomplete="email" value="<?=$value('email')?>"></label>
                    <label>Phone or WhatsApp *<input required name="phone" type="tel" minlength="6" maxlength="40" autocomplete="tel" value="<?=$value('phone')?>"></label>
                    <label>Departure country *<input required name="country" maxlength="80" value="<?=$value('country')?>"></label>
                    <label>Departure airport<input name="airport" maxlength="100" value="<?=$value('airport')?>"></label>
                    <label>Destination *<input required name="destination" maxlength="120" value="<?=$value('destination')?>"></label>
                    <label>Preferred travel dates<input name="dates" maxlength="120" placeholder="For example, 12–22 April" value="<?=$value('dates')?>"></label>
                    <label>Adults *<input required name="adults" type="number" min="1" max="99" value="<?=$value('adults','2')?>"></label>
                    <label>Children<input name="children" type="number" min="0" max="99" value="<?=$value('children','0')?>"></label>
                    <label>Budget per person (£)<input name="budget" type="number" min="0" max="99999999.99" step="0.01" value="<?=$value('budget')?>"></label>
                    <label>Preferred hotel category<select name="hotel">
                        <option value="">Flexible / please advise</option><?php options($choices['hotel'],post('hotel')) ?>
                    </select></label>
                    <label>Preferred reply method<select name="reply"><?php options(['Email','Phone','WhatsApp'],post('reply','Email')) ?></select></label>
                </div>
                <label>Services required<input name="services" maxlength="180" value="<?=$value('services',$enquiryService)?>"></label>
                <label>Additional requirements<textarea name="message" maxlength="2000" rows="4"><?=$value('message')?></textarea></label>
                <label class="consent"><input required name="consent" type="checkbox" value="1" <?=post('consent') === '1' ? 'checked' : ''?>>
                    <span>I understand that Axxis Travel will use my details to respond to this request. <a href="<?=h($privacyUrl)?>">Privacy Policy</a></span>
                </label>
                <?php enquirySubmitButton() ?>
            </form>
        <?php endif ?>
    </section>
</div>
