<?php
$hasEnquiry = $catalogSection !== null || in_array($page, ['Contact Us', 'Get a Quote', 'B2B Travel Agents', 'Flights'], true);
$pageStyles = match (true) {
    $home => 'home-extras.css',
    $page === 'Flights' => 'flights.css',
    $page === 'About Us' => 'about.css',
    $servicePage !== null => 'service-pages.css',
    $catalogSection !== null => 'catalog.css',
    $hasEnquiry => 'enquiry.css',
    default => null,
};
?>
<!doctype html>
<html lang="<?=$language?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#fbe9d7">
    <title><?=h($title)?></title>
    <link rel="canonical" href="<?=h($canonical)?>">
    <?php if ($production && $indexable): ?>
    <link rel="alternate" hreflang="en-GB" href="<?=h(UK_ORIGIN.$path)?>">
    <link rel="alternate" hreflang="en" href="<?=h(GLOBAL_ORIGIN.$path)?>">
    <link rel="alternate" hreflang="x-default" href="<?=h(GLOBAL_ORIGIN.$path)?>">
    <link rel="alternate" type="text/markdown" href="<?=h($canonical)?>index.md">
    <?php endif ?>
    <meta name="robots" content="<?=$production && $indexable ? 'max-image-preview:large' : 'noindex,follow'?>">
    <?php if ($home && $production && $verification): ?><meta name="google-site-verification" content="<?=h($verification)?>"><?php endif ?>
    <meta property="og:site_name" content="<?=h(SITE_NAME)?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="en_GB">
    <meta property="og:title" content="<?=h($title)?>">
    <meta property="og:description" content="<?=h($home ? HOME_SHARE_DESCRIPTION : $description)?>">
    <meta property="og:url" content="<?=h($canonical)?>">
    <meta property="og:image" content="<?=h($origin.$shareImage)?>">
    <?php if ($home): ?>
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="The Prophet’s Mosque in Madinah above the Axxis Travels name">
    <meta name="twitter:card" content="summary_large_image">
    <?php endif ?>
    <?php if ($home || $page === 'About Us'): ?>
    <script type="application/ld+json"><?=json_encode($agency, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_SLASHES)?></script>
    <?php endif ?>
    <?php if ($page === 'Package' && $indexable): ?>
    <script type="application/ld+json"><?=json_encode(packageBreadcrumbs($origin, $package), JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_SLASHES)?></script>
    <?php endif ?>
    <?php if ($home): ?>
    <script type="application/ld+json"><?=json_encode($website, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_SLASHES)?></script>
    <link rel="preload" as="image" href="<?=assetUrl('images/makkah-portrait.webp')?>" media="(max-width:759px)" fetchpriority="high">
    <link rel="preload" as="image" imagesrcset="<?=assetUrl('images/hero-haram-sm.webp')?> 1152w, <?=assetUrl('images/hero-haram.webp')?> 1774w" imagesizes="100vw" media="(min-width:760px)" fetchpriority="high">
    <?php endif ?>
    <meta name="description" content="<?=h($description)?>">
    <link rel="icon" type="image/png" sizes="96x96" href="/assets/brand/axxis-favicon.png">
    <link rel="stylesheet" href="<?=assetUrl('style.css')?>">
    <?php if ($pageStyles): ?>
    <link rel="stylesheet" href="<?=assetUrl($pageStyles)?>">
    <?php endif ?>
    <?php if ($home || $page === 'FAQs'): ?>
    <link rel="stylesheet" href="<?=assetUrl('faqs.css')?>">
    <?php endif ?>
    <?php if ($page === 'Flights'): ?>
    <script defer src="<?=assetUrl('flights.js')?>"></script>
    <?php endif ?>
    <?php if ($catalogSection !== null || $page === 'Flights'): ?>
    <link rel="stylesheet" href="<?=assetUrl('enquiry.css')?>">
    <?php endif ?>
    <?php if ($home || $catalogSection !== null || $page === 'Package'): ?>
    <link rel="stylesheet" href="<?=assetUrl('package-details.css')?>">
    <?php endif ?>
    <link rel="preload" href="/assets/fonts/newsreader-latin-standard-normal.woff2" as="font" type="font/woff2" crossorigin>
    <script defer src="<?=assetUrl('page-loading.js')?>"></script>
    <script defer src="<?=assetUrl('motion-preference.js')?>"></script>
    <script defer src="<?=assetUrl('site.js')?>"></script>
    <?php if ($home || $page === 'FAQs'): ?>
    <script defer src="<?=assetUrl('faqs.js')?>"></script>
    <?php endif ?>
    <?php if ($page === 'Package' || $hasEnquiry): ?>
    <script defer src="<?=assetUrl('enquiry.js')?>"></script>
    <?php endif ?>
    <?php if ($home): ?>
    <link rel="preload" href="/assets/fonts/newsreader-latin-standard-italic.woff2" as="font" type="font/woff2" crossorigin media="(min-width:760px)">
    <link rel="stylesheet" href="/assets/vendor/lenis.css">
    <?php endif ?>
    <?php if ($home || $page === 'Flights'): ?>
    <link rel="stylesheet" href="<?=assetUrl('booking-pickers.css')?>">
    <script defer src="<?=assetUrl('booking-pickers.js')?>"></script>
    <?php endif ?>
    <?php if ($home || $catalogSection !== null): ?>
    <script defer fetchpriority="low" src="/assets/vendor/gsap.min.js"></script>
    <script defer fetchpriority="low" src="/assets/vendor/ScrollTrigger.min.js"></script>
    <?php endif ?>
    <?php if ($home): ?>
    <script defer fetchpriority="low" src="/assets/vendor/lenis.min.js"></script>
    <script defer src="<?=assetUrl('carousel.js')?>"></script>
    <script defer src="<?=assetUrl('motion.js')?>"></script>
    <?php elseif ($catalogSection !== null): ?>
    <script defer src="<?=assetUrl('catalog.js')?>"></script>
    <?php endif ?>
</head>
<body class="<?=$home?'home':'inside'?>">
<a class="skip" href="#content">Skip to content</a>
<div class="page-loading" role="status" hidden>
    <?php loadingDots() ?> <span>Loading page…</span>
</div>
<header class="site-header">
    <div class="header-inner">
        <!-- Knock out the white matte at render time, keeping the footer artwork intact. -->
        <svg aria-hidden="true" width="0" height="0" style="position:absolute">
            <filter id="navbar-ink" color-interpolation-filters="sRGB">
                <feColorMatrix values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 -2 -2 4 0"/>
            </filter>
        </svg>
        <a class="header-brand" href="<?=h(linkpage('Home'))?>" aria-label="Axxis Travels home">
            <img src="/assets/brand/axxis-travels-burgundy.svg" width="127" height="84" alt="">
        </a>
        <details class="menu-disclosure">
            <summary class="menu-switch" aria-label="Menu" aria-controls="navigation"><?php icon('menu'); icon('close') ?></summary>
        </details>
        <nav class="navigation" id="navigation" aria-label="Main navigation">
            <span class="navigation__glider" aria-hidden="true"></span>
            <?php pageLink('Home') ?>
            <details>
                <summary<?=$catalogSection !== null || $page === 'Package' ? ' data-current' : ''?>>Packages<?php icon('down') ?></summary>
                <!-- From Uiverse.io by FH638 -->
                <div class="navigation__dropdown">
                    <?php foreach ($catalogSections as $sectionName => $section): ?>
                        <a href="<?=h(linkpage($sectionName))?>"<?=$page === $sectionName ? ' aria-current="page"' : ''?>><span class="navigation__package-label"><?php icon($section['icon']) ?><?=h($sectionName)?></span></a>
                    <?php endforeach ?>
                </div>
            </details>
            <?php foreach (['Flights','International Tours','Visa Assistance','Hotels'] as $service) pageLink($service); ?>
            <?php pageLink('About Us','About'); pageLink('Contact Us','Contact','contact-message') ?>
        </nav>
        <a class="booking-link raised-action" href="<?=h(quoteUrl())?>"<?=$page === 'Get a Quote' ? ' aria-current="page"' : ''?>>
            <span class="raised-action__top">Plan my Umrah <span class="booking-link__arrow" aria-hidden="true"><?php icon('arrow') ?></span></span>
        </a>
    </div>
</header>
<main id="content">
<?php if ($home): ?>
    <?php require __DIR__.'/home.php' ?>
<?php elseif ($page === 'Flights'): ?>
    <?php require __DIR__.'/flights.php' ?>
<?php elseif ($servicePage !== null): ?>
    <?php require __DIR__.'/travel-service.php' ?>
<?php elseif ($page === 'Contact Us'): ?>
    <?php require __DIR__.'/contact.php' ?>
<?php elseif ($page === 'FAQs'): ?>
    <?php require __DIR__.'/faqs.php' ?>
<?php elseif ($page === 'About Us'): ?>
    <?php require __DIR__.'/about.php' ?>
<?php else: ?>
    <div class="inner wrap<?=$catalogSection !== null ? ' catalog-page' : ''?>">
        <?php require __DIR__.'/pages.php' ?>
    </div>
<?php endif ?>
</main>
<?php
$quickEnquiry = match (true) {
    $page === 'Flights' => '#flight-quote',
    $page === 'Contact Us' => '#contact-message',
    $page === 'Package' => quoteUrl(['package' => $package['id']]),
    $catalogSection !== null => '#airport-quote',
    $servicePage !== null => quoteUrl(['service' => $page]),
    $enquiryService !== '' => '#personal-enquiry',
    $hasEnquiry => '#quote-form',
    default => linkpage('Contact Us').'#contact-message',
};
?>
<aside class="quick-contact" aria-label="Quick contact" hidden>
    <?php if ($whatsappUrl): ?>
        <a class="whatsapp-action" href="<?=h($whatsappUrl)?>" target="_blank" rel="noopener noreferrer"><?php whatsappGlyph() ?>WhatsApp</a>
    <?php endif ?>
    <a class="quick-enquire" href="<?=h($quickEnquiry)?>">Enquire now <?php icon('arrow') ?></a>
</aside>
<?php require __DIR__.'/footer.php' ?>
<?php require __DIR__.'/cookie-notice.php' ?>
<?php if ($hasEnquiry) enquiryToast(); ?>
<script defer src="<?=assetUrl('tawk-api.js')?>"></script>
<script defer src="<?=assetUrl('tawk-widget.js')?>"></script>
</body>
</html>
