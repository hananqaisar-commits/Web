<p class="eyebrow">Plan your pilgrimage</p>
<h1><?=h($page)?></h1>
<p><?=h($catalogSection['description'])?></p>
<?php packageNavigation() ?>
<a class="catalog-quote-shortcut" href="#airport-quote">Get a free quote <?php icon('arrow') ?></a>

<?php if ($page === 'Umrah By Airport'): ?>
    <nav class="catalog-airports" aria-label="UK departure airports">
        <?php foreach ($airports as $departure): ?>
            <a href="<?=h(linkpage($page, ['airport' => $departure]))?>#package-results"><?php icon('plane') ?><?=h($departure)?></a>
        <?php endforeach ?>
    </nav>
<?php endif ?>

<?php
$clearFiltersUrl = linkpage($page).'#package-results';
$sectionFilters = isset($catalogSection['category']) ? ['category' => $catalogSection['category']] : [];
$chipGroups = [
    'stars'=>['Hotel class', [3=>'3-star',4=>'4-star',5=>'5-star']],
    'nights'=>['Stay length', [7=>'7 nights',10=>'10 nights',14=>'14 nights']],
    'party'=>['Travellers', array_combine(range(2,7),array_map('partyLabel',range(2,7)))],
];
?>
<div class="catalog-layout">
<div class="catalog-search-slot" role="search" aria-label="Find Umrah packages">
    <h2 class="catalog-sidebar-title">Refine your search</h2>
    <form method="get" class="package-search-form" action="#package-results">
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
                        placeholder="e.g. 3-star London">
                    <button aria-label="Search packages">Search <?php icon('arrow') ?></button>
                </div>
            </div>
            <details class="catalog-filter-panel" open>
                <summary>Filters <?php icon('down') ?></summary>
                <div class="panel catalog-filters">
                    <div class="catalog-chip-groups">
                        <?php foreach ($chipGroups as $key => [$label,$values]): ?>
                            <fieldset>
                                <legend><?=h($label)?></legend>
                                <div class="catalog-chips">
                                    <?php foreach ([''=>'Any']+$values as $value=>$text): ?>
                                        <label>
                                            <input type="radio" name="<?=h($key)?>" value="<?=h($value)?>" <?=$value === ''?'checked':''?>>
                                            <span><?=h($text)?></span>
                                        </label>
                                    <?php endforeach ?>
                                </div>
                            </fieldset>
                        <?php endforeach ?>
                    </div>
                    <div class="catalog-filter-fields">
                        <?php if (!isset($catalogSection['category'])): ?>
                            <label>Category<select name="category"><option value="">All categories</option><?php options($categories)?></select></label>
                        <?php endif ?>
                        <label>Departure airport<select name="airport"><option value="">All airports</option><?php options($airports)?></select></label>
                        <label>Travel month<select name="month"><option value="">Any month</option><?php options(TRAVEL_MONTHS) ?></select></label>
                        <?php if (!isset($catalogSection['group']) || $catalogSection['group'] === 'holiday'): ?>
                            <label>Holiday stopover<select name="stopover"><option value="">Any destination</option><?php options(HOLIDAY_STOPOVERS) ?></select></label>
                        <?php endif ?>
                        <label>Minimum price (£)<input type="number" name="min_price" min="0" max="99999999.99" step="0.01" inputmode="decimal"></label>
                        <label>Maximum price (£)<input type="number" name="budget" min="0" max="99999999.99" step="0.01" inputmode="decimal"></label>
                        <label>Sort by<select name="sort">
                            <option value="">Recommended</option>
                            <option value="price-asc">Price: low to high</option>
                            <option value="price-desc">Price: high to low</option>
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
        </button>
        <?php if ($packages): ?>
            <p class="catalog-count"><span class="catalog-count-prefix">Showing </span>1–<?=count($packages)?> of <?=count($packages)?> packages</p>
        <?php endif ?>
    </div>
    <p class="catalog-results-status" role="status"></p>
    <div class="catalog-results-content">
        <?php require __DIR__.'/catalog-results.php' ?>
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
<?php require __DIR__.'/airport-quote.php' ?>
