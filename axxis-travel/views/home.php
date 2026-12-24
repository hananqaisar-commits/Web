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
                <label><?php icon('plane')?><span>From</span><select name="airport"><option value="">Select Departure</option><?php options($airports)?></select><?php icon('down')?></label>
                <label><?php icon('pin')?><span>To</span><select name="destination"><?php options($destinations)?></select><?php icon('down')?></label>
                <label class="travel-date"><?php icon('date')?><span>Travel Date</span><input type="date" name="date" min="<?=date('Y-m-d')?>" aria-label="Travel date"><span class="placeholder">Select Date</span><?php icon('down')?></label>
                <label><?php icon('people')?><span>Pilgrims</span><select name="adults">
                    <?php for ($n=1;$n<=20;$n++): ?><option value="<?=$n?>"><?=$n?> <?=$n===1?'Person':'People'?></option><?php endfor ?>
                </select><?php icon('down')?></label>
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
<svg width="0" height="0" aria-hidden="true" style="position:absolute"><defs><clipPath id="wave" clipPathUnits="objectBoundingBox"><path d="M0 .07 Q.14 -.025 .27 .04 T.60 .05 T1 .085 V1 H0Z"/></clipPath></defs></svg>
<section class="closing">
    <img src="assets/images/evening.webp" alt="" width="1536" height="511" loading="lazy">
    <div class="wrap">
        <h2>Ready to Begin Your<br>Umrah Journey?</h2>
        <p>Let us plan your journey with care and excellence.</p>
        <?php buttonLink(linkpage('Get a Quote'),'Plan My Umrah','light') ?>
    </div>
</section>
<dialog id="tour" aria-labelledby="tour-title" data-lenis-prevent>
    <button type="button" class="circle close" aria-label="Close journey"><?php icon('close')?></button>
    <?php foreach (['makkah'=>'Makkah · The Holy Kaaba','madinah'=>'Madinah · The Prophet’s Mosque','evening'=>'The Grand Mosque at dusk'] as $photo=>$caption): ?>
        <figure <?=$photo==='makkah'?'':'hidden'?>><img loading="lazy" src="assets/images/<?=$photo?>.webp" alt="<?=h($caption)?>"><figcaption><?=h($caption)?></figcaption></figure>
    <?php endforeach ?>
    <div class="row"><h2 id="tour-title">Your journey</h2><button class="circle previous" aria-label="Previous photograph"><?php icon('arrow')?></button><button class="circle next" aria-label="Next photograph"><?php icon('arrow')?></button></div>
</dialog>
