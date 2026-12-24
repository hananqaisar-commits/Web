<p class="eyebrow">Plan your pilgrimage</p>
<h1><?=h($page)?></h1>
<p><?=h($catalogSection[0])?></p>
<?php packageNavigation() ?>

<?php if ($page === 'Umrah By Airport'): ?>
    <nav class="catalog-airports" aria-label="UK departure airports">
        <?php foreach ($airports as $departure): ?>
            <a href="<?=h(linkpage($page,['airport'=>$departure]+$filters))?>#package-results"
               <?=($filters['airport']??null)===$departure?'aria-current="true"':''?>><?php icon('plane') ?><?=h($departure)?></a>
        <?php endforeach ?>
    </nav>
<?php endif ?>

<details class="catalog-filter-panel" open>
    <summary>Filters <?php icon('down') ?></summary>
    <form method="get" class="panel filters catalog-filters" action="#package-results">
        <input type="hidden" name="page" value="<?=h($page)?>">
        <?php if ($catalogSection[1] === null): ?>
            <label>Category<select name="category"><option value="">All categories</option><?php options($categories,$filters['category']??'')?></select></label>
        <?php endif ?>
        <label>Departure airport<select name="airport"><option value="">All airports</option><?php options($airports,$filters['airport']??'')?></select></label>
        <label>Maximum price (£)<input type="number" name="budget" min="0" step="0.01" inputmode="decimal" value="<?=h($filters['budget']??'')?>"></label>
        <?php foreach (['destination','date','adults'] as $key) if (isset($filters[$key])): ?>
            <input type="hidden" name="<?=$key?>" value="<?=h($filters[$key])?>">
        <?php endif ?>
        <div class="filter-actions">
            <button>Search packages</button>
            <a href="<?=linkpage($page)?>">Reset</a>
        </div>
    </form>
</details>
<?php if (array_intersect_key($filters,array_flip(['date','adults','destination']))): ?>
    <p>Your request · <?=h(implode(' · ',array_filter([$filters['destination']??'', $filters['date']??'',
        isset($filters['adults']) ? $filters['adults'].($filters['adults']==1?' pilgrim':' pilgrims') : ''])))?>.
        We’ll confirm dates, itinerary and availability when you request a quote.</p>
<?php endif ?>

<section id="package-results" aria-label="Package results">
    <?php if ($packages): ?>
        <?php $first = ($currentPage - 1) * $pageSize + 1; ?>
        <p class="catalog-count">Showing <?=$first?>–<?=($first + count($packages) - 1)?> of <?=$resultCount?> packages</p>
        <?php if ($sampleCount): ?>
            <p class="catalog-note">Cards marked Sample show example itineraries and prices. Ask us for a current quote.</p>
        <?php endif ?>
        <div class="results"><?php foreach ($packages as $packageResult) card($packageResult)?></div>
        <?php if ($pageCount > 1): ?>
            <nav class="catalog-pagination" aria-label="Package result pages">
                <?php if ($currentPage > 1): ?><a href="<?=h(linkpage($page,['pg'=>$currentPage-1]+$filters))?>#package-results">← Previous</a><?php endif ?>
                <span>Page <?=$currentPage?> of <?=$pageCount?></span>
                <?php if ($currentPage < $pageCount): ?><a href="<?=h(linkpage($page,['pg'=>$currentPage+1]+$filters))?>#package-results">Next →</a><?php endif ?>
            </nav>
        <?php endif ?>
    <?php else: ?>
        <div class="panel">
            <h2><?=$filters?'No matching packages':'Plan a tailor-made journey'?></h2>
            <p>Request a personalised quote for your preferred dates, hotels and departure airport.</p>
            <?php buttonLink(linkpage('Get a Quote',$sectionFilters),'Request a quote') ?>
        </div>
    <?php endif ?>
</section>
