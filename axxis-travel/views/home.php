<section class="hero" aria-labelledby="hero-heading">
    <div class="scenery">
        <div class="hero-sky" aria-hidden="true"></div>
        <picture>
            <source media="(max-width: 759px)" srcset="<?=assetUrl('images/makkah-portrait.webp')?>">
            <img alt="The Kaaba in Makkah at sunset" width="1774" height="887" fetchpriority="high"
                 srcset="<?=assetUrl('images/hero-haram-sm.webp')?> 1152w, <?=assetUrl('images/hero-haram.webp')?> 1774w"
                 sizes="100vw" src="<?=assetUrl('images/hero-haram.webp')?>">
        </picture>
        <div class="hero-arch" aria-hidden="true"></div>
    </div>
    <div class="hero-copy">
        <p class="eyebrow">A blessed journey</p>
        <a class="hero-registration" href="<?=h(COMPANY_REGISTER_URL)?>"><?php icon('checklist') ?> <span>UK registered company</span></a>
        <h1 id="hero-heading"><span>Your Umrah</span> <em>Our Priority</em></h1>
        <p class="intro">Travel with faith, comfort and complete peace of mind. <br>Let us be part of your spiritual journey.</p>
        <div class="hero-actions">
            <!--
            From Uiverse.io by Creatlydev - https://uiverse.io/Creatlydev/silly-cat-86
            MIT License, Copyright (c) Creatlydev (Samir Yangua Ruiz)
            -->
            <a class="hero-explore" href="<?=h(linkpage('Umrah Packages'))?>">
                <span class="hero-explore__icon" aria-hidden="true">
                    <?php foreach (['',' hero-explore__arrow--copy'] as $modifier): ?>
                        <svg class="hero-explore__arrow<?=$modifier?>" viewBox="0 0 14 15" width="10" height="11"
                             fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M13.376 11.552l-.264-10.44-10.44-.24.024 2.28 6.96-.048L.2 12.56l1.488 1.488 9.432-9.432-.048 6.912 2.304.024z" fill="currentColor"/>
                        </svg>
                    <?php endforeach ?>
                </span>
                Explore Packages
            </a>
            <div class="hero-contact-actions">
                <a class="btn hero-contact" href="<?=h(linkpage('Contact Us'))?>#contact-message"><?php icon('mail') ?>Contact Us</a>
                <?php if ($whatsappUrl): ?>
                    <a class="btn hero-whatsapp whatsapp-action" href="<?=h($whatsappUrl)?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp"><?php whatsappGlyph() ?>WhatsApp</a>
                <?php else: ?>
                    <span class="btn hero-whatsapp" role="link" aria-disabled="true" aria-label="WhatsApp unavailable"><?php whatsappGlyph(false) ?>WhatsApp</span>
                <?php endif ?>
            </div>
        </div>
    </div>
    <div class="booking-space">
        <div class="booking">
            <button type="button" class="booking-toggle" aria-controls="search" aria-expanded="false"><?php icon('date')?>Find Your Package<?php icon('down')?></button>
            <form method="get" action="<?=h(linkpage('Umrah Packages'))?>" id="search" aria-label="Find your package">
                <div class="booking-picker">
                    <label><?php icon('plane')?><span>From</span><select name="airport"><option value="">Any UK airport</option><?php options($airports)?></select><?php icon('down')?></label>
                    <button type="button" class="booking-picker-trigger" aria-haspopup="dialog" aria-controls="departure-picker" hidden>
                        <?php icon('plane')?><span><span>From</span><strong>Any UK airport</strong></span><?php icon('down')?>
                    </button>
                </div>
                <div class="booking-picker">
                    <label><?php icon('pin')?><span>Destination airport</span><select name="destination"><?php options($destinations)?></select><?php icon('down')?></label>
                    <button type="button" class="booking-picker-trigger" aria-haspopup="dialog" aria-controls="destination-picker" hidden>
                        <?php icon('pin')?><span><span>Destination airport</span><strong><?=h($destinations[0])?></strong></span><?php icon('down')?>
                    </button>
                </div>
                <div class="booking-picker">
                    <label class="travel-date"><?php icon('date')?><span>Travel Date</span><input type="date" name="date" min="<?=date('Y-m-d')?>" aria-label="Travel date"><span class="placeholder">Select date</span><?php icon('down')?></label>
                    <button type="button" class="booking-picker-trigger" aria-haspopup="dialog" aria-controls="travel-calendar" hidden>
                        <?php icon('date')?><span><span>Travel Date</span><strong>Select date</strong></span><?php icon('down')?>
                    </button>
                </div>
                <div class="booking-picker">
                    <label><?php icon('people')?><span>Pilgrims</span><select name="adults">
                        <?php for ($n=1;$n<=20;$n++): ?><option value="<?=$n?>"><?=$n?> <?=$n===1?'person':'people'?></option><?php endfor ?>
                    </select><?php icon('down')?></label>
                    <button type="button" class="booking-picker-trigger" aria-haspopup="dialog" aria-controls="pilgrim-picker" hidden>
                        <?php icon('people')?><span><span>Pilgrims</span><strong>1 person</strong></span><?php icon('down')?>
                    </button>
                </div>
                <button class="raised-action" type="submit"><?php raisedActionLabel('Find Your Package') ?></button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__.'/booking-pickers.php' ?>
<div id="packages" class="home-packages wrap">
    <section class="ramadan-offers" aria-labelledby="ramadan-heading">
        <h2 id="ramadan-heading">Ramadan <em>Special</em> Offers</h2>
        <div class="ramadan-cards">
            <?php foreach (['kaaba-evening' => 'Ramadan', 'madinah-dawn' => 'Last 10 Nights'] as $photo => $period): ?>
                <a class="ramadan-offer" href="<?=h($period === 'Ramadan' ? linkpage('Ramadan Umrah Packages') : quoteUrl(['category' => 'Last 10 Nights of Ramadan']))?>">
                    <span class="card-photo"><?php packageImage(['photo' => $photo]) ?></span>
                    <span class="ramadan-offer-copy">
                        <strong><em><?=h($period)?></em> Umrah</strong>
                        <span><?=$period === 'Ramadan' ? 'View packages' : 'Request a quote'?></span>
                        <span class="round"><?php icon('arrow') ?></span>
                    </span>
                </a>
            <?php endforeach ?>
        </div>
    </section>
    <?php
    $rowDescriptions = [
        3 => 'Flexible options for every pilgrim.',
        4 => 'Comfort and convenience for a rewarding journey.',
        5 => 'A premium experience with added comfort and service.',
    ];
    if (!$featuredRows) {
        foreach (['Economy', 'Family', 'Luxury'] as $category) {
            $featuredRows[0][] = ['title' => $category.' Umrah', 'category' => $category];
        }
    }
    foreach ($featuredRows as $stars => $offers): ?>
        <section class="featured" aria-labelledby="packages-<?=$stars?>-title">
            <div class="section-copy">
                <p class="eyebrow">Our packages</p>
                <?php if ($stars): ?>
                    <h2 id="packages-<?=$stars?>-title"><?=$stars?>-Star <em>Umrah</em> Packages</h2>
                    <p><?=h($rowDescriptions[$stars])?></p>
                    <?php buttonLink(linkpage('Umrah Packages', ['stars' => $stars]).'#package-results', 'View All Packages') ?>
                <?php else: ?>
                    <h2 id="packages-0-title">Choose Your Perfect <em>Umrah</em> Package</h2>
                    <?php quoteLink('Request a quote') ?>
                <?php endif ?>
            </div>
            <div class="carousel" role="region" aria-roledescription="carousel" aria-labelledby="packages-<?=$stars?>-title">
                <div class="window">
                    <div class="track">
                        <?php foreach ($offers as $offer) card($offer) ?>
                    </div>
                </div>
                <div class="carousel-controls" hidden>
                    <button type="button" class="circle previous" aria-label="Previous package"><?php icon('arrow')?></button>
                    <button type="button" class="circle next" aria-label="Next package"><?php icon('arrow')?></button>
                </div>
            </div>
        </section>
    <?php endforeach ?>
    <?php packageNavigation(false) ?>
</div>
<section class="package-overview wrap" id="package-overview" aria-labelledby="package-overview-title">
    <div class="package-overview-intro">
        <p class="eyebrow">Umrah packages</p>
        <h2 id="package-overview-title">Umrah from the UK, tailored to your budget</h2>
        <div class="package-overview-rule" aria-hidden="true"></div>
        <p>Our UK Umrah travel agents can arrange flights, hotels in Makkah and Madinah, visa assistance and transfers. Your quote will show exactly what’s included.</p>
        <ul class="package-overview-inclusions" aria-label="Available package options">
            <?php foreach (['plane'=>'Return flights','hotel'=>'Makkah & Madinah hotels','passport'=>'Visa assistance','car'=>'Private transfers'] as $symbol=>$label): ?>
                <li><?php icon($symbol) ?><?=h($label)?></li>
            <?php endforeach ?>
        </ul>
    </div>
    <div class="package-overview-star">
        <div class="package-overview-copy">
            <h3>Umrah Packages by Star</h3>
            <p>Compare 3-, 4- and 5-star hotel options for your Umrah journey. Choose your preferred comfort level, then compare stay lengths, departure airports and prices.</p>
            <nav class="package-star-links" aria-label="Browse packages by hotel class">
                <?php foreach ([3,4,5] as $stars): ?>
                    <a href="<?=h(linkpage('Umrah Packages',['stars'=>$stars]))?>"><?=$stars?>-star <?php icon('arrow') ?></a>
                <?php endforeach ?>
            </nav>
        </div>
        <div class="overview-photo"><img src="<?=assetUrl('images/tower.webp')?>" width="780" height="390" loading="lazy" decoding="async" alt="Illustration of the Makkah Clock Tower and surrounding buildings"></div>
    </div>
</section>
<section class="destination" id="destinations">
    <div class="city"><img width="1536" height="511" loading="lazy" src="<?=assetUrl('images/madinah.webp')?>" alt="The Green Dome and minarets of the Prophet’s Mosque in Madinah"></div>
    <div class="section-copy">
        <p class="eyebrow">Our destinations</p>
        <h2>Makkah &amp; Madinah</h2>
        <p class="subhead">Two Holy Cities, One Blessed Journey</p>
        <p>Experience the spiritual serenity of Makkah and the peaceful charm of Madinah.</p>
        <!--
        From Uiverse.io by cssbuttons-io - https://uiverse.io/cssbuttons-io/massive-mayfly-74
        MIT License, Copyright (c) cssbuttons-io (cssbuttons.io)
        -->
        <a class="destination-learn" href="<?=h(linkpage('Blogs & Umrah Guide'))?>">
            <span class="destination-learn__circle" aria-hidden="true">
                <span class="destination-learn__arrow"></span>
            </span>
            <span class="destination-learn__label">Umrah guide</span>
        </a>
    </div>
</section>
<section id="journey" class="journey wrap">
    <div class="section-copy">
        <p class="eyebrow">Your journey made easy</p>
        <h2>A Simple &amp; <br>Peaceful Process</h2>
        <p>From booking to return, we’re with you at every step.</p>
    </div>
    <ol>
        <?php foreach (['plane'=>['Choose','Your Package'],'passport'=>['Get Your Visa','Assistance'],'bed'=>['Enjoy Your Stay','in the Holy Cities'],'house'=>['Return Home','with Blessings']] as $symbol=>$text): ?>
            <li><span><?php icon($symbol)?></span><?=$text[0]?><br><?=$text[1]?></li>
        <?php endforeach ?>
    </ol>
</section>
<?php
$allQuestions = array_merge(...array_values($faqTopics));
$featuredQuestions = array_filter($allQuestions, fn($question) => !empty($question['featured']));
?>
<section id="faqs" class="home-faqs wrap" aria-labelledby="home-faq-heading">
    <div class="section-copy">
        <p class="eyebrow">Before you book</p>
        <h2 id="home-faq-heading">Frequently Asked Questions</h2>
    </div>
    <div class="faq-topic">
        <?php faqItems($featuredQuestions) ?>
    </div>
    <?php buttonLink(linkpage('FAQs'), 'View all FAQs', 'home-faqs-all') ?>
</section>
<section id="reviews" class="reviews wrap" aria-labelledby="reviews-heading">
    <div class="section-copy">
        <p class="eyebrow">Customer reviews</p>
        <h2 id="reviews-heading">What Our Pilgrims Say</h2>
    </div>
    <?php if (!$reviews): ?>
    <div class="review empty">
        <?php icon('quote')?>
        <div><h3>Our first reviews are yet to come</h3><p>We’ll share feedback here from pilgrims who have completed their journey with us.</p></div>
    </div>
    <?php else: ?>
    <div class="review-list" tabindex="0" aria-label="Reviews from completed journeys" data-lenis-prevent>
        <?php foreach ($reviews as $review): ?><blockquote class="review"><?php icon('quote')?><p><?=nl2br(h($review['body']))?></p></blockquote><?php endforeach ?>
    </div>
    <?php endif ?>
</section>
