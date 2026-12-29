<?php
$airlines = ['Emirates', 'Qatar Airways', 'Turkish Airlines', 'British Airways', 'Etihad Airways'];
$flightDate = static function (string $name, string $label, bool $required = true): void { ?>
    <div class="flight-date booking-picker">
        <label><?=h($label)?><?=$required?' *':''?><input type="date" name="<?=h($name)?>" <?=$required?'required':''?>></label>
        <button type="button" class="booking-picker-trigger" aria-haspopup="dialog" aria-controls="travel-calendar" hidden>
            <strong>Select date</strong><?php icon('date') ?>
        </button>
    </div>
<?php };
$benefits = [
    ['plane', 'Flight options', 'Compare fares and baggage allowances for your dates.'],
    ['pin', 'Worldwide destinations', 'Explore direct flights and connections from the UK.'],
    ['support', 'Personal support', 'Talk through your options with a travel consultant.'],
    ['date', 'Flexible plans', 'Ask about one-way, return and multi-city routes.'],
    ['shield', 'UK-based team', 'Get help with your booking before you travel.'],
];
?>
<div class="flight-page wrap">
    <section class="flight-hero">
        <div>
            <h1>Your Journey <br>Starts With <br>Axxis Travel</h1>
            <p>Book flights from the UK to destinations worldwide.</p>
            <div class="flight-actions">
                <a class="btn raised-action" href="#flight-quote"><?php raisedActionLabel('Request a flight quote') ?></a>
                <a class="btn flight-contact" href="/contact/#contact-message">Contact us</a>
            </div>
        </div>
        <?php serviceImage('terminal','flight-hero','An aircraft at the gate seen from the departure lounge at sunset') ?>
    </section>
    <datalist id="flight-airports">
        <?php options([...$airports, ...$destinations,'London Stansted','London Luton','Dubai','Doha','Istanbul','Abu Dhabi','Islamabad','Lahore','Karachi']) ?>
    </datalist>
    <form class="flight-quick" aria-label="Start a flight quote" hidden>
        <label>Departure airport<input name="airport" list="flight-airports" maxlength="100" placeholder="London Heathrow"></label>
        <label>Destination<input name="destination" list="flight-airports" maxlength="100" placeholder="Jeddah"></label>
        <?php $flightDate('date', 'Departure date', false) ?>
        <label>Adults<select name="adults"><?php options(range(1,20)) ?></select></label>
        <button>Get a quote <?php icon('arrow') ?></button>
    </form>
    <section class="flight-airlines">
        <h2>Airlines you can ask about</h2>
        <ul>
            <?php foreach ($airlines as $airline): ?>
                <li><img src="<?=assetUrl('airlines/'.slug($airline).'.svg')?>" alt="<?=h($airline)?>" loading="lazy" decoding="async"></li>
            <?php endforeach ?>
        </ul>
    </section>
    <section>
        <h2>Why book with Axxis Travel?</h2>
        <div class="flight-benefits">
            <?php foreach ($benefits as [$id,$heading,$copy]): ?>
                <div><?php icon($id) ?><h3><?=h($heading)?></h3><p><?=h($copy)?></p></div>
            <?php endforeach ?>
        </div>
    </section>
    <section class="flight-story">
        <?php serviceImage('wing','flight-detail','An aircraft wing above the clouds at sunset') ?>
        <div>
            <h2>Connecting the UK to the world</h2>
            <p>Flying to Jeddah for Umrah, visiting family or planning a holiday? Tell us which airport works best for you and when you’d like to travel.</p>
            <p>We’ll compare routes, layovers and baggage allowances so you can choose the flight that fits your plans.</p>
        </div>
    </section>
    <form class="panel stack flight-form" id="flight-quote" action="<?=enquiryAction()?>" method="post" aria-labelledby="flight-title" tabindex="-1">
        <?php enquiryFields('Flights') ?>
        <div class="flight-title">
            <h2 id="flight-title">Request a flight quote</h2>
            <p>Tell us about your trip for a personalised quote. Sending this request does not reserve a seat.</p>
        </div>
        <fieldset class="trip-type">
            <legend>Trip type</legend>
            <?php foreach (['Return','One-way','Multi-city'] as $type): ?>
                <label><input type="radio" name="trip" value="<?=$type?>" <?=$type==='Return'?'checked':''?>><span><?=$type?></span></label>
            <?php endforeach ?>
        </fieldset>
        <div class="flight-grid">
            <label>Departure airport *<input required name="airport" maxlength="100" list="flight-airports" placeholder="London Heathrow"></label>
            <label>Destination airport *<input required name="destination" maxlength="100" list="flight-airports" placeholder="Jeddah"></label>
            <label>Cabin class *<select name="cabin" required><?php options(['Economy','Premium Economy','Business','First Class']) ?></select></label>
            <?php $flightDate('date', 'Departure date') ?>
            <?php $flightDate('returnDate', 'Return date') ?>
            <label>Preferred airline<input list="flight-airlines" name="airline" maxlength="80" placeholder="Any airline"></label>
        </div>
        <datalist id="flight-airlines"><?php options($airlines) ?></datalist>
        <div class="flight-legs" hidden>
            <?php for ($leg = 2; $leg <= 5; $leg++): ?>
            <fieldset class="flight-grid" disabled hidden>
                <legend>Flight <?=$leg?></legend>
                <label>Departure airport *<input required name="airport<?=$leg?>" list="flight-airports" maxlength="100"></label>
                <label>Destination airport *<input required name="destination<?=$leg?>" list="flight-airports" maxlength="100"></label>
                <?php $flightDate('date'.$leg, 'Departure date') ?>
            </fieldset>
            <?php endfor ?>
            <button type="button" data-leg="1">+ Add flight</button>
            <button type="button" data-leg="-1">Remove last flight</button>
        </div>
        <div class="flight-grid">
            <label>Adults *<select name="adults"><?php options(range(1,20)) ?></select></label>
            <label>Children (2–11 years)<select name="children"><?php options(range(0,20)) ?></select></label>
            <label>Infants (under 2 years)<select name="infants"><?php options(range(0,20)) ?></select></label>
            <label>Full name *<input name="name" required maxlength="150" autocomplete="name"></label>
            <?php enquiryEmailField() ?>
            <label>Phone number *<input type="tel" name="phone" required minlength="6" maxlength="40" autocomplete="tel"></label>
        </div>
        <label>Additional requirements (optional)<textarea name="message" rows="3" maxlength="2000" placeholder="Baggage, flexible dates or seating preferences"></textarea></label>
        <div class="flight-end">
            <label class="consent"><input type="checkbox" required name="consent" value="1">
                <span>I agree to the <a href="<?=h($privacyUrl)?>">Privacy Policy</a>.</span>
            </label>
            <?php enquirySubmitButton() ?>
        </div>
        <?php enquiryFeedback() ?>
    </form>
</div>
<?php require __DIR__.'/travel-calendar.php' ?>
