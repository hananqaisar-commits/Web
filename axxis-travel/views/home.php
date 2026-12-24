<section class="hero" aria-labelledby="hero-heading">
    <picture class="scenery">
        <source media="(max-width: 759px)" srcset="assets/images/makkah-portrait.webp">
        <img alt="The Kaaba in Makkah at sunset" width="1774" height="887" fetchpriority="high"
             srcset="assets/images/makkah-sm.webp 1152w, assets/images/makkah.webp 1774w"
             sizes="100vw" src="assets/images/makkah.webp">
    </picture>
    <div class="hero-copy">
        <p class="eyebrow">A blessed journey</p>
        <h1 id="hero-heading"><span>Your Umrah</span><em>Our Priority</em></h1>
        <p class="intro">Travel with faith, comfort and complete peace of mind. <br>Let us be part of your spiritual journey.</p>
        <div class="hero-actions">
            <?php buttonLink('#packages','Explore Packages') ?>
            <a class="watch" href="#journey"><span><?php icon('play')?></span>Watch Journey</a>
        </div>
    </div>
    <div class="booking-space">
        <div class="booking">
            <button type="button" class="booking-toggle" aria-controls="search" aria-expanded="false"><?php icon('date')?>Find Your Package<?php icon('down')?></button>
            <form method="get" id="search" aria-label="Find your package">
                <input type="hidden" name="page" value="Umrah Packages">
                <div class="booking-picker">
                    <label><?php icon('plane')?><span>From</span><select name="airport"><option value="">Any UK airport</option><?php options($airports)?></select><?php icon('down')?></label>
                    <button type="button" class="booking-picker-trigger" aria-haspopup="dialog" aria-controls="departure-picker" hidden>
                        <?php icon('plane')?><span><span>From</span><strong>Any UK airport</strong></span><?php icon('down')?>
                    </button>
                </div>
                <div class="booking-picker">
                    <label><?php icon('pin')?><span>To</span><select name="destination"><?php options($destinations)?></select><?php icon('down')?></label>
                    <button type="button" class="booking-picker-trigger" aria-haspopup="dialog" aria-controls="destination-picker" hidden>
                        <?php icon('pin')?><span><span>To</span><strong><?=h($destinations[0])?></strong></span><?php icon('down')?>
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
                <button>Find Your Package<?php icon('arrow')?></button>
            </form>
        </div>
    </div>
    <div class="trust">
        <?php foreach (['shield'=>['Personalised','Planning'],'support'=>['Customer','Support'],'plane'=>['UK Airport','Departures'],'hotel'=>['Hotel','Assistance']] as $symbol=>$text): ?>
            <div><?php icon($symbol)?><span><?=$text[0]?><br><?=$text[1]?></span></div>
        <?php endforeach ?>
    </div>
</section>
<?php require __DIR__.'/booking-pickers.php' ?>
<?php notice() ?>
<section id="packages" class="featured wrap" aria-labelledby="packages-title">
    <div class="section-copy">
        <p class="eyebrow">Our packages</p>
        <h2 id="packages-title">Choose Your <br>Perfect <em>Umrah</em> Package</h2>
        <p>Flexible options for every pilgrim.</p>
        <?php buttonLink(linkpage('Umrah Packages'),'View All Packages') ?>
    </div>
    <div class="carousel" role="region" aria-roledescription="carousel" aria-label="Umrah packages">
        <div class="window">
            <div class="track">
                <?php if ($packages) {
                    foreach ($packages as $p) card($p);
                } else {
                    // Preserve the starter's quote-only options. No invented offers, dates or prices.
                    foreach (['Economy','Family','Luxury'] as $category) card(['title'=>$category.' Umrah','category'=>$category]);
                } ?>
            </div>
        </div>
        <div class="carousel-controls" hidden>
            <button class="circle previous" aria-label="Previous package"><?php icon('arrow')?></button>
            <button class="circle playback" aria-label="Pause carousel"><?php icon('pause')?></button>
            <button class="circle next" aria-label="Next package"><?php icon('arrow')?></button>
        </div>
    </div>
    <?php packageNavigation(false) ?>
</section>
<section class="package-overview wrap" id="package-overview" aria-labelledby="package-overview-title">
    <div class="package-overview-intro">
        <p class="eyebrow">Umrah packages</p>
        <h2 id="package-overview-title">Umrah from the UK, tailored to your budget</h2>
        <div class="package-overview-rule" aria-hidden="true"></div>
        <p>Your package can include flights, hotels in Makkah and Madinah, visa assistance and transfers. We’ll confirm your inclusions in your quote.</p>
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
        <img src="assets/images/tower.webp" width="780" height="390" loading="lazy" decoding="async" alt="Illustration of the Makkah Clock Tower and surrounding buildings">
    </div>
</section>
<section class="destination" id="destinations">
    <div class="city"><img width="1536" height="511" loading="lazy" src="assets/images/madinah.webp" alt="The Green Dome and minarets of the Prophet’s Mosque in Madinah"></div>
    <div class="section-copy">
        <p class="eyebrow">Our destinations</p>
        <h2>Makkah &amp; Madinah</h2>
        <p class="subhead">Two Holy Cities, One Blessed Journey</p>
        <p>Experience the spiritual serenity of Makkah and the peaceful charm of Madinah.</p>
        <?php buttonLink(linkpage('Blogs & Umrah Guide'),'Learn More') ?>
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
<dialog id="tour" aria-labelledby="tour-title" data-lenis-prevent>
    <button type="button" class="circle close" aria-label="Close journey"><?php icon('close')?></button>
    <?php foreach (['makkah'=>'Makkah · The Holy Kaaba','madinah'=>'Madinah · The Prophet’s Mosque','evening'=>'The Grand Mosque at dusk'] as $photo=>$caption): ?>
        <figure <?=$photo==='makkah'?'':'hidden'?>><img loading="lazy" src="assets/images/<?=$photo?>.webp" alt="<?=h($caption)?>"><figcaption><?=h($caption)?></figcaption></figure>
    <?php endforeach ?>
    <div class="row"><h2 id="tour-title">Your journey</h2><button class="circle previous" aria-label="Previous photograph"><?php icon('arrow')?></button><button class="circle next" aria-label="Next photograph"><?php icon('arrow')?></button></div>
</dialog>
