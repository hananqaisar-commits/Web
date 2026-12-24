<?php
$requestToken = $error ? post('request') : '';
if (!preg_match('/^[a-f0-9]{32}$/D', $requestToken)) $requestToken = bin2hex(random_bytes(16));
?>
<section class="contact-hero" aria-labelledby="contact-title">
    <div class="wrap">
        <p class="eyebrow">Contact us</p>
        <h1 id="contact-title">We’re here when you’re ready</h1>
        <p>Questions about travel dates, visas or planning a family trip? Tell us how we can help with your Umrah journey.</p>
    </div>
</section>

<div class="wrap contact-layout">
    <section class="contact-details" aria-labelledby="contact-details-title">
        <h2 id="contact-details-title">Get in touch</h2>
        <?php if ($contactMethods): ?>
            <ul class="contact-methods">
                <?php foreach ($contactMethods as $icon => [$label,$value,$url,$hours]): ?>
                    <li>
                        <span class="contact-icon"><?php icon($icon) ?></span>
                        <div>
                            <h3><?=h($label)?></h3>
                            <?php if ($icon === 'chat' && $url): ?>
                                <a class="btn whatsapp-button" href="<?=h($url)?>" aria-label="Chat on WhatsApp at <?=h($value)?>"><?=h($value)?> <?php icon('arrow') ?></a>
                            <?php elseif ($url): ?><a href="<?=h($url)?>"><?=h($value)?></a>
                            <?php else: ?><p><?=h($value)?></p><?php endif ?>
                            <?php if ($hours): ?><p class="contact-hours"><?=h($hours)?></p><?php endif ?>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php else: ?>
            <p>Send us your question using the form and we’ll reply using the contact details you provide.</p>
        <?php endif ?>
        <div class="contact-quote">
            <p>Looking for dates and prices for your group?</p>
            <?php buttonLink(linkpage('Get a Quote'),'Request a travel quote','contact-quote-link') ?>
        </div>
    </section>

    <form id="contact-message" class="contact-form panel stack" action="<?=h(linkpage('Contact Us'))?>#contact-message" method="post" aria-labelledby="message-title">
        <?php csrf() ?>
        <input type="hidden" name="action" value="contact">
        <input type="hidden" name="request" value="<?=h($requestToken)?>">
        <div>
            <h2 id="message-title">Send a message</h2>
            <p>Share what you need help with and how to reach you.</p>
        </div>
        <?php notice() ?>
        <label>Full name<input name="name" required maxlength="150" autocomplete="name" value="<?=h(post('name'))?>"></label>
        <div class="contact-inputs">
            <label>Email address<input name="email" type="email" required maxlength="254" autocomplete="email" value="<?=h(post('email'))?>"></label>
            <label>Phone or WhatsApp <span>(optional)</span><input name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?=h(post('phone'))?>"></label>
        </div>
        <label>Your message<textarea name="message" required maxlength="2000" rows="5" placeholder="Tell us what you’d like to know."><?=h(post('message'))?></textarea></label>
        <label class="contact-consent"><input type="checkbox" name="consent" value="1" required <?=post('consent')==='1'?'checked':''?>>
            <span>I understand that Axxis Travel will use my details to reply to this message. <a href="<?=h($privacyUrl)?>">Privacy Policy</a></span>
        </label>
        <button>Send message <?php icon('arrow') ?></button>
    </form>
</div>
