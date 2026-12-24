<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/views/components.php';
?>
<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?=h($home ? 'Umrah packages from the UK' : ($package['title'] ?? $page))?> | UmrahCare</title>
    <meta name="description" content="Explore Umrah journeys from the UK. Compare packages, plan your stay in Makkah and Madinah and request a personalised quote.">
    <link rel="icon" href="assets/mark.svg">
    <link rel="preload" href="assets/fonts/newsreader-latin-standard-normal.woff2" as="font" type="font/woff2" crossorigin>
    <?php if ($home): ?>
    <link rel="preload" href="assets/fonts/newsreader-latin-standard-italic.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/vendor/lenis.css">
    <script defer src="assets/vendor/gsap.min.js"></script>
    <script defer src="assets/vendor/ScrollTrigger.min.js"></script>
    <script defer src="assets/vendor/lenis.min.js"></script>
    <script defer src="assets/carousel.js"></script>
    <script defer src="assets/motion.js"></script>
    <?php endif ?>
    <link rel="stylesheet" href="assets/style.css">
    <script defer src="assets/site.js"></script>
</head>
<body class="<?=$home?'home':'inside'?>">
<a class="skip" href="#content">Skip to content</a>
<header class="site-header">
    <div class="header-inner">
        <?php brand() ?>
        <nav class="navigation" id="navigation" aria-label="Main navigation">
            <?php pageLink('Home') ?>
            <?php foreach (['Packages'=>['Umrah Packages','Ramadan Umrah','Get a Quote'],
                'Hotels'=>['Hotels','Flights','Transportation','Other Travel Services'],
                'Visa Info'=>['Umrah Visa','Blogs & Umrah Guide']] as $group=>$links): ?>
            <details><summary><?=h($group)?><?php icon('down')?></summary>
                <div><?php foreach ($links as $p) pageLink($p) ?></div>
            </details>
            <?php endforeach; pageLink('About Us'); pageLink('Contact Us','Contact') ?>
        </nav>
        <a class="btn booking-link" href="<?=linkpage($user?'Dashboard':'Login')?>"><?php icon('person')?>My Booking<?php icon('arrow')?></a>
        <button type="button" class="menu-switch" aria-label="Menu" aria-expanded="false" aria-controls="navigation"><?php icon('menu');icon('close')?></button>
    </div>
</header>
<main id="content">
<?php if ($home): ?>
    <?php require __DIR__.'/views/home.php' ?>
<?php else: ?>
    <div class="inner wrap">
        <?php notice() ?>
        <?php require __DIR__.'/views/pages.php' ?>
    </div>
<?php endif ?>
</main>
<footer>
    <div class="wrap">
        <?php brand() ?>
        <div class="footer-links">
            <?php foreach (array_merge(array_slice($pages,1),$policies) as $p) pageLink($p); ?>
        </div>
        <?php if (!empty($cfg['whatsapp'])): ?>
        <a class="btn" href="https://wa.me/<?=h(preg_replace('/\D/','',$cfg['whatsapp']))?>">WhatsApp</a>
        <?php endif ?>
    </div>
</footer>
</body>
</html>
