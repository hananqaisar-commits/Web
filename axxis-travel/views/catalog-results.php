<?php if (in_array(true, array_column($packages, 'sample'), true)): ?>
    <p class="catalog-note">Sample itineraries and prices are examples. Cover images are illustrative.</p>
<?php endif ?>
<template id="catalog-like"><?php packageLike() ?></template>
<div class="results"><?php foreach ($packages as $item) card($item) ?></div>
<nav class="catalog-pagination" aria-label="Package result pages" hidden>
    <a class="previous"><?php icon('arrow') ?>Previous</a>
    <span></span>
    <a class="next">Next <?php icon('arrow') ?></a>
</nav>
<div class="panel" data-no-results <?=$packages?'hidden':''?>>
    <h2><?=$packages?'No matching packages':'Plan a tailor-made journey'?></h2>
    <?php if ($packages): ?><p><span data-reason></span> <a href="<?=h($clearFiltersUrl)?>" data-clear-filters>Clear filters</a></p><?php endif ?>
    <p>Request a personalised quote for your preferred dates, hotels and departure airport.</p>
    <?php quoteLink('Request a quote', $sectionFilters) ?>
</div>
