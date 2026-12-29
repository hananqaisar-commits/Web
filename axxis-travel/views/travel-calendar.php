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
