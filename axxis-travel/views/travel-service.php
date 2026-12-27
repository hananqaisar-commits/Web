<article class="travel-service">
    <header class="travel-service-intro">
        <h1><?=h($page)?></h1>
        <p><?=h($servicePage['intro'])?></p>
    </header>
    <section aria-labelledby="service-details-title">
        <h2 id="service-details-title"><?=h($servicePage['heading'])?></h2>
        <dl class="travel-service-details">
            <?php foreach ($servicePage['items'] as $topic=>$description): ?>
                <div>
                    <dt><?=h($topic)?></dt>
                    <dd><?=h($description)?></dd>
                </div>
            <?php endforeach ?>
        </dl>
    </section>
    <section class="travel-service-quote" aria-labelledby="service-quote-title">
        <h2 id="service-quote-title">Plan your trip with us</h2>
        <p>Tell us what you need and we’ll follow up with a personalised quote.</p>
        <a class="btn raised-action" href="<?=h(linkpage('Get a Quote',['service'=>$page]))?>#personal-enquiry">
            <?php raisedActionLabel('Request a quotation') ?>
        </a>
    </section>
</article>
