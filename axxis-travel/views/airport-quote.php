<section class="airport-quote-panel panel" id="airport-quote" aria-labelledby="airport-quote-heading" tabindex="-1">
    <p class="eyebrow">Free quote</p>
    <h2 id="airport-quote-heading">Need a quote from your airport?</h2>
    <p><?php if ($siteKey || $email || $whatsappUrl): ?>
        Tell us where you want to fly from and a specialist will reply the same day, with no obligation.
    <?php else: ?>
        Tell us where you want to fly from and prepare a free quote request.
    <?php endif ?></p>
    <form class="airport-quote-form stack" method="post" action="<?=enquiryAction()?>" aria-labelledby="airport-quote-heading">
        <?php enquiryFields('Airport Quote') ?>
        <div class="fields">
            <label>Departure airport
                <select name="airport" required><option value="">Select your airport</option><?php options($airports) ?></select>
            </label>
            <label>Month
                <select name="month" required><option value="">Select a month</option><?php options(TRAVEL_MONTHS) ?></select>
            </label>
            <label>Days
                <select name="days" required>
                    <option value="">Select days</option>
                    <?php foreach (QUOTE_DAYS as $days): ?><option value="<?=$days?>"><?=$days?> days</option><?php endforeach ?>
                </select>
            </label>
            <label>Persons
                <select name="persons" required>
                    <option value="">Select the number of travellers</option>
                    <?php for ($people = 1; $people <= 20; $people++): ?>
                        <option value="<?=$people?>"><?=$people?> <?=$people === 1 ? 'person' : 'people'?></option>
                    <?php endfor ?>
                </select>
            </label>
            <label>Full name<input name="name" autocomplete="name" required maxlength="150"></label>
            <label>Contact number<input type="tel" name="phone" autocomplete="tel" required maxlength="40" minlength="6" pattern="[+0-9 .\(\)\-]{6,40}"></label>
            <?php if (!$whatsappUrl): ?><label>Email<input type="email" name="email" autocomplete="email" required maxlength="254"></label><?php endif ?>
        </div>
        <label>Message (optional)<textarea name="message" rows="4" maxlength="2000" placeholder="Preferred dates, hotel class or anything else we should know."></textarea></label>
        <label class="consent"><input type="checkbox" name="consent" required value="1">
            <span>I understand that Axxis Travels will use my details to respond to this enquiry. <a href="<?=h($privacyUrl)?>">Privacy Policy</a></span>
        </label>
        <?php deliveryOptions(); enquirySubmitButton(); enquiryFeedback() ?>
    </form>
</section>
