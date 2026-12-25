<?php
$defaults = ['airport'=>$package['airport']??($filters['airport']??''),
    'adults'=>$filters['adults']??($package['party_size']??'2'),'children'=>'0','infants'=>'0'] + $filters;
if (isset($package['hotel_stars'])) $defaults['hotel'] = $package['hotel_stars'].'-Star';
$sample = !empty($package['sample']);
if ($sample) $defaults += ['makkah'=>$package['makkah'],'madinah'=>$package['madinah']];
$value = fn($key) => post($key, (string)($defaults[$key]??''));
?>
<?php if ($package): ?>
    <h2><?=h($package['title'])?> · <?=$sample?'Example price':'From'?> <?=price($package['price'])?></h2>
    <?php if ($sample): ?><p class="catalog-note">Sample itinerary. We’ll use this as a guide when preparing your actual quote.</p><?php endif ?>
<?php elseif (isset($filters['category'])): ?>
    <h2><?=h($filters['category']==='Umrah and Holiday' ? $filters['category'] : $filters['category'].' Umrah')?></h2>
<?php endif ?>
<p>Ask for availability and a personalised price at no charge. Sending an enquiry does not make a booking.</p>
<form class="panel stack quote" method="post">
    <?php enquiryFields('enquiry') ?>
    <input type="hidden" name="package" value="<?=h($package['id']??'')?>">
    <input type="hidden" name="category" value="<?=h($filters['category']??'')?>">
    <h2>Contact details</h2>
    <div class="fields">
        <label>Name<input required name="name" maxlength="150" value="<?=h($value('name'))?>" autocomplete="name"></label>
        <label>Email<input required type="email" name="email" maxlength="254" value="<?=h($value('email'))?>" autocomplete="email"></label>
        <label>Telephone<input required type="tel" name="phone" minlength="6" maxlength="40" value="<?=h($value('phone'))?>" autocomplete="tel"></label>
    </div>
    <h2>Travel preferences</h2>
    <div class="fields">
        <label>Departure airport<select name="airport"><?php options($airports,$value('airport'))?></select></label>
        <label>Destination<select name="destination"><?php options($destinations,$value('destination'))?></select></label>
        <label>Travel date<input type="date" name="date" min="<?=date('Y-m-d')?>" value="<?=h($value('date'))?>"></label>
        <?php foreach (['adults'=>'Adults','children'=>'Children','infants'=>'Infants','makkah'=>'Makkah nights','madinah'=>'Madinah nights','budget'=>'Budget (£)'] as $key=>$label): ?>
            <label><?=$label?><input type="number" name="<?=$key?>" min="<?=$key==='adults'?1:0?>" <?=$key==='budget'?'step="0.01" max="99999999.99"':'max="99"'?> <?=in_array($key,['adults','children','infants'])?'required':''?> value="<?=h($value($key))?>"></label>
        <?php endforeach ?>
        <?php foreach (['hotel'=>'Hotel category','room'=>'Room occupancy','visa'=>'Visa assistance','transport'=>'Transport'] as $key=>$label): ?>
            <label><?=$label?><select name="<?=$key?>"><?php options($choices[$key],$value($key))?></select></label>
        <?php endforeach ?>
    </div>
    <label>Additional requirements<textarea name="message" maxlength="2000"><?=h($value('message'))?></textarea></label>
    <label class="consent"><input type="checkbox" required name="consent" value="1">
        <span>I understand that Axxis Travel will use my details to respond to my request. <a href="<?=h($privacyUrl)?>">Privacy Policy</a></span>
    </label>
    <!--
    From Uiverse.io by adamgiebl - https://uiverse.io/adamgiebl/smart-moth-68
    MIT License, Copyright (c) adamgiebl (Adam Giebl)
    -->
    <button class="enquiry-send" type="submit">
        <span class="enquiry-send__flight" aria-hidden="true">
            <span class="enquiry-send__bob">
                <svg class="enquiry-send__plane" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
                    <path fill="currentColor" d="M1.946 9.315c-.522-.174-.527-.455.01-.634l19.087-6.362c.529-.176.832.12.684.638l-5.454 19.086c-.15.529-.455.547-.679.045L12 14l6-8-8 6-8.054-2.685z"/>
                </svg>
            </span>
        </span>
        <span class="enquiry-send__label">Submit enquiry</span>
    </button>
</form>
