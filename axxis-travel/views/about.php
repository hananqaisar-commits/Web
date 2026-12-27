<article class="about-page">
    <header class="about-intro">
        <div class="about-copy">
            <p class="about-label">About Axxis Travels</p>
            <h1>Travel with<br>purpose.</h1>
            <p class="about-lead">From sacred journeys to new discoveries, we help you plan travel with care, clarity and confidence.</p>
            <p>At Axxis Travels, we help travellers explore Umrah, international tours, hotels and visa guidance, with practical support and a focus on a smooth, well-planned travel experience.</p>
            <aside class="about-registration" aria-label="UK company registration">
                <?php icon('checklist') ?>
                <div>
                    <p><strong>Axxis Travel Ltd</strong> is registered in England and Wales.</p>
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
                <div>
                    <?php icon('support') ?>
                    <h3>Personal guidance</h3>
                    <p>We take time to understand your travel plans and help you choose options that suit your needs.</p>
                </div>
                <div>
                    <?php icon('date') ?>
                    <h3>Thoughtful planning</h3>
                    <p>From travel arrangements to details like hotels and visas, we help you put the pieces together with care.</p>
                </div>
                <div>
                    <?php icon('chat') ?>
                    <h3>Clear communication</h3>
                    <p>We keep you informed at every step, so you know what to expect and can travel with peace of mind.</p>
                </div>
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
