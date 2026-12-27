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

<?php
$tripPreferences = array_intersect_key($filters, array_flip(['date','adults','destination']));
$searchFilters = array_intersect_key($filters, array_flip(['q','airport','category','min_price','budget','stars','nights','party']));
$filterCount = count($searchFilters) + (int)isset($filters['sort']);
$clearFiltersUrl = linkpage($page, $tripPreferences).'#package-results';
$chipGroups = [
    'stars'=>['Hotel class', [3=>'3-star',4=>'4-star',5=>'5-star']],
    'nights'=>['Stay length', [7=>'7 nights',10=>'10 nights',14=>'14 nights']],
    'party'=>['Travellers', array_combine(range(2,7),array_map('partyLabel',range(2,7)))],
];
?>
<?php if ($tripPreferences): ?>
    <p class="catalog-preferences">Your request · <?=h(implode(' · ',array_filter([$filters['destination']??'', $filters['date']??'',
        isset($filters['adults']) ? $filters['adults'].($filters['adults']==1?' pilgrim':' pilgrims') : ''])))?>.
        We’ll confirm dates, itinerary and availability when you request a quote.</p>
<?php endif ?>

<div class="catalog-layout">
<div class="catalog-search-slot" role="search" aria-label="Find Umrah packages">
    <h2 class="catalog-sidebar-title">Refine your search</h2>
    <form method="get" class="package-search-form" action="#package-results">
        <input type="hidden" name="page" value="<?=h($page)?>">
        <?php foreach ($tripPreferences as $key => $value): ?>
            <input type="hidden" name="<?=$key?>" value="<?=h($value)?>">
        <?php endforeach ?>
        <div class="catalog-search-fields">
            <div class="package-search-bar">
                <label for="package-name">Search by package name</label>
                <div class="package-search-row">
                    <!--
                    From Uiverse.io by Praashoo7 - https://uiverse.io/Praashoo7/tame-sloth-39
                    MIT License, Copyright (c) Praashoo7 (Prashant)
                    -->
                    <input id="package-name" class="package-search-input" name="q" type="search" maxlength="100"
                        autocomplete="off" enterkeyhint="search"
                        placeholder="e.g. Family Comfort" value="<?=h($filters['q']??'')?>">
                    <button aria-label="Search packages">Search <?php icon('arrow') ?></button>
                </div>
            </div>
            <details class="catalog-filter-panel" open>
                <summary>Filters<?=$filterCount?' · '.$filterCount.' applied':''?> <?php icon('down') ?></summary>
                <div class="panel catalog-filters">
                    <div class="catalog-chip-groups">
                        <?php foreach ($chipGroups as $key => [$label,$values]): ?>
                            <fieldset>
                                <legend><?=h($label)?></legend>
                                <div class="catalog-chips">
                                    <?php $selected = $filters[$key]??''; foreach ([''=>'Any']+$values as $value=>$text): ?>
                                        <label>
                                            <input type="radio" name="<?=h($key)?>" value="<?=h($value)?>" <?=$selected===$value?'checked':''?>>
                                            <span><?=h($text)?></span>
                                        </label>
                                    <?php endforeach ?>
                                </div>
                            </fieldset>
                        <?php endforeach ?>
                    </div>
                    <div class="catalog-filter-fields">
                        <?php if ($catalogSection[1] === null): ?>
                            <label>Category<select name="category"><option value="">All categories</option><?php options($categories,$filters['category']??'')?></select></label>
                        <?php endif ?>
                        <label>Departure airport<select name="airport"><option value="">All airports</option><?php options($airports,$filters['airport']??'')?></select></label>
                        <label>Minimum price (£)<input type="number" name="min_price" min="0" max="99999999.99" step="0.01" inputmode="decimal" value="<?=h($filters['min_price']??'')?>"></label>
                        <label>Maximum price (£)<input type="number" name="budget" min="0" max="99999999.99" step="0.01" inputmode="decimal" value="<?=h($filters['budget']??'')?>"></label>
                        <label>Sort by<select name="sort">
                            <option value="">Recommended</option>
                            <option value="price-asc" <?=($filters['sort']??'')==='price-asc'?'selected':''?>>Price: low to high</option>
                            <option value="price-desc" <?=($filters['sort']??'')==='price-desc'?'selected':''?>>Price: high to low</option>
                        </select></label>
                    </div>
                </div>
            </details>
        </div>
        <div class="filter-actions catalog-search-actions">
            <button class="raised-action" type="submit">
                <span class="raised-action__top"><span class="apply-label">Apply filters</span><span class="search-label">Search packages</span><?php icon('arrow') ?></span>
            </button>
            <a href="<?=h($clearFiltersUrl)?>" data-clear-filters>Clear all</a>
        </div>
    </form>
</div>

<section id="package-results" aria-label="Package results" tabindex="-1">
    <div class="catalog-results-toolbar">
        <button type="button" class="catalog-dialog-trigger" aria-haspopup="dialog" aria-controls="catalog-search-dialog" hidden>
            <?php icon('filter') ?><span>Search &amp; filters</span>
            <?php if ($filterCount): ?><span class="catalog-active-count"><?=$filterCount?> active</span><?php endif ?>
        </button>
        <?php if ($packages): ?>
            <?php $first = ($currentPage - 1) * $pageSize + 1; ?>
            <p class="catalog-count"><span class="catalog-count-prefix">Showing </span><?=$first?>–<?=($first + count($packages) - 1)?> of <?=$resultCount?> packages</p>
        <?php endif ?>
        <div class="catalog-loading" aria-hidden="true" hidden>
            <!-- From Uiverse.io by javierBarroso -->
            <span class="catalog-dot-spinner">
                <?php for ($dot = 0; $dot < 8; $dot++): ?><span></span><?php endfor ?>
            </span>
            <span>Updating packages</span>
        </div>
    </div>
    <p class="catalog-results-status" role="status"></p>
    <div class="catalog-results-content">
    <?php if ($packages): ?>
        <?php if ($sampleCount): ?>
            <p class="catalog-note">Sample itineraries and prices are examples. Cover images are illustrative.</p>
        <?php endif ?>
        <div class="results"><?php foreach ($packages as $packageResult) card($packageResult)?></div>
        <?php if ($pageCount > 1): ?>
            <nav class="catalog-pagination" aria-label="Package result pages">
                <?php if ($currentPage > 1): ?><a class="previous" href="<?=h(linkpage($page,['pg'=>$currentPage-1]+$filters))?>#package-results"><?php icon('arrow') ?>Previous</a><?php endif ?>
                <span>Page <?=$currentPage?> of <?=$pageCount?></span>
                <?php if ($currentPage < $pageCount): ?><a class="next" href="<?=h(linkpage($page,['pg'=>$currentPage+1]+$filters))?>#package-results">Next <?php icon('arrow') ?></a><?php endif ?>
            </nav>
        <?php endif ?>
    <?php else: ?>
        <div class="panel">
            <h2><?=$searchFilters?'No matching packages':'Plan a tailor-made journey'?></h2>
            <?php if ($searchFilters): ?>
                <p><?=isset($filters['min_price'],$filters['budget']) && (float)$filters['min_price'] > (float)$filters['budget']
                    ? 'Enter a minimum price below or equal to the maximum price.'
                    : 'Try a different name, price range or group size.'?>
                    <a href="<?=h($clearFiltersUrl)?>" data-clear-filters>Clear filters</a>
                </p>
            <?php endif ?>
            <p>Request a personalised quote for your preferred dates, hotels and departure airport.</p>
            <?php quoteLink('Request a quote', $sectionFilters) ?>
        </div>
    <?php endif ?>
    </div>
</section>
</div>
<dialog id="catalog-search-dialog" class="catalog-search-dialog" aria-labelledby="catalog-search-title">
    <div class="catalog-dialog-header">
        <h2 id="catalog-search-title">Search &amp; filters</h2>
        <button type="button" class="circle catalog-dialog-dismiss" aria-label="Close search and filters" autofocus><?php icon('close') ?></button>
    </div>
    <div class="catalog-dialog-content"></div>
</dialog>
