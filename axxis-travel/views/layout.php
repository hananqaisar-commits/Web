<?php
$hasEnquiry = $catalogSection !== null || in_array($page, ['Contact Us', 'Get a Quote', 'B2B Travel Agents'], true);
$pageStyles = match (true) {
    $home => 'home-extras.css',
    $page === 'About Us' => 'about.css',
    $servicePage !== null => 'service-pages.css',
    $catalogSection !== null => 'catalog.css',
    $hasEnquiry => 'enquiry.css',
    default => null,
};
$description = $servicePage['intro'] ?? match ($page) {
    'About Us' => 'Meet Axxis Travel and see how we help you plan Umrah, international tours, hotel stays and visa enquiries.',
    'Contact Us' => 'Contact Axxis Travel with questions about your Umrah journey, travel dates, visas or accommodation.',
    default => 'Explore Umrah journeys from the UK. Compare packages, plan your stay in Makkah and Madinah and request a personalised quote.',
};
?>
<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#fbe9d7">
    <title><?=h($home ? 'Umrah packages from the UK' : ($package['title'] ?? $page))?> | Axxis Travel</title>
    <meta name="description" content="<?=h($description)?>">
    <link rel="icon" type="image/svg+xml" sizes="any" href="/assets/brand/axxis-travels-burgundy.svg">
    <link rel="stylesheet" href="<?=assetUrl('style.css')?>">
    <?php if ($pageStyles): ?>
    <link rel="stylesheet" href="<?=assetUrl($pageStyles)?>">
    <?php endif ?>
    <?php if ($catalogSection !== null): ?>
    <link rel="stylesheet" href="<?=assetUrl('enquiry.css')?>">
    <?php endif ?>
    <?php if ($home || $catalogSection !== null || $page === 'Package'): ?>
    <link rel="stylesheet" href="<?=assetUrl('package-details.css')?>">
    <?php endif ?>
    <link rel="preload" href="/assets/fonts/newsreader-latin-standard-normal.woff2" as="font" type="font/woff2" crossorigin>
    <script defer src="<?=assetUrl('page-loading.js')?>"></script>
    <script defer src="<?=assetUrl('motion-preference.js')?>"></script>
    <script defer src="<?=assetUrl('site.js')?>"></script>
    <?php if ($page === 'Package' || $hasEnquiry): ?>
    <script defer src="<?=assetUrl('enquiry.js')?>"></script>
    <?php endif ?>
    <?php if ($home): ?>
    <link rel="preload" href="/assets/fonts/newsreader-latin-standard-italic.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/vendor/lenis.css">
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
        <a class="header-brand" href="<?=h(linkpage('Home'))?>" aria-label="Axxis Travel home">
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
            <?php foreach (['International Tours','Visa Assistance','Hotels'] as $service) pageLink($service); ?>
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
<?php elseif ($servicePage !== null): ?>
    <?php require __DIR__.'/travel-service.php' ?>
<?php elseif ($page === 'Contact Us'): ?>
    <?php require __DIR__.'/contact.php' ?>
<?php elseif ($page === 'About Us'): ?>
    <?php require __DIR__.'/about.php' ?>
<?php else: ?>
    <div class="inner wrap<?=$catalogSection !== null ? ' catalog-page' : ''?>">
        <?php require __DIR__.'/pages.php' ?>
    </div>
<?php endif ?>
</main>
<?php require __DIR__.'/footer.php' ?>
<?php require __DIR__.'/cookie-notice.php' ?>
<?php if ($hasEnquiry) enquiryToast(); ?>
</body>
</html>
