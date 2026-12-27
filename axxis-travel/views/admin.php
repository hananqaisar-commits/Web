<?php if (!$admin): ?>
    <form class="auth panel stack" method="post">
        <?php csrf() ?>
        <input type="hidden" name="action" value="login">
        <h1>Admin sign in</h1>
        <label>Admin password<input name="password" type="password" required autocomplete="current-password"></label>
        <button>Sign in<?php icon('arrow')?></button>
    </form>
<?php else: ?>
    <div class="row">
        <h1>Admin dashboard</h1>
        <form method="post"><?php csrf() ?><button name="action" value="logout">Sign out</button></form>
    </div>
    <form class="panel stack" method="post">
        <?php csrf() ?>
        <h2>Add package</h2>
        <div class="fields">
            <label>Package title<input name="title" required maxlength="255"></label>
            <label>Category<select name="category"><?php options($categories)?></select></label>
            <label>Departure airport<select name="airport"><?php options($airports)?></select></label>
            <label>Price (£)<input name="price" type="number" step="0.01" min="0" max="99999999.99" required></label>
            <label>Nights<input name="nights" type="number" min="1" max="365" required></label>
        </div>
        <?php if ($packageOptionsAvailable) packageOptionFields(); ?>
        <label>Dates, hotels, airline, occupancy prices, inclusions and itinerary<textarea required name="details" maxlength="15000"></textarea></label>
        <button name="action" value="package">Add package</button>
    </form>
    <?php foreach ($packages as $p): ?>
        <div class="panel">
            <form method="post" class="row"><?php csrf() ?>
                <input type="hidden" name="id" value="<?=$p['id']?>">
                <a href="<?=h(linkpage('Package',['id'=>$p['id']]))?>"><?=h($p['title'])?></a>
                <button name="action" value="delete">Delete</button>
            </form>
            <?php if ($packageOptionsAvailable): ?>
                <details>
                    <summary>Edit package options</summary>
                    <form method="post" class="stack">
                        <?php csrf() ?>
                        <input type="hidden" name="id" value="<?=$p['id']?>">
                        <?php packageOptionFields($p) ?>
                        <button name="action" value="package_options">Save options</button>
                    </form>
                </details>
            <?php endif ?>
        </div>
    <?php endforeach ?>
    <h2>Customer enquiries</h2>
    <?php if ($db) foreach (query('SELECT * FROM leads ORDER BY id DESC') as $lead): ?>
        <?php
        $private = str_starts_with((string)$lead['details'], PRIVATE_ENQUIRY_PREFIX);
        $payload = $private && $secureTransport ? decryptPrivateEnquiry($lead['details'], $lead['ref']) : null;
        $contact = $private ? $payload : $lead;
        $details = $private ? ($payload['details'] ?? [])
            : (json_decode($lead['details']??'',true) ?: ['Details'=>$lead['details']]);
        ?>
        <article class="panel">
            <h3><?=h($lead['ref'].' — '.($contact['name'] ?? 'Personalised enquiry'))?></h3>
            <?php if ($contact): ?>
                <p><?=h($contact['email'].' / '.$contact['phone'])?></p>
            <?php else: ?>
                <p><?=$secureTransport ? 'The encrypted details could not be opened.' : 'Open this enquiry over HTTPS to view its details.'?></p>
            <?php endif ?>
            <?php if ($details): ?>
            <details><summary>Travel details</summary>
                <dl><?php foreach ($details as $key=>$val):
                    if (!is_scalar($val) || $val==='') continue; ?>
                    <dt><?=h(ucfirst($key))?></dt><dd><?=h($val)?></dd>
                <?php endforeach ?></dl>
            </details>
            <?php endif ?>
            <form method="post" class="row"><?php csrf() ?>
                <input type="hidden" name="id" value="<?=$lead['id']?>">
                <label>Status<select name="status"><?php options($statuses,$lead['status'])?></select></label>
                <button name="action" value="status">Update</button>
            </form>
        </article>
    <?php endforeach ?>
    <h2>Customer reviews</h2>
    <?php if ($upgraded) foreach (query("SELECT r.*,l.ref FROM reviews r JOIN leads l ON l.id=r.lead_id WHERE l.status='Completed' ORDER BY r.submitted_at DESC") as $r): ?>
    <form class="panel" method="post">
        <?php csrf() ?><input type="hidden" name="id" value="<?=$r['lead_id']?>"><input type="hidden" name="action" value="moderate">
        <strong><?=h($r['ref'])?></strong><p><?=nl2br(h($r['body']))?></p>
        <button name="decision" value="<?=$r['published_at']?'hide':'publish'?>"><?=$r['published_at']?'Unpublish':'Publish review'?></button>
    </form>
    <?php endforeach ?>
<?php endif ?>
