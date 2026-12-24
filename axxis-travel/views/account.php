<?php if ($page === 'Login' || $page === 'Register' || ($page === 'Admin' && !$admin)):
    $register = $page === 'Register';
    $staff = $page === 'Admin'; ?>
    <form class="auth panel stack" method="post">
        <?php csrf() ?>
        <input type="hidden" name="action" value="<?=$staff?'login':($register?'register':'signin')?>">
        <p class="eyebrow"><?=$staff?'Admin dashboard':'My Booking'?></p>
        <h1><?=$register?'Create account':'Sign in'?></h1>
        <?php if (!$upgraded && !$staff): ?><p>Account services are currently unavailable.</p><?php endif ?>
        <?php if ($register): ?><label>Name<input name="name" required maxlength="150" value="<?=h(post('name'))?>" autocomplete="name"></label><?php endif ?>
        <?php if (!$staff): ?><label>Email<input name="email" required type="email" maxlength="254" value="<?=h(post('email'))?>" autocomplete="email"></label><?php endif ?>
        <label><?=$staff?'Admin password':'Password'?><input name="password" type="password" required <?=$register?'minlength="12" maxlength="72" autocomplete="new-password"':'autocomplete="current-password"'?>></label>
        <?php if ($register): ?><small>Use at least 12 characters.</small><?php endif ?>
        <button><?=$register?'Create account':'Sign in'?><?php icon('arrow')?></button>
        <?php if (!$staff) pageLink($register?'Login':'Register',$register?'Already registered? Sign in':'Create an account') ?>
    </form>
<?php else: ?>
    <div class="row">
        <h1><?=$page==='Admin'?'Admin dashboard':'My Booking'?></h1>
        <form method="post"><?php csrf() ?><button name="action" value="logout">Sign out</button></form>
    </div>
    <?php if ($page === 'Admin'): ?>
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
        <label>Dates, hotels, airline, occupancy prices, inclusions and itinerary<textarea required name="details" maxlength="15000"></textarea></label>
        <button name="action" value="package">Add package</button>
    </form>
    <?php foreach ($packages as $p): ?>
        <form method="post" class="row panel"><?php csrf() ?>
            <input type="hidden" name="id" value="<?=$p['id']?>">
            <a href="<?=h(linkpage('Package',['id'=>$p['id']]))?>"><?=h($p['title'])?></a>
            <button name="action" value="delete">Delete</button>
        </form>
    <?php endforeach ?>
    <h2>Customer enquiries</h2>
    <?php if ($db) foreach (query('SELECT * FROM leads ORDER BY id DESC') as $lead): ?>
        <article class="panel">
            <h3><?=h($lead['ref'].' — '.$lead['name'])?></h3>
            <p><?=h($lead['email'].' / '.$lead['phone'])?></p>
            <details><summary>Travel details</summary>
                <dl><?php foreach (json_decode($lead['details']??'',true) ?: ['Details'=>$lead['details']] as $key=>$val):
                    if (!is_scalar($val) || $val==='') continue; ?>
                    <dt><?=h(ucfirst($key))?></dt><dd><?=h($val)?></dd>
                <?php endforeach ?></dl>
            </details>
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
    <?php else:
        $journeys = query('SELECT l.id,l.ref,l.status,l.details,r.lead_id AS reviewed,r.published_at FROM customer_leads cl
            JOIN leads l ON l.id=cl.lead_id LEFT JOIN reviews r ON r.lead_id=l.id WHERE cl.customer_id=? ORDER BY l.id DESC',[$user['id']])->fetchAll(); ?>
        <p>Welcome, <?=h($user['name'])?>. You can follow enquiries made while signed in here.</p>
        <?php if (!$journeys): ?><div class="panel"><h2>No enquiries yet</h2><?php buttonLink(linkpage('Umrah Packages'),'Explore Packages')?></div><?php endif ?>
        <?php foreach ($journeys as $journey): $data = json_decode($journey['details'],true); ?>
        <article class="panel">
            <p class="eyebrow"><?=h($journey['status'])?></p>
            <h2><?=h($data['title']??'Umrah enquiry')?></h2>
            <p>Reference <?=h($journey['ref'])?></p>
            <p><?=h(implode(' · ',array_filter([$data['airport'],$data['destination'],$data['date']])))?></p>
            <?php if ($journey['status']==='Completed' && !$journey['reviewed']): ?>
                <form method="post" class="stack"><?php csrf() ?>
                    <input type="hidden" name="id" value="<?=$journey['id']?>">
                    <label>Share your experience<textarea name="body" maxlength="1200" required></textarea></label>
                    <label class="consent"><input required type="checkbox" name="consent" value="1"> I agree to publication of my review without my name. I’ve left out personal details.</label>
                    <button name="action" value="review">Submit review</button>
                </form>
            <?php elseif ($journey['reviewed']): ?><p>Review submitted.</p><?php endif ?>
        </article>
        <?php endforeach ?>
    <?php endif ?>
<?php endif ?>
