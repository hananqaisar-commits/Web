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
<p>Send an enquiry to request availability and a personalised price. This won’t reserve your place.</p>
<form class="panel stack quote" method="post">
    <?php csrf() ?>
    <input type="hidden" name="request" value="<?=h(post('request',bin2hex(random_bytes(16))))?>">
    <input type="hidden" name="action" value="enquiry">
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
    <button>Submit enquiry<?php icon('arrow')?></button>
</form>
