<button class="travel-launch btn" type="button" hidden aria-controls="travel-chat" aria-haspopup="dialog" aria-label="tawk.to">
    <?php icon('chat') ?><span>tawk.to</span>
</button>
<dialog class="travel-chat" id="travel-chat" aria-labelledby="travel-title" data-lenis-prevent
    data-guide="<?=h($guideUrl)?>" data-search="<?=assetUrl('travel-guide.js')?>"
    data-package="<?=h($package['id'] ?? '')?>" data-sitekey="<?=h($chatSiteKey)?>">
    <header class="travel-heading">
        <?php icon('support') ?>
        <h2 id="travel-title">tawk.to</h2>
        <button type="button" class="travel-clear" hidden>New chat</button>
        <button type="button" class="travel-close" aria-label="Close chat" autofocus><?php icon('close') ?></button>
    </header>
    <div class="travel-scroll">
        <div class="travel-welcome">
            <p class="travel-kicker">Axxis Travels · Travel assistant</p>
            <h3>How can we help you plan?</h3>
            <div class="travel-suggestions">
                <?php if ($package): ?>
                    <button type="button" data-topic="inclusions"><?php icon('checklist') ?>What’s included in this package?<?php icon('arrow') ?></button>
                <?php endif ?>
                <button type="button" data-topic="packages"><?php icon('mosque') ?>Find an Umrah deal<?php icon('arrow') ?></button>
                <button type="button" data-topic="airports"><?php icon('plane') ?>Which airports can I fly from?<?php icon('arrow') ?></button>
                <button type="button" data-topic="visa"><?php icon('passport') ?>Can you help with my visa?<?php icon('arrow') ?></button>
                <button type="button" data-topic="booking"><?php icon('date') ?>How do I request a quote?<?php icon('arrow') ?></button>
                <button type="button" data-topic="hotels"><?php icon('hotel') ?>Can I choose my hotel?<?php icon('arrow') ?></button>
            </div>
        </div>
        <div class="travel-log" role="log" aria-label="Travel conversation" aria-live="polite"></div>
        <div class="travel-wait" hidden role="status"><?php loadingDots() ?>Checking your options…</div>
    </div>
    <div class="travel-compose">
        <div class="travel-check"></div>
        <div class="travel-tools">
            <a href="<?=h(linkpage('Contact Us'))?>#contact-message"><?php icon('support') ?>Talk to a person</a>
            <label>Voice
                <select class="travel-language" aria-label="Voice input language">
                    <option value="en-GB">English</option>
                    <option value="ur-PK">اردو</option>
                    <option value="ar-SA">العربية</option>
                    <option value="hi-IN">हिन्दी</option>
                    <option value="bn-BD">বাংলা</option>
                    <option value="fr-FR">Français</option>
                    <option value="es-ES">Español</option>
                    <option value="de-DE">Deutsch</option>
                    <option value="tr-TR">Türkçe</option>
                </select>
            </label>
        </div>
        <div role="status" class="travel-voice-status" hidden></div>
        <div class="travel-entry">
            <input class="package-search-input" dir="auto" type="text" autocomplete="off" aria-label="Ask a travel question" placeholder="Ask about a trip…" maxlength="400" enterkeyhint="send">
            <!-- From Uiverse.io by catraco -->
            <button type="button" class="travel-mic" aria-label="Start voice input" aria-pressed="false" aria-describedby="voice-privacy">
                <svg aria-hidden="true" viewBox="0 0 640 512" class="microphone-slash"><path d="M38.8 5.1C28.4-3.1 13.3-1.2 5.1 9.2S-1.2 34.7 9.2 42.9l592 464c10.4 8.2 25.5 6.3 33.7-4.1s6.3-25.5-4.1-33.7L472.1 344.7c15.2-26 23.9-56.3 23.9-88.7V216c0-13.3-10.7-24-24-24s-24 10.7-24 24v40c0 21.2-5.1 41.1-14.2 58.7L416 300.8V96c0-53-43-96-96-96s-96 43-96 96v54.3L38.8 5.1zM344 430.4c20.4-2.8 39.7-9.1 57.3-18.2l-43.1-33.9C346.1 382 333.3 384 320 384c-70.7 0-128-57.3-128-128v-8.7L144.7 210c-.5 1.9-.7 3.9-.7 6v40c0 89.1 66.2 162.7 152 174.4V464H248c-13.3 0-24 10.7-24 24s10.7 24 24 24h72 72c13.3 0 24-10.7 24-24s-10.7-24-24-24H344V430.4z"/></svg>
                <svg aria-hidden="true" viewBox="0 0 384 512" class="microphone"><path d="M192 0C139 0 96 43 96 96V256c0 53 43 96 96 96s96-43 96-96V96c0-53-43-96-96-96zM64 216c0-13.3-10.7-24-24-24s-24 10.7-24 24v40c0 89.1 66.2 162.7 152 174.4V464H120c-13.3 0-24 10.7-24 24s10.7 24 24 24h72 72c13.3 0 24-10.7 24-24s-10.7-24-24-24H216V430.4c85.8-11.7 152-85.3 152-174.4V216c0-13.3-10.7-24-24-24s-24 10.7-24 24v40c0 70.7-57.3 128-128 128s-128-57.3-128-128V216z"/></svg>
            </button>
            <button type="button" class="btn raised-action travel-send" aria-label="Send question">
                <span class="raised-action__top"><?php icon('plane') ?></span>
            </button>
        </div>
        <p id="voice-privacy"><?php if ($chatSiteKey): ?><span>AI search via OpenRouter. </span><?php endif ?>Your browser may process voice online. Keep personal details private. <a href="<?=h(linkpage('Privacy Policy'))?>#privacy-sharing">Privacy</a></p>
    </div>
</dialog>
