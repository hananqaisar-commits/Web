<?php
$pricedTrips = array_filter($inventory, fn($item) =>
    !$item['sample'] && ($item['price_basis'] ?? '') === 'per_person' && $item['group'] !== 'holiday'
);
$lowest = $pricedTrips ? min(array_column($pricedTrips, 'price')) : null;
?>
<article class="umrah-guide">
    <header>
        <p class="eyebrow">Umrah planning guide</p>
        <h1>How to choose an Umrah package from the UK</h1>
        <p class="intro">Start with the dates you can travel and the pace that suits your group. Then compare the time you’ll spend in each city, the hotel locations and the total cost.</p>
    </header>
    <h2>How much does Umrah cost from the UK?</h2>
    <p>
        <?php if ($lowest !== null): ?>
            Our listed <?php pageLink('Umrah Packages', 'Umrah packages') ?> without a holiday stopover start at <?=h(price($lowest))?> per person.
        <?php endif ?>
        Prices vary with your dates, departure airport and how many people share a room. Ask for a written total for everyone travelling, including any extra baggage, visa fees and transfers.</p>
    <h2>How many nights should I choose?</h2>
    <p>A seven-night trip might give you four nights in Makkah and three in Madinah. For a slower pace, compare ten or fourteen nights. Check when you arrive, when you can check in and how much of your last day you’ll spend travelling.</p>
    <p>If you’re looking at <?php pageLink('Umrah and Holiday', 'Umrah with a holiday') ?>, check how many nights are at the stopover before comparing it with a trip of the same length.</p>
    <h2>Which airport and hotel work best for my family?</h2>
    <p>Compare <?php pageLink('Umrah By Airport', 'departures from UK airports') ?> against the cost of reaching the airport. A cheaper fare can mean an overnight stay before an early flight.</p>
    <p>For <?php pageLink('Family Umrah Packages', 'family Umrah packages') ?>, ask about room layouts and the walking route from each hotel to the mosque. If someone needs a shuttle, check its pick-up point and timetable.</p>
    <h2>What should I ask my Umrah travel agent?</h2>
    <p>Ask for the flight times, named hotels, room types, airport pick-ups and transfer between cities in writing. Check which documents you need, the cancellation terms and what protection applies to your specific booking before paying.</p>
    <p>Explore <?php pageLink('Other Travel Services', 'other travel services') ?>, including
        <?php pageLink('Flights', 'flights') ?>, <?php pageLink('Transportation', 'transfers') ?> and
        <?php pageLink('Visa Assistance', 'visa assistance') ?>, or read our <?php pageLink('FAQs', 'booking FAQs') ?>.</p>
    <?php buttonLink(linkpage('Umrah Packages'), 'Compare Umrah packages') ?>
</article>
