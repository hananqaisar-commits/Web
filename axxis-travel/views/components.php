<?php
function icon(string $id): void {
    static $paths = [
        'arrow'=>'M4 12h16m-6-6 6 6-6 6',
        'check'=>'m5 12 4 4L19 6',
        'filter'=>'M3 6h8m4 0h6M3 12h3m4 0h11M3 18h13m4 0h1M11 6a2 2 0 1 0 4 0 2 2 0 1 0-4 0ZM6 12a2 2 0 1 0 4 0 2 2 0 1 0-4 0Zm10 6a2 2 0 1 0 4 0 2 2 0 1 0-4 0Z',
        'mail'=>'M3 5h18v14H3Zm0 1 9 7 9-7',
        'phone'=>'M4 3h4l2 5-2 2c1 3 3 5 6 6l2-2 5 2v4c-1 3-7 1-11-2S3 11 3 7q0-3 1-4Z',
        'chat'=>'M6 4h12a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H9l-5 3v-3a3 3 0 0 1-1-3V7a3 3 0 0 1 3-3Zm2 5h8m-8 4h5',
        'down'=>'m6 9 6 6 6-6',
        'people'=>'M15 7a3 3 0 1 1-6 0 3 3 0 1 1 6 0ZM6 20v-2c0-7 12-7 12 0v2ZM6 6a3 3 0 1 0 0 6M4 14q-3 0-3 5h2M18 6a3 3 0 1 1 0 6m2 2q3 0 3 5h-2',
        'pin'=>'M12 22C10 19 4 13 4 9a8 8 0 0 1 16 0c0 4-6 10-8 13Zm0-10a3 3 0 1 0 0-6 3 3 0 1 0 0 6Z',
        'mosque'=>'M2 15h20M4 15v7h3v-2a2.5 2.5 0 0 1 5 0v2-2a2.5 2.5 0 0 1 5 0v2h3v-7M3 15c0-5 4-6 9-10 5 4 9 5 9 10M12 5V4m1.6-1A2 2 0 1 1 12 1',
        'group'=>'M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM6 20v-2c0-7 12-7 12 0v2M6 7a2.5 2.5 0 1 0 0 5M1 18v-1q0-4 5-3M18 7a2.5 2.5 0 1 1 0 5M23 18v-1q0-4-5-3',
        'checklist'=>'M4 2h11l5 5v15H4ZM15 2v5h5M7 9l1 1 2-2m2 1h4m-9 4 1 1 2-2m2 1h4m-9 4 1 1 2-2m2 1h4',
        'plane'=>'m3 5 9 3 6-6c3-2 5 0 3 3l-6 6 3 9-2 2-5-8-5 4v3l-1 1-2-4-3-2 1-1h3l5-5-8-4Z',
        'car'=>'m3 10 2-4h14l2 4v8H3v-8Zm0 1h18M6 18v2m12-2v2M6 14h2m8 0h2',
        'date'=>'M4 5h16a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1ZM7 2v5m10-5v5M3 10h18M7 14h1m4 0h1m4 0h.1M7 17.5h1m4 0h1',
        'wallet'=>'M4 6h15V3H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h15v-5M4 6h14q2 0 2 2v3m-4 0h6v4h-6a2 2 0 0 1 0-4Zm1 2h.1',
        'shield'=>'M12 2q4 3 9 3v7q-1 7-9 10-8-3-9-10V5q5 0 9-3Zm-4 10 3 3 5-6',
        'support'=>'M3 13v-2a9 9 0 0 1 18 0v5q0 5-8 5M3 11h3v6H3q-2 0-2-3t2-3Zm18 0h-3v6h3q2 0 2-3t-2-3ZM10 21h3',
        'hotel'=>'M1 21h22M8 21V4l8-2v19m0-14h5v14M3 21V9h5m3-13m0 11h2m-2 4h2m-2 4h2m-1 4v2m6-10h.1m0 4h.1M5 13h.1m0 4h.1',
        'passport'=>'M5 2h10l4 4v16H5ZM15 2v5h4M9 11h6m-6 4h6m-6 3h3',
        'bed'=>'M2 5v16m20-7v7M2 17h20M2 13h20q0-5-4-5h-6v5M6 12a2 2 0 1 0 0-4 2 2 0 1 0 0 4Z',
        'house'=>'m2 11 10-9 10 9M5 9v12h5v-7h4v7h5V9',
        'menu'=>'M2 6h20M2 12h20M2 18h20',
        'close'=>'M5 5l14 14M5 19 19 5',
        'quote'=>'M10 4Q3 6 3 14v5h7v-7H6q0-3 4-5ZM21 4q-7 2-7 10v5h7v-7h-4q0-3 4-5Z',
    ];
    $filled = in_array($id,['people', 'pin'],true);
    echo '<svg class="icon icon-'.$id.'" aria-hidden="true" viewBox="0 0 24 24" stroke="currentColor" fill="'.($filled?'currentColor':'none').'" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round"><path fill-rule="evenodd" d="'.$paths[$id].'"/></svg>';
}
function brand(): void { ?>
    <a class="brand" href="<?=h(linkpage('Home'))?>" aria-label="Axxis Travels home">
        <img src="/assets/brand/axxis-travels-burgundy.svg" width="127" height="84" alt="">
    </a>
<?php }
function buttonLink(string $href, string $text, string $class=''): void { ?>
    <a class="btn <?=h($class)?>" href="<?=h($href)?>"><?=h($text)?><?php icon('arrow')?></a>
<?php }
// Accordion and text reveal adapted from Ruixen UI, https://21st.dev/r/ruixen.ui/text-reveal-faqs
function faqItems(array $questions): void {
    foreach ($questions as $entry): ?>
        <details name="travel-faq">
            <summary><?=h($entry['question'])?><?php icon('down') ?></summary>
            <div class="faq-answer">
                <p><?=h($entry['answer'])?></p>
                <?php if (isset($entry['link'])):
                    $label = $entry['link'];
                    $href = match ($label) {
                        'Check an ATOL holder' => 'https://www.atol.org/check-for-atol/',
                        'View Companies House record' => COMPANY_REGISTER_URL,
                        'Contact Us' => linkpage('Contact Us').'#contact-message',
                        'Get a Quote' => quoteUrl(),
                        default => linkpage($label),
                    }; ?>
                    <a href="<?=h($href)?>"><?=h($label)?> <?php icon('arrow') ?></a>
                <?php endif ?>
            </div>
        </details>
    <?php endforeach;
}
function raisedActionLabel(string $text): void { ?>
    <!-- From Uiverse.io by 0xnihilism -->
    <span class="raised-action__top"><?=h($text)?><?php icon('arrow')?></span>
<?php }
function quoteLink(string $text, array $params = [], string $class = ''): void { ?>
    <a class="btn raised-action <?=h($class)?>" href="<?=h(quoteUrl($params))?>"><?php raisedActionLabel($text) ?></a>
<?php }
function loadingDots(): void { ?>
    <!-- From Uiverse.io by javierBarroso -->
    <span class="dot-spinner" aria-hidden="true">
        <?php for ($dot = 0; $dot < 8; $dot++): ?><span class="dot-spinner__dot"></span><?php endfor ?>
    </span>
<?php }
function enquirySubmitButton(): void { ?>
    <!--
    From Uiverse.io by adamgiebl - https://uiverse.io/adamgiebl/smart-moth-68
    MIT License, Copyright (c) adamgiebl (Adam Giebl)
    -->
    <button class="enquiry-send" type="submit" disabled>
        <span class="enquiry-send__flight" aria-hidden="true">
            <span class="enquiry-send__bob">
                <svg class="enquiry-send__plane" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
                    <path fill="currentColor" d="M1.946 9.315c-.522-.174-.527-.455.01-.634l19.087-6.362c.529-.176.832.12.684.638l-5.454 19.086c-.15.529-.455.547-.679.045L12 14l6-8-8 6-8.054-2.685z"/>
                </svg>
            </span>
        </span>
        <span class="enquiry-send__label"><?=deliveryLabel()?></span>
    </button>
<?php }
function pageLink(string $name, string $label='', string $fragment=''): void {
    global $page;
    $href = linkpage($name).($fragment === '' ? '' : '#'.rawurlencode($fragment));
    echo '<a href="'.h($href).'"'.($page===$name?' aria-current="page"':'').'>'.h($label ?: $name).'</a>';
}
function serviceImage(string $photo, string $slot, string $alt = ''): void {
    [$widths, $sizes] = match ($slot) {
        'hero' => [[720, 1080, 1620, 2160], '(max-width: 760px) 135vw, min(70vw, 1330px)'],
        'featured' => [[420, 720, 960, 1260], '(max-width: 939px) 91vw, clamp(650px, 39vw, 860px)'],
        'card' => [[420, 720, 960], '(max-width: 599px) 91vw, (max-width: 939px) 46vw, min(30vw, 500px)'],
        'flight-hero' => [[480,768,1120,1440], '(max-width:740px) 91vw, min(60vw,850px)'],
        'flight-detail' => [[480,768,1120], '(max-width:740px) 91vw, min(47vw,680px)'],
        'about-hero' => [[480, 768, 1120, 1440], '(max-width: 720px) 90vw, min(46vw, 700px)'],
        'about-detail' => [[480, 768, 1120], '(max-width: 720px) 90vw, (max-width: 960px) 58vw, min(32vw, 490px)'],
    };
    $srcset = [];
    foreach ($widths as $width) {
        $srcset[] = assetUrl("images/services/$photo-$width.webp")." {$width}w";
    }
    $fallback = "images/services/$photo-{$widths[1]}.webp";
    [$w, $h] = getimagesize(dirname(__DIR__).'/assets/'.$fallback);
    $lazy = in_array($slot, ['card', 'about-detail', 'flight-detail'], true);
    ?>
    <img src="<?=assetUrl($fallback)?>" srcset="<?=h(implode(', ', $srcset))?>" sizes="<?=h($sizes)?>"
         width="<?=$w?>" height="<?=$h?>" alt="<?=h($alt)?>" decoding="async"
         <?=$lazy ? 'loading="lazy" fetchpriority="low"' : 'fetchpriority="high"'?>>
<?php }
function packagePhoto(array $package): string {
    if (isset($package['photo'])) return $package['photo'];
    return match ($package['category']) {
        'Family' => 'courtyard',
        'Luxury' => 'hotels',
        default => 'tower',
    };
}
function packageImage(array $package, bool $detail = false): void {
    global $catalogSection;
    $photo = packagePhoto($package);
    $catalogCover = str_starts_with($photo,'cover-');
    $path = coverPath($photo);
    $width = $catalogCover ? 500 : 780;
    $image = substr($path, strlen('/assets/'));
    $full = assetUrl($image.'.webp');
    $compact = is_file(dirname(__DIR__).$path.'-420.webp') ? assetUrl($image.'-420.webp') : null;
    $sizes = match (true) {
        $detail => '(max-width:759px) 89vw, 41vw',
        $catalogSection !== null => '(max-width:759px) 89vw, (max-width:999px) 44vw, (max-width:1800px) 34vw, 610px',
        default => '(max-width:560px) 88vw, (max-width:999px) 44vw, 32vw',
    };
    ?>
    <img width="<?=$width?>" height="<?=intdiv($width,2)?>" alt="<?=$detail ? h('Illustration for '.$package['title']) : ''?>" src="<?=h($full)?>"
        <?php if (!$detail): ?>loading="lazy" decoding="async" draggable="false"<?php endif ?>
        <?php if ($compact): ?>srcset="<?=h($compact)?> 420w, <?=h($full)?> <?=$width?>w" sizes="<?=h($sizes)?>"<?php endif ?>>
<?php }
function hotelStars(int $stars): void {
    if ($stars < 3 || $stars > 5) return;
    ?>
    <span class="hotel-stars"><span class="stars-symbol" aria-hidden="true"><?=str_repeat('★',$stars)?></span> <span><?=$stars?>-star hotel</span></span>
<?php }
function whatsappGlyph(bool $interactive = true): void {
    ?>
    <span class="whatsapp-glyph" aria-hidden="true">
        <img class="whatsapp-glyph-default" src="/assets/brand/Digital_Glyph_Green_RGB_2026.svg" width="22" height="22" alt="" draggable="false">
        <?php if ($interactive): ?>
            <img class="whatsapp-glyph-white" src="/assets/brand/Digital_Glyph_White_RGB_2026.svg" width="22" height="22" alt="" draggable="false">
        <?php endif ?>
    </span>
<?php }
function packageWhatsapp(bool $iconOnly = false, array $item = []): void {
    global $whatsappUrl;
    $chat = $whatsappUrl;
    if ($chat && $item) {
        $lines = ['*Umrah package enquiry*', '', 'Hello Axxis Travels,', 'Please confirm availability and send me a quote for this package.', '', '*Package:* '.$item['title']];
        if (isset($item['id'])) {
            $lines[] = '*Reference:* '.$item['id'];
            $lines[] = '*Stay:* '.$item['nights'].' nights, '.$item['hotel_stars'].'-star hotel';
            if (!empty($item['airport'])) $lines[] = '*Departure:* '.$item['airport'];
            if (empty($item['sample'])) $lines[] = '*Listed price:* From '.packagePrice($item);
        }
        $chat .= '?text='.rawurlencode(implode("\n", $lines));
    }
    $class = 'package-whatsapp'.($iconOnly ? ' package-whatsapp-icon' : '');
    if ($whatsappUrl): ?>
        <a class="<?=$class?> whatsapp-action" href="<?=h($chat)?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" draggable="false"<?=$iconOnly?' title="Chat on WhatsApp"':''?>>
            <?php whatsappGlyph() ?><?php if (!$iconOnly): ?><span>WhatsApp</span><?php endif ?>
        </a>
    <?php else: ?>
        <span class="<?=$class?> is-unavailable" role="img" aria-label="WhatsApp unavailable" title="WhatsApp unavailable">
            <?php whatsappGlyph(false) ?><?php if (!$iconOnly): ?><span>WhatsApp unavailable</span><?php endif ?>
        </span>
    <?php endif;
}
function packageLike(?array $package = null): void { ?>
    <button class="package-like" type="button" data-package-like="<?=h($package['id'] ?? '')?>"
            aria-label="Like <?=h($package['title'] ?? '')?>" aria-pressed="false" hidden>
        <span class="package-like__hearts" aria-hidden="true">
            <svg class="package-like__outline" viewBox="0 0 24 24" width="20" height="20" xmlns="http://www.w3.org/2000/svg">
                <path d="M17.5,1.917a6.4,6.4,0,0,0-5.5,3.3,6.4,6.4,0,0,0-5.5-3.3A6.8,6.8,0,0,0,0,8.967c0,4.547,4.786,9.513,8.8,12.88a4.974,4.974,0,0,0,6.4,0C19.214,18.48,24,13.514,24,8.967A6.8,6.8,0,0,0,17.5,1.917Zm-3.585,18.4a2.973,2.973,0,0,1-3.83,0C4.947,16.006,2,11.87,2,8.967a4.8,4.8,0,0,1,4.5-5.05A4.8,4.8,0,0,1,11,8.967a1,1,0,0,0,2,0,4.8,4.8,0,0,1,4.5-5.05A4.8,4.8,0,0,1,22,8.967C22,11.87,19.053,16.006,13.915,20.313Z"/>
            </svg>
            <svg class="package-like__filled" viewBox="0 0 24 24" width="20" height="20" xmlns="http://www.w3.org/2000/svg">
                <path d="M17.5,1.917a6.4,6.4,0,0,0-5.5,3.3,6.4,6.4,0,0,0-5.5-3.3A6.8,6.8,0,0,0,0,8.967c0,4.547,4.786,9.513,8.8,12.88a4.974,4.974,0,0,0,6.4,0C19.214,18.48,24,13.514,24,8.967A6.8,6.8,0,0,0,17.5,1.917Z"/>
            </svg>
            <svg class="package-like__burst" viewBox="0 0 100 100" width="64" height="64" xmlns="http://www.w3.org/2000/svg">
                <path d="M10 10l10 10M10 50h10M20 80l10-10M90 10l-10 10M90 50H80M80 80L70 70"/>
            </svg>
        </span>
        <span>Like</span>
    </button>
<?php }
function packagePrice(array $package): string {
    $basis = PACKAGE_PRICE_BASIS[$package['price_basis'] ?? ''] ?? '';
    return price($package['price']).($basis === '' ? '' : ' '.$basis);
}

function packageStays(array $package): array {
    $stays = [];
    foreach (PACKAGE_CITIES as $city => $label) {
        $nights = $package[$city];
        if ($nights > 0) $stays[] = $nights.($nights === 1 ? ' night in ' : ' nights in ').$label;
    }
    if (isset($package['stopover'])) {
        $stopover = $package['stopover'];
        $stays[] = $stopover['nights'].($stopover['nights'] === 1 ? ' night in ' : ' nights in ').$stopover['destination'];
    }
    return $stays;
}

function packageFacts(array $package): array {
    $hotels = $package['hotels'] ?? [];
    $stays = packageStays($package);
    $rows = [implode(' · ', array_slice($stays, 0, 2))];
    if (isset($stays[2])) $rows[] = $stays[2];
    if (!empty($package['departures'])) {
        $rows[] = 'Departures · '.implode(', ', array_map(
            fn($day) => (new DateTimeImmutable($day))->format('j M Y'), $package['departures']
        ));
    }
    if ($hotels === []) {
        $rows[] = $package['hotel_stars'].'-star hotel category';
    }
    foreach (PACKAGE_CITIES as $city => $label) {
        if (!isset($hotels[$city])) continue;
        $hotel = $hotels[$city];
        $rows[] = $label.' · '.$hotel['stars'].'-star hotel'
            .(isset($hotel['name']) ? ' · '.$hotel['name'] : '');
    }
    foreach ($package['inclusions'] ?? [] as $inclusion) {
        if ($inclusion === 'arabian_meals') continue;
        $rows[] = PACKAGE_INCLUSIONS[$inclusion];
    }
    return $rows;
}

function packageDisclosure(array $package, bool $withActions = false): void {
    $rows = packageFacts($package);
    $sample = $package['sample'];
    ?>
    <details class="package-disclosure" name="package-information">
        <summary aria-label="Package details for <?=h($package['title'])?>">
            Package details <?php icon('down') ?>
        </summary>
        <div class="package-disclosure__body">
            <ul class="package-facts">
                <?php foreach ($rows as $row): ?><li><?=h($row)?></li><?php endforeach ?>
            </ul>
            <?php if ($sample): ?>
                <p class="package-disclosure__note">Sample itinerary. Ask us for confirmed prices and inclusions.</p>
            <?php else: ?>
                <p class="package-disclosure__note"><?=nl2br(h($package['details']))?></p>
            <?php endif ?>
            <?php if ($withActions): ?>
                <p class="package-disclosure__price">
                    <span><?=$sample ? 'Example price' : 'From'?></span>
                    <strong><?=h(packagePrice($package))?></strong>
                </p>
                <?php packageContactActions($package) ?>
            <?php endif ?>
        </div>
    </details>
<?php }

function packageContactActions(array $package): void {
    global $contactMethods, $whatsappUrl;
    $phone = $contactMethods['phone'][2] ?? '';
    ?>
    <div class="package-contact">
        <?php if ($phone): ?><a class="btn package-call" href="<?=h($phone)?>"><?php icon('phone') ?> Call</a><?php endif ?>
        <?php if ($whatsappUrl) packageWhatsapp(false, $package); ?>
        <?php quoteLink('Get a quote', ['package'=>$package['id']], 'package-quote') ?>
    </div>
<?php }

function card(array $p): void {
    global $catalogSection;
    $listed = isset($p['id']);
    $sample = !empty($p['sample']);
    // The interactive catalogue adds return filters when it displays a card.
    $url = $listed
        ? linkpage('Package', ['id' => $p['id']])
        : quoteUrl(['category' => $p['category']]);
    ?>
    <article class="package-tile" <?php if ($listed && $catalogSection !== null): ?>
        data-airport="<?=h($p['airport'] ?? '')?>" data-category="<?=h($p['category'])?>" data-price="<?=h($p['price'])?>"
        data-stars="<?=$p['hotel_stars']?>" data-nights="<?=$p['nights']?>" data-party="<?=h($p['party_size'] ?? '')?>"
        data-month="<?=h($p['month'] ?? '')?>" data-stopover="<?=h($p['stopover']['destination'] ?? '')?>"
        <?php endif ?>data-package-id="<?=h($p['id'] ?? $p['category'])?>">
        <div class="package-card-shell">
            <a class="package-card" href="<?=h($url)?>" draggable="false">
                <span class="card-photo">
                    <?php packageImage($p) ?>
                    <?php if ($sample): ?><span class="sample-badge">Sample</span><?php endif ?>
                </span>
                <span class="card-copy">
                    <?php hotelStars((int)($p['hotel_stars']??0)) ?>
                    <strong><?=h($p['title'])?></strong>
                    <span class="package-summary"><?=$listed ? h(($p['airport'] ?? 'UK departure').' · '.$p['nights'].' nights') : 'Tailor-made itinerary'?></span>
                    <?php if (isset($p['party_size'])): ?><span class="package-party"><?php icon('people') ?> <?=h(partyLabel((int)$p['party_size']))?></span><?php endif ?>
                    <span class="card-bottom">
                        <?php if ($listed): ?>
                            <span><?=$sample ? 'Example' : 'From'?> <b><?=h(packagePrice($p))?></b></span>
                        <?php else: ?>
                            <span>Request a quote</span>
                        <?php endif ?>
                        <span class="round"><?php icon('arrow') ?></span>
                    </span>
                </span>
            </a>
            <div class="package-card-actions package-action-pair">
                <?php if ($listed && $catalogSection === null) packageLike($p) ?>
                <?php packageWhatsapp(true, $p) ?>
            </div>
        </div>
        <?php if ($listed) packageDisclosure($p, true); ?>
    </article>
<?php }
function packageNavigation(bool $includeAll = true): void {
    global $catalogSections;
    $sections = array_keys($catalogSections);
    if (!$includeAll) array_shift($sections);
    ?>
    <nav class="catalog-nav" aria-label="Package sections">
        <?php foreach ($sections as $section) pageLink($section) ?>
    </nav>
<?php }
