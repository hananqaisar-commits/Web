<?php foreach ([
    'departure-picker'=>['Choose a departure airport',[''=>'Any UK airport']+array_combine($airports,$airports)],
    'destination-picker'=>['Choose a destination airport',array_combine($destinations,$destinations)],
] as $id=>[$pickerTitle,$choiceItems]): ?>
<dialog class="booking-choice" id="<?=h($id)?>" aria-labelledby="<?=h($id)?>-title" data-lenis-prevent>
    <div class="booking-choice-header">
        <h2 id="<?=h($id)?>-title"><?=h($pickerTitle)?></h2>
        <button type="button" class="circle booking-choice-close" aria-label="Close <?=h($id === 'departure-picker' ? 'departure airport' : 'destination airport')?> picker" autofocus><?php icon('close')?></button>
    </div>
    <div class="booking-choice-body booking-choice-list" role="group" aria-label="<?=h($pickerTitle)?>">
        <?php foreach ($choiceItems as $value=>$label): ?>
            <button type="button" data-value="<?=h($value)?>" aria-pressed="false">
                <span><?=h($label)?></span><?php icon('check')?>
            </button>
        <?php endforeach ?>
    </div>
</dialog>
<?php endforeach ?>
<?php require __DIR__.'/travel-calendar.php' ?>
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
