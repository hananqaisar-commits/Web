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
                        <span class="contact-icon"><?php icon($icon === 'whatsapp' ? 'chat' : $icon) ?></span>
                        <div>
                            <h3><?=h($label)?></h3>
                            <?php if ($icon === 'whatsapp' && $url): ?>
                                <a class="btn whatsapp-button whatsapp-action" href="<?=h($url)?>" target="_blank" rel="noopener noreferrer"><?php whatsappGlyph() ?><?=h($value)?> <?php icon('arrow') ?></a>
                            <?php elseif ($url): ?><a href="<?=h($url)?>"><?=h($value)?></a>
                            <?php else: ?><p><?=h($value)?></p><?php endif ?>
                            <?php if ($hours): ?><p class="contact-hours"><?=h($hours)?></p><?php endif ?>
                        </div>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php else: ?>
            <p><?=!$siteKey ? 'Prepare a message with your travel dates and questions.' : 'Send us your question using the form and we’ll reply using the contact details you provide.'?></p>
        <?php endif ?>
        <?php if ($supportEmail): ?>
            <p>For help with an existing booking, email <a href="mailto:<?=h($supportEmail)?>"><?=h($supportEmail)?></a>.</p>
        <?php endif ?>
        <!-- From Uiverse.io by Shell0110 -->
        <a class="faq-shortcut" href="<?=h(linkpage('FAQs'))?>">
            <span class="faq-button" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512" width="15" height="23">
                    <path d="M80 160c0-35.3 28.7-64 64-64h32c35.3 0 64 28.7 64 64v3.6c0 21.8-11.1 42.1-29.4 53.8l-42.2 27.1c-25.2 16.2-40.4 44.1-40.4 74V320c0 17.7 14.3 32 32 32s32-14.3 32-32v-1.4c0-8.2 4.2-15.8 11-20.2l42.2-27.1c36.6-23.6 58.8-64.1 58.8-107.7V160c0-70.7-57.3-128-128-128H144C73.3 32 16 89.3 16 160c0 17.7 14.3 32 32 32s32-14.3 32-32zm80 320a40 40 0 1 0 0-80 40 40 0 1 0 0 80z"/>
                </svg>
                <span class="faq-tooltip">FAQ</span>
            </span>
            Frequently asked questions
        </a>
        <div class="contact-quote">
            <p>Looking for dates and prices for your group?</p>
            <?php quoteLink('Request a travel quote', [], 'contact-quote-link') ?>
        </div>
    </section>

    <form id="contact-message" class="contact-form panel stack" action="<?=enquiryAction()?>" method="post" aria-labelledby="message-title" tabindex="-1">
        <?php enquiryFields() ?>
        <div>
            <h2 id="message-title">Send a message</h2>
            <p>Share what you need help with and how to reach you.</p>
        </div>
        <label>What can we help with?
            <select name="topic">
                <option value="Contact Us">General enquiry</option>
                <option value="Booking Support">Existing booking or travel support</option>
            </select>
        </label>
        <label>Full name<input name="name" required maxlength="150" autocomplete="name"></label>
        <div class="contact-inputs">
            <?php if (!$whatsappUrl): ?><label>Email address<input name="email" type="email" required maxlength="254" autocomplete="email"></label><?php endif ?>
            <label>Phone or WhatsApp <span>(optional)</span><input name="phone" type="tel" maxlength="40" autocomplete="tel"></label>
        </div>
        <label>Your message<textarea name="message" required maxlength="2000" rows="5" placeholder="Tell us what you’d like to know."></textarea></label>
        <label class="contact-consent"><input type="checkbox" name="consent" value="1" required>
            <span>I understand that Axxis Travels will use my details to reply to this message. <a href="<?=h($privacyUrl)?>">Privacy Policy</a></span>
        </label>
        <?php deliveryOptions(); ?>
        <button class="contact-send" type="submit" aria-label="<?=deliveryLabel()?>" disabled>
            <span class="contact-send__outline" aria-hidden="true"></span>
            <span class="contact-send__state contact-send__default" aria-hidden="true">
                <span class="contact-send__plane">
                    <svg class="contact-send__icon" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
                        <path d="M14.2199 21.63C13.0399 21.63 11.3699 20.8 10.0499 16.83L9.32988 14.67L7.16988 13.95C3.20988 12.63 2.37988 10.96 2.37988 9.78001C2.37988 8.61001 3.20988 6.93001 7.16988 5.60001L15.6599 2.77001C17.7799 2.06001 19.5499 2.27001 20.6399 3.35001C21.7299 4.43001 21.9399 6.21001 21.2299 8.33001L18.3999 16.82C17.0699 20.8 15.3999 21.63 14.2199 21.63ZM7.63988 7.03001C4.85988 7.96001 3.86988 9.06001 3.86988 9.78001C3.86988 10.5 4.85988 11.6 7.63988 12.52L10.1599 13.36C10.3799 13.43 10.5599 13.61 10.6299 13.83L11.4699 16.35C12.3899 19.13 13.4999 20.12 14.2199 20.12C14.9399 20.12 16.0399 19.13 16.9699 16.35L19.7999 7.86001C20.3099 6.32001 20.2199 5.06001 19.5699 4.41001C18.9199 3.76001 17.6599 3.68001 16.1299 4.19001L7.63988 7.03001Z"/>
                        <path d="M10.11 14.4C9.92005 14.4 9.73005 14.33 9.58005 14.18C9.29005 13.89 9.29005 13.41 9.58005 13.12L13.16 9.53C13.45 9.24 13.93 9.24 14.22 9.53C14.51 9.82 14.51 10.3 14.22 10.59L10.64 14.18C10.5 14.33 10.3 14.4 10.11 14.4Z"/>
                    </svg>
                </span>
                <span class="contact-send__letters">
                    <?php foreach (str_split(deliveryLabel()) as $index => $letter): ?>
                        <span style="--letter-index:<?=$index?>"><?=h($letter)?></span>
                    <?php endforeach ?>
                </span>
            </span>
            <span class="contact-send__state contact-send__sent" aria-hidden="true">
                <svg class="contact-send__icon" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
                    <path d="M12 22.75C6.07 22.75 1.25 17.93 1.25 12C1.25 6.07 6.07 1.25 12 1.25C17.93 1.25 22.75 6.07 22.75 12C22.75 17.93 17.93 22.75 12 22.75ZM12 2.75C6.9 2.75 2.75 6.9 2.75 12C2.75 17.1 6.9 21.25 12 21.25C17.1 21.25 21.25 17.1 21.25 12C21.25 6.9 17.1 2.75 12 2.75Z"/>
                    <path d="M10.5795 15.5801C10.3795 15.5801 10.1895 15.5001 10.0495 15.3601L7.21945 12.5301C6.92945 12.2401 6.92945 11.7601 7.21945 11.4701C7.50945 11.1801 7.98945 11.1801 8.27945 11.4701L10.5795 13.7701L15.7195 8.6301C16.0095 8.3401 16.4895 8.3401 16.7795 8.6301C17.0695 8.9201 17.0695 9.4001 16.7795 9.6901L11.1095 15.3601C10.9695 15.5001 10.7795 15.5801 10.5795 15.5801Z"/>
                </svg>
                <span class="contact-send__letters">
                    <?php foreach (str_split('Sent') as $index => $letter): ?>
                        <span style="--letter-index:<?=$index?>"><?=h($letter)?></span>
                    <?php endforeach ?>
                </span>
            </span>
        </button>
        <?php enquiryFeedback() ?>
    </form>
</div>
