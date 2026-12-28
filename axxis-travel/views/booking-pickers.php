<?php foreach ([
    'departure-picker'=>['Choose a departure airport',[''=>'Any UK airport']+array_combine($airports,$airports)],
    'destination-picker'=>['Choose a destination airport',array_combine($destinations,$destinations)],
] as $id=>[$title,$choiceItems]): ?>
<dialog class="booking-choice" id="<?=h($id)?>" aria-labelledby="<?=h($id)?>-title" data-lenis-prevent>
    <div class="booking-choice-header">
        <h2 id="<?=h($id)?>-title"><?=h($title)?></h2>
        <button type="button" class="circle booking-choice-close" aria-label="Close <?=h($id === 'departure-picker' ? 'departure airport' : 'destination airport')?> picker" autofocus><?php icon('close')?></button>
    </div>
    <div class="booking-choice-body booking-choice-list" role="group" aria-label="<?=h($title)?>">
        <?php foreach ($choiceItems as $value=>$label): ?>
            <button type="button" data-value="<?=h($value)?>" aria-pressed="false">
                <span><?=h($label)?></span><?php icon('check')?>
            </button>
        <?php endforeach ?>
    </div>
</dialog>
<?php endforeach ?>
<dialog class="booking-choice" id="travel-calendar" aria-labelledby="travel-calendar-title" data-lenis-prevent>
    <div class="booking-choice-header">
        <h2 id="travel-calendar-title">Choose a travel date</h2>
        <button type="button" class="circle booking-choice-close" aria-label="Close calendar" autofocus><?php icon('close')?></button>
    </div>
    <div class="booking-choice-body">
        <div class="calendar-month">
            <button type="button" class="circle calendar-previous" aria-label="Previous month"><?php icon('arrow')?></button>
            <div class="calendar-period">
                <div>
                    <label for="calendar-month-select">Month</label>
                    <select id="calendar-month-select"></select>
                </div>
                <div>
                    <label for="calendar-year-select">Year</label>
                    <select id="calendar-year-select"></select>
                </div>
            </div>
            <button type="button" class="circle calendar-next" aria-label="Next month"><?php icon('arrow')?></button>
        </div>
        <p class="calendar-month-label" aria-live="polite" id="calendar-month-label"></p>
        <div class="calendar-grid" role="group" aria-labelledby="calendar-month-label">
            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day): ?>
                <span class="calendar-weekday" aria-hidden="true"><?=$day?></span>
            <?php endforeach ?>
            <div class="calendar-days"></div>
        </div>
        <button type="button" class="calendar-clear">Clear date</button>
    </div>
</dialog>
<dialog class="booking-choice" id="pilgrim-picker" aria-labelledby="pilgrim-picker-title" data-lenis-prevent>
    <div class="booking-choice-header">
        <h2 id="pilgrim-picker-title">How many pilgrims?</h2>
        <button type="button" class="circle booking-choice-close" aria-label="Close pilgrim picker" autofocus><?php icon('close')?></button>
    </div>
    <div class="booking-choice-body">
        <div class="pilgrim-options" role="group" aria-label="Number of pilgrims">
            <?php for ($n=1;$n<=20;$n++): ?>
                <button type="button" data-value="<?=$n?>" aria-label="<?=$n?> <?=$n===1?'person':'people'?>" aria-pressed="<?=$n===1?'true':'false'?>"><?=$n?></button>
            <?php endfor ?>
        </div>
    </div>
</dialog>
