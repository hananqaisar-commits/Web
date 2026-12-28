<article class="about-page">
    <header class="about-intro">
        <div class="about-copy">
            <p class="about-label">About Axxis Travels</p>
            <h1>Your Trusted Travel Partner for <em>Umrah and Beyond</em></h1>
            <p class="about-lead">AXXIS TRAVEL LTD is a UK-registered travel company dedicated to making travel planning straightforward, comfortable and reassuring.</p>
            <p>We specialise in Umrah travel arrangements, helping individuals, couples and families plan their spiritual journeys with care and attention to detail.</p>
            <p>Beyond Umrah, we also assist customers with international flights, hotel accommodation, holiday packages and visa assistance.</p>
            <p>Our approach is built around understanding your requirements, providing clear travel options and supporting you throughout your booking journey.</p>
            <aside class="about-registration" aria-label="UK company registration">
                <?php icon('checklist') ?>
                <div>
                    <p>Registered in England and Wales · Company number <strong>17582867</strong></p>
                    <a href="<?=h(COMPANY_REGISTER_URL)?>">View Companies House record <?php icon('arrow') ?></a>
                </div>
            </aside>
            <a class="about-plan" href="<?=h(quoteUrl())?>">
                <span>Plan your journey <?php icon('arrow') ?></span>
            </a>
        </div>
        <div class="about-hero-art">
            <?php serviceImage('about-madinah', 'about-hero', 'Illustration of the Prophet’s Mosque courtyard in Madinah at dusk') ?>
        </div>
    </header>
    <section class="about-values" aria-labelledby="about-values-title">
        <div class="about-values-copy">
            <h2 id="about-values-title">What matters to us</h2>
            <div class="about-principles">
                <?php foreach ([
                    ['shield', 'Travel protection & transparency', 'We explain which parts of your trip are covered and how to check the details before you pay.'],
                    ['support', 'Personal customer support', 'Speak to our team about your plans or get help with an existing booking.'],
                    ['date', 'Carefully planned journeys', 'We plan flight times, transfers and hotel stays around your dates and pace.'],
                    ['wallet', 'Clear pricing & quotations', 'Your quote sets out what’s included and which extras you can choose.'],
                    ['hotel', 'Carefully selected accommodation', 'Compare hotels by location, walking distance and the room arrangements you need.'],
                    ['group', 'Family & group travel assistance', 'We help coordinate rooms and transport for families and groups travelling together.'],
                ] as [$symbol, $heading, $copy]): ?>
                    <div>
                        <?php icon($symbol) ?>
                        <h3><?=h($heading)?></h3>
                        <p><?=h($copy)?></p>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="about-values-art">
            <?php serviceImage('about-planning', 'about-detail') ?>
        </div>
    </section>
    <section class="about-banner" aria-labelledby="about-contact-title">
        <h2 id="about-contact-title">Let’s plan your next journey</h2>
        <p>Have a travel idea in mind? We’re here to help you plan it.</p>
        <a class="btn raised-action" href="<?=h(linkpage('Contact Us'))?>#contact-message"><?php raisedActionLabel('Get in touch') ?></a>
    </section>
</article>
