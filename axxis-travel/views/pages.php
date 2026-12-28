<?php
$copy = [
    'Flights'=>'Request flight options from UK airports, including direct and connecting itineraries.',
    'Transportation'=>'Enquire about airport transfers, private transport and Ziyarat arrangements.',
    'Other Travel Services'=>'Ask about international holidays, tourist visa assistance and group travel.',
    'B2B Travel Agents'=>'Contact us to discuss trade enquiries and supplier partnerships.',
];
if ($catalogSection !== null): ?>
    <?php require __DIR__.'/catalog.php' ?>
<?php elseif ($page === 'Package'): ?>
    <nav class="package-trail" aria-label="Breadcrumb">
        <?php pageLink('Home') ?><span aria-hidden="true">/</span>
        <a class="back" href="<?=h(linkpage('Umrah Packages'))?>#package-results">Umrah Packages</a>
    </nav>
    <article class="detail">
        <?php packageImage($package, true) ?>
        <div>
            <p class="eyebrow"><?=!empty($package['sample'])?'Sample itinerary':h($package['category'])?></p>
            <h1><?=h($package['title'])?></h1>
            <?php hotelStars((int)($package['hotel_stars']??0)) ?>
            <p><?=h(($package['airport'] ?? 'UK departure').' · '.$package['nights'].' nights')?></p>
            <?php if (isset($package['party_size'])): ?><p><?php icon('people') ?> <?=h(partyLabel((int)$package['party_size']))?></p><?php endif ?>
            <h2><?=!empty($package['sample'])?'Example price':'From'?> <?=h(packagePrice($package))?></h2>
            <p class="catalog-note">Cover image is illustrative.<?php if (!empty($package['sample'])): ?> Request a quote for actual prices, dates and inclusions.<?php endif ?></p>
            <?php packageDisclosure($package) ?>
            <div class="package-detail-actions">
                <?php quoteLink(empty($package['sample'])?'Enquire now':'Request a tailored quote', ['package'=>$package['id']]) ?>
                <?php if (isset($contactMethods['phone'])): ?>
                    <a class="btn package-call" href="<?=h($contactMethods['phone'][2])?>"><?php icon('phone') ?> Call</a>
                <?php endif ?>
                <div class="package-action-pair">
                    <?php packageLike($package) ?>
                    <?php if ($whatsappUrl) packageWhatsapp(true, $package); ?>
                </div>
            </div>
        </div>
    </article>
<?php elseif ($page === 'Terms and Conditions'): ?>
    <?php require __DIR__.'/terms.php' ?>
<?php elseif ($page === 'Blogs & Umrah Guide'): ?>
    <?php require __DIR__.'/umrah-guide.php' ?>
<?php elseif ($page === 'Cookie Policy'): ?>
    <?php require __DIR__.'/cookie-policy.php' ?>
<?php elseif ($page === 'Privacy Policy'): ?>
    <?php require __DIR__.'/privacy.php' ?>
<?php elseif ($page === 'Booking Conditions'): ?>
    <?php require __DIR__.'/booking-conditions.php' ?>
<?php elseif (in_array($page,$policies,true)): ?>
    <h1><?=h($page)?></h1><p>Draft page — company-specific legal information must be completed and reviewed before public launch or accepting bookings.</p>
<?php else: ?>
    <h1><?=h($page === 'Get a Quote' ? 'Plan your journey' : $page)?></h1>
    <?php if (isset($copy[$page])): ?><p class="intro"><?=h($copy[$page])?></p><?php endif ?>
    <?php if (in_array($page,['Get a Quote','B2B Travel Agents'],true)): ?>
        <?php require __DIR__.'/quote.php' ?>
    <?php elseif ($page === 'Other Travel Services'): ?>
        <ul class="travel-services-links">
            <?php foreach (['Flights', 'Transportation', ...array_keys($travelServices)] as $service): ?>
                <li><?php pageLink($service) ?></li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <?php quoteLink('Get a quote') ?>
    <?php endif ?>
<?php endif ?>
