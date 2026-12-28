<?php
$footerMarks = [
    'Travel organisations' => [
        'iata.jpg' => 'IATA',
        'atol.jpg' => 'ATOL',
        'abta.jpg' => 'ABTA',
        'aito.jpg' => 'AITO',
        'companies-house.jpg' => 'Companies House',
    ],
    'Payment options to ask about' => [
        'visa.svg' => 'Visa',
        'mastercard.svg' => 'Mastercard',
        'apple-pay.svg' => 'Apple Pay',
        'google-pay.svg' => 'Google Pay',
        'paypal.svg' => 'PayPal',
        'american-express.svg' => 'American Express',
    ],
];
?>
<div class="wrap footer-marks">
    <div class="footer-marks-row" role="region" aria-label="Travel and payment information" tabindex="0" data-lenis-prevent>
        <?php foreach ($footerMarks as $heading => $marks): ?>
            <section class="footer-marks-group">
                <h2><?=h($heading)?></h2>
                <ul>
                    <?php foreach ($marks as $file => $name): ?>
                        <li><img src="/assets/footer-marks/<?=h($file)?>" alt="<?=h($name)?>" width="96" height="60" loading="lazy" decoding="async"></li>
                    <?php endforeach ?>
                </ul>
            </section>
        <?php endforeach ?>
    </div>
    <p class="footer-marks-note">Logos are for reference only. They do not confirm membership or ATOL protection. Please check your booking’s cover and payment options with us before paying.</p>
</div>
