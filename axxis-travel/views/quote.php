<?php
if ($enquiryService !== '') {
    require __DIR__.'/personal-enquiry.php';
    return;
}
$sample = !empty($package['sample']);
$defaults = [
    'adults' => $package['party_size'] ?? 2,
    'children' => 0,
    'infants' => 0,
    'makkah' => $package['makkah'] ?? '',
    'madinah' => $package['madinah'] ?? '',
];
if ($package) $defaults['hotel'] = $package['hotel_stars'].'-Star';
?>
<?php if ($package): ?>
    <h2><?=h($package['title'])?> · <?=$sample?'Example price':'From'?> <?=h(packagePrice($package))?></h2>
    <?php if ($sample): ?><p class="catalog-note">Sample itinerary. We’ll use this as a guide when preparing your actual quote.</p><?php endif ?>
<?php endif ?>
<p>Ask for availability and a personalised price at no charge. Sending an enquiry does not make a booking.</p>
<form id="quote-form" class="panel stack quote" method="post" action="<?=enquiryAction()?>" aria-label="Request a quote" tabindex="-1">
    <?php enquiryFields() ?>
    <input type="hidden" name="package" value="<?=h($package['id']??'')?>">
    <input type="hidden" name="category" value="<?=h($package['category'] ?? '')?>">
    <?php if (!$package): ?><p class="quote-preference" hidden></p><?php endif ?>
    <h2>Contact details</h2>
    <div class="fields">
        <label>Name<input required name="name" maxlength="150" autocomplete="name"></label>
        <?php if (!$whatsappUrl): ?><label>Email<input required type="email" name="email" maxlength="254" autocomplete="email"></label><?php endif ?>
        <label>Telephone<input required type="tel" name="phone" minlength="6" maxlength="40" autocomplete="tel"></label>
    </div>
    <h2>Travel preferences</h2>
    <div class="fields">
        <label>Departure airport<select name="airport" required><option value="">Select an airport</option><?php options($airports,$package['airport'] ?? '')?></select></label>
        <label>Destination airport<select name="destination"><?php options($destinations)?></select></label>
        <label>Travel date<input type="date" name="date" min="<?=date('Y-m-d')?>"></label>
        <?php foreach (['adults'=>'Adults','children'=>'Children','infants'=>'Infants','makkah'=>'Makkah nights','madinah'=>'Madinah nights','budget'=>'Budget (£)'] as $key=>$label): ?>
            <label><?=$label?><input type="number" name="<?=$key?>" min="<?=$key==='adults'?1:0?>" <?=$key==='budget'?'step="0.01" max="99999999.99"':'max="99"'?> <?=in_array($key,['adults','children','infants'])?'required':''?> value="<?=h($defaults[$key] ?? '')?>"></label>
        <?php endforeach ?>
        <?php foreach (['hotel'=>'Hotel category','room'=>'Room occupancy','visa'=>'Visa assistance','transport'=>'Transport'] as $key=>$label): ?>
            <label><?=$label?><select name="<?=$key?>"><?php options($choices[$key], $defaults[$key] ?? '')?></select></label>
        <?php endforeach ?>
    </div>
    <label>Additional requirements<textarea name="message" maxlength="2000"></textarea></label>
    <label class="consent"><input type="checkbox" required name="consent" value="1">
        <span>I understand that Axxis Travels will use my details to respond to my request. <a href="<?=h($privacyUrl)?>">Privacy Policy</a></span>
    </label>
    <?php deliveryOptions(); enquirySubmitButton(); enquiryFeedback() ?>
</form>
