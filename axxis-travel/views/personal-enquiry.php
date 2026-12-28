<div class="contact-layout personal-enquiry-layout">
    <section class="contact-details" aria-labelledby="personal-title">
        <h2 id="personal-title">Tell us your travel plans</h2>
        <p>Let us know where you’d like to go, who’s travelling and what help you need.</p>
        <h2>What happens next</h2>
        <p><?=$whatsappUrl ? 'We’ll reply on WhatsApp.' : 'We’ll reply using your preferred contact method.'?> Your trip is confirmed only after you agree to the arrangements.</p>
        <h2>Before you send</h2>
        <p>Please keep passport numbers, payment details and sensitive documents out of your enquiry.</p>
    </section>
    <section id="personal-enquiry" class="panel personal-enquiry-card" aria-labelledby="personal-form-title" tabindex="-1">
        <h2 id="personal-form-title">Your personalised enquiry</h2>
        <p class="personal-enquiry-service"><?=h($enquiryService)?></p>
        <p>Fields marked * are required.</p>
        <form class="stack personal-enquiry-form" method="post" action="<?=enquiryAction()?>">
            <?php enquiryFields() ?>
            <div class="fields personal-enquiry-fields">
                <label>Full name *<input required name="name" maxlength="150" autocomplete="name"></label>
                <?php if (!$whatsappUrl): ?><label>Email address *<input required name="email" type="email" maxlength="254" autocomplete="email"></label><?php endif ?>
                <label>Phone or WhatsApp *<input required name="phone" type="tel" minlength="6" maxlength="40" autocomplete="tel"></label>
                <label>Departure country *<input required name="country" maxlength="80"></label>
                <label>Departure airport<input name="airport" maxlength="100"></label>
                <label>Destination airport *<input required name="destination" maxlength="120"></label>
                <label>Preferred travel dates<input name="dates" maxlength="120" placeholder="For example, 12–22 April"></label>
                <label>Adults *<input required name="adults" type="number" min="1" max="99" value="2"></label>
                <label>Children<input name="children" type="number" min="0" max="99" value="0"></label>
                <label>Budget per person (£)<input name="budget" type="number" min="0" max="99999999.99" step="0.01"></label>
                <label>Preferred hotel category<select name="hotel">
                    <option value="">Flexible / please advise</option><?php options($choices['hotel']) ?>
                </select></label>
                <?php if (!$whatsappUrl): ?><label>Preferred reply method<select name="reply"><?php options(['Email','Phone','WhatsApp'], 'Email') ?></select></label><?php endif ?>
            </div>
            <label>Services required<input name="services" maxlength="180" value="<?=h($enquiryService)?>"></label>
            <label>Additional requirements<textarea name="message" maxlength="2000" rows="4"></textarea></label>
            <label class="consent"><input required name="consent" type="checkbox" value="1">
                <span>I understand that Axxis Travels will use my details to respond to this request. <a href="<?=h($privacyUrl)?>">Privacy Policy</a></span>
            </label>
            <?php deliveryOptions(); enquirySubmitButton(); enquiryFeedback() ?>
        </form>
    </section>
</div>
