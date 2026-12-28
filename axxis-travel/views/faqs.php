<article class="faq-page wrap" aria-labelledby="faq-title">
    <div class="faq-sidebar">
        <header class="faq-intro">
            <p class="eyebrow">Travel support</p>
            <h1 id="faq-title">FAQs</h1>
            <p>Answers to common questions about Umrah, travel from the UK and your booking.</p>
            <div class="faq-search" hidden>
                <label for="faq-search">Search FAQs</label>
                <input type="search" id="faq-search" placeholder="Try “visa” or “Ramadan”" autocomplete="off" aria-controls="faq-topics">
                <p role="status"></p>
            </div>
        </header>
        <aside class="faq-support">
            <h2>Still have a question?</h2>
            <a href="<?=h(linkpage('Contact Us'))?>#contact-message">Contact our team <?php icon('arrow') ?></a>
        </aside>
    </div>
    <div id="faq-topics">
        <?php foreach ($faqTopics as $topic => $questions): ?>
            <section class="faq-topic" aria-labelledby="<?=h(slug($topic))?>">
                <h2 id="<?=h(slug($topic))?>"><?=h($topic)?></h2>
                <?php faqItems($questions) ?>
            </section>
        <?php endforeach ?>
        <p class="faq-empty" hidden>No answers found. Try another word or <button type="button">clear the search</button>.</p>
    </div>
</article>
