<?php
function icon(string $id): void {
    static $paths = [
        'arrow'=>'M4 12h16m-6-6 6 6-6 6',
        'mail'=>'M3 5h18v14H3Zm0 1 9 7 9-7',
        'phone'=>'M4 3h4l2 5-2 2c1 3 3 5 6 6l2-2 5 2v4c-1 3-7 1-11-2S3 11 3 7q0-3 1-4Z',
        'chat'=>'M20 16q-2 4-8 4-2 0-4-1l-5 2 1-5Q1 11 5 6q4-5 10-3 8 2 5 13Z',
        'down'=>'m6 9 6 6 6-6',
        'person'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21v-2c0-8 16-8 16 0v2Z',
        'people'=>'M15 7a3 3 0 1 1-6 0 3 3 0 1 1 6 0ZM6 20v-2c0-7 12-7 12 0v2ZM6 6a3 3 0 1 0 0 6M4 14q-3 0-3 5h2M18 6a3 3 0 1 1 0 6m2 2q3 0 3 5h-2',
        'play'=>'M7 4v16l13-8Z',
        'pin'=>'M12 22C10 19 4 13 4 9a8 8 0 0 1 16 0c0 4-6 10-8 13Zm0-10a3 3 0 1 0 0-6 3 3 0 1 0 0 6Z',
        'plane'=>'m3 5 9 3 6-6c3-2 5 0 3 3l-6 6 3 9-2 2-5-8-5 4v3l-1 1-2-4-3-2 1-1h3l5-5-8-4Z',
        'date'=>'M4 5h16a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1ZM7 2v5m10-5v5M3 10h18M7 14h1m4 0h1m4 0h.1M7 17.5h1m4 0h1',
        'shield'=>'M12 2q4 3 9 3v7q-1 7-9 10-8-3-9-10V5q5 0 9-3Zm-4 10 3 3 5-6',
        'support'=>'M3 13v-2a9 9 0 0 1 18 0v5q0 5-8 5M3 11h3v6H3q-2 0-2-3t2-3Zm18 0h-3v6h3q2 0 2-3t-2-3ZM10 21h3',
        'hotel'=>'M1 21h22M8 21V4l8-2v19m0-14h5v14M3 21V9h5m3-13m0 11h2m-2 4h2m-2 4h2m-1 4v2m6-10h.1m0 4h.1M5 13h.1m0 4h.1',
        'passport'=>'M5 2h10l4 4v16H5ZM15 2v5h4M9 11h6m-6 4h6m-6 3h3',
        'bed'=>'M2 5v16m20-7v7M2 17h20M2 13h20q0-5-4-5h-6v5M6 12a2 2 0 1 0 0-4 2 2 0 1 0 0 4Z',
        'house'=>'m2 11 10-9 10 9M5 9v12h5v-7h4v7h5V9',
        'pause'=>'M8 5v14m8-14v14',
        'menu'=>'M2 6h20M2 12h20M2 18h20',
        'close'=>'M5 5l14 14M5 19 19 5',
        'quote'=>'M10 4Q3 6 3 14v5h7v-7H6q0-3 4-5ZM21 4q-7 2-7 10v5h7v-7h-4q0-3 4-5Z',
    ];
    $filled = in_array($id,['person','people','pin','play'],true);
    echo '<svg class="icon icon-'.$id.'" aria-hidden="true" viewBox="0 0 24 24" stroke="currentColor" fill="'.($filled?'currentColor':'none').'" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round"><path fill-rule="evenodd" d="'.$paths[$id].'"/></svg>';
}
function brand(): void { ?>
    <a class="brand" href="?page=Home" aria-label="Axxis Travel home">
        <img src="assets/mark.svg" width="64" height="60" alt="">
        <span>Axxis Travel<small>Travel • Worship • Return</small></span>
    </a>
<?php }
function buttonLink(string $href, string $text, string $class=''): void { ?>
    <a class="btn <?=h($class)?>" href="<?=h($href)?>"><?=h($text)?><?php icon('arrow')?></a>
<?php }
function pageLink(string $name, string $label=''): void {
    global $page;
    echo '<a href="'.h(linkpage($name)).'"'.($page===$name?' aria-current="page"':'').'>'.h($label ?: $name).'</a>';
}
function packagePhoto(string $category): string {
    return match ($category) {
        'Family','Group','4-Star','Ramadan' => 'courtyard',
        'Luxury','5-Star','Tailor-Made','Umrah and Holiday' => 'hotels',
        default => 'tower',
    };
}
function card(array $p): void {
    global $filters,$catalogSection,$page,$currentPage;
    $listed = isset($p['id']);
    $sample = !empty($p['sample']);
    $return = $catalogSection === null ? [] : ['from'=>$page, 'pg'=>$currentPage];
    $url = $listed ? linkpage('Package',['id'=>$p['id']]+$return+$filters) : linkpage('Get a Quote',['category'=>$p['category']]+$filters);
    ?>
    <a class="package-card" href="<?=h($url)?>" draggable="false">
        <span class="card-photo">
            <img width="780" height="390" loading="lazy" draggable="false" alt="" src="assets/images/<?=packagePhoto($p['category'])?>.webp">
            <?php if ($sample): ?><span class="sample-badge">Sample</span><?php endif ?>
        </span>
        <span class="card-copy">
            <strong><?=h($p['title'])?></strong>
            <span><?=$listed ? h($p['airport'].' · '.$p['nights'].' nights') : 'Tailor-made itinerary'?></span>
            <span class="card-bottom"><span><?=$listed ? ($sample ? 'Example ' : 'From ').'<b>'.price($p['price']).'</b>' : 'Request a quote'?></span><span class="round"><?php icon('arrow')?></span></span>
        </span>
    </a>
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
function notice(): void {
    global $notice,$error;
    if ($notice || $error) echo '<p class="notice" role="'.($error?'alert':'status').'">'.h($error ?: $notice).'</p>';
}
