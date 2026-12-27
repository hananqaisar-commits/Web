<?php
$theme = $servicePage['hero'];
$tours = $theme === 'tours';
$enquiry = ['service' => $page];
?>
<article class="travel-service service-<?=h($theme)?>">
    <header class="service-hero">
        <div class="service-hero-copy">
            <h1><?=h($page)?></h1>
            <p><?=h($servicePage['intro'])?></p>
            <?php quoteLink($tours ? 'Plan your trip' : 'Request a quotation', $enquiry, 'service-action') ?>
        </div>
        <div class="service-hero-art" aria-hidden="true">
            <?php if ($tours): ?>
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="service-curve">
                    <defs>
                        <clipPath id="tour-window" clipPathUnits="objectBoundingBox">
                            <path d="M0 1C.075 .68 .065 .21 .24 0H1V1Z"/>
                        </clipPath>
                    </defs>
                    <path d="M-12 102C2 102 0 28 20 0" vector-effect="non-scaling-stroke"/>
                </svg>
            <?php endif ?>
            <?php serviceImage($theme, 'hero') ?>
        </div>
    </header>
    <section class="service-details" aria-labelledby="service-details-title">
        <h2 id="service-details-title"><?=h($servicePage['heading'])?></h2>
        <div class="service-cards">
            <?php foreach ($servicePage['items'] as $index => $item): ?>
                <section class="service-card">
                    <?php if (isset($item['image'])): ?>
                        <div class="service-card-art">
                            <?php serviceImage($item['image'], $tours && $index === 0 ? 'featured' : 'card', 'Illustration of '.$item['title']) ?>
                        </div>
                    <?php endif ?>
                    <h3><?=h($item['title'])?></h3>
                    <?php if (isset($item['icon'])): ?>
                        <span class="service-icon"><?php icon($item['icon']) ?></span>
                    <?php endif ?>
                    <p><?=h($item['copy'])?></p>
                </section>
            <?php endforeach ?>
        </div>
    </section>
    <section class="travel-service-quote" aria-labelledby="service-quote-title">
        <h2 id="service-quote-title">Plan your trip with us</h2>
        <p>Tell us what you need and we’ll follow up with a personalised quote.</p>
        <?php quoteLink('Request a quotation', $enquiry, 'service-action') ?>
        <svg class="service-ornament" viewBox="0 0 180 110" aria-hidden="true">
            <?php if ($tours): ?>
                <?php for ($y = 0; $y < 100; $y += 9): ?>
                    <path transform="translate(0 <?=$y?>)" d="M0 110C100 93 101 17 185 0"/>
                <?php endfor ?>
            <?php else: ?>
                <defs>
                    <pattern id="service-stars" patternUnits="userSpaceOnUse" width="48" height="48" patternTransform="rotate(15)">
                        <path d="M24 0 31 7H41V17L48 24 41 31V41H31L24 48 17 41H7V31L0 24 7 17V7H17Z"/>
                    </pattern>
                </defs>
                <path fill="url(#service-stars)" stroke="none" d="M0 110 115 0H180V110Z"/>
            <?php endif ?>
        </svg>
    </section>
</article>
