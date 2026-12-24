<?php
$copy = [
    'Umrah Visa'=>'Request assistance with current visa eligibility and application requirements. Approval is subject to the relevant authorities.',
    'Hotels'=>'Request accommodation in Makkah and Madinah, including economy and premium options.',
    'Flights'=>'Request flight options from UK airports, including direct and connecting itineraries.',
    'Transportation'=>'Enquire about airport transfers, private transport and Ziyarat arrangements.',
    'Other Travel Services'=>'Ask about international holidays, tourist visa assistance and group travel.',
    'About Us'=>'UmrahCare focuses on personalised travel planning for UK Umrah customers.',
    'Blogs & Umrah Guide'=>'Check passport validity, confirm current visa requirements, review hotel locations and prepare your travel documents.',
    'B2B Travel Agents'=>'Contact us to discuss trade enquiries and supplier partnerships.',
];
if (in_array($page,['Umrah Packages','Ramadan Umrah'],true)): ?>
    <p class="eyebrow">Explore your options</p>
    <h1><?=h($page)?></h1>
    <form method="get" class="panel filters">
        <input type="hidden" name="page" value="<?=h($page)?>">
        <?php if ($page !== 'Ramadan Umrah'): ?>
        <label>Category<select name="category"><option value="">All categories</option><?php options($categories,$filters['category']??'')?></select></label>
        <?php endif ?>
        <label>From<select name="airport"><option value="">All airports</option><?php options($airports,$filters['airport']??'')?></select></label>
        <label>Maximum price (£)<input type="number" name="budget" min="0" step="0.01" value="<?=h($filters['budget']??'')?>"></label>
        <?php foreach (['destination','date','adults'] as $key) if (isset($filters[$key])): ?>
            <input type="hidden" name="<?=$key?>" value="<?=h($filters[$key])?>">
        <?php endif ?>
        <button>Search packages</button>
        <a href="<?=linkpage($page)?>">Reset</a>
    </form>
    <?php if (array_intersect_key($filters,array_flip(['date','adults','destination']))): ?>
        <p>Your request · <?=h(implode(' · ',array_filter([$filters['destination']??'', $filters['date']??'',
            isset($filters['adults']) ? $filters['adults'].($filters['adults']==1?' pilgrim':' pilgrims') : ''])))?>.
            We’ll confirm dates, itinerary and availability when you request a quote.</p>
    <?php endif ?>
    <?php if ($packages): ?>
        <div class="results"><?php foreach ($packages as $p) card($p)?></div>
    <?php else: ?>
        <div class="panel">
            <h2><?=$filters?'No matching packages':'Plan a tailor-made journey'?></h2>
            <p>Request a personalised quote for your preferred dates, hotels and departure airport.</p>
            <?php buttonLink(linkpage('Get a Quote',$filters),'Request a quote') ?>
        </div>
    <?php endif ?>
<?php elseif ($page === 'Package'): ?>
    <a class="back" href="<?=h(linkpage(($filters['category']??'')==='Ramadan'?'Ramadan Umrah':'Umrah Packages',$filters))?>">← Back to packages</a>
    <article class="detail">
        <img src="assets/images/<?=packagePhoto($package['category'])?>.webp" width="780" height="390" alt="">
        <div>
            <p class="eyebrow"><?=h($package['category'])?></p>
            <h1><?=h($package['title'])?></h1>
            <p><?=h($package['airport'].' · '.$package['nights'].' nights')?></p>
            <h2>From <?=price($package['price'])?></h2>
            <p><?=nl2br(h($package['details']))?></p>
            <?php buttonLink(linkpage('Get a Quote',['package'=>$package['id']]+$filters),'Enquire now') ?>
        </div>
    </article>
<?php elseif (in_array($page,['Login','Register','Dashboard','Admin'],true)): ?>
    <?php require __DIR__.'/account.php' ?>
<?php elseif ($page === 'Not found'): ?>
    <h1>Page unavailable</h1><p>We couldn’t find that page or package.</p>
    <?php buttonLink(linkpage('Umrah Packages'),'Explore Packages') ?>
<?php elseif (in_array($page,$policies,true)): ?>
    <h1><?=h($page)?></h1><p>Draft page — company-specific legal information must be completed and reviewed before public launch or accepting bookings.</p>
<?php else: ?>
    <h1><?=h($page === 'Get a Quote' ? 'Plan your journey' : $page)?></h1>
    <?php if (isset($copy[$page])): ?><p class="intro"><?=h($copy[$page])?></p><?php endif ?>
    <?php if (in_array($page,['Get a Quote','Contact Us','B2B Travel Agents'],true)) require __DIR__.'/quote.php';
    else buttonLink(linkpage('Get a Quote'),'Get a quote'); ?>
<?php endif ?>
