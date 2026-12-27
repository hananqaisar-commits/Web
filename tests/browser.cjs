// Run only with a disposable MySQL socket. Every run creates its own empty database.
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { execFileSync, spawn } = require('node:child_process');
const { readFileSync, writeFileSync, mkdirSync, mkdtempSync, rmSync } = require('node:fs');
const { randomBytes } = require('node:crypto');
const os = require('node:os');
const path = require('node:path');
const socket = process.env.UMRAH_TEST_SOCKET;
assert(socket && path.isAbsolute(socket), 'Set UMRAH_TEST_SOCKET to an isolated, local MySQL socket');
const temp = mkdtempSync(path.join(os.tmpdir(),'umrah-browser-'));
const db = 'umrah_test_' + randomBytes(6).toString('hex');
const php = process.env.PHP_BIN || 'php';
const adminPassword = randomBytes(24).toString('hex');
const http = require('node:http');
const https = require('node:https');
const site = 'https://127.0.0.1:18754/';
const enquiryKey = randomBytes(32).toString('hex');

// Disposable HTTPS listener, with no changes to the machine's trust stores.
async function testProxy() {
    const key = path.join(temp,'key.pem'), cert = path.join(temp,'cert.pem');
    execFileSync('openssl',['req','-x509','-newkey','ec','-pkeyopt','ec_paramgen_curve:P-256',
        '-nodes','-days','1','-subj','/CN=127.0.0.1','-addext','subjectAltName=IP:127.0.0.1',
        '-keyout',key,'-out',cert],{stdio:'ignore'});
    const proxy = https.createServer({key:readFileSync(key),cert:readFileSync(cert)}, (req,res)=>{
        const upstream = http.request({host:'127.0.0.1',port:18753,path:req.url,method:req.method,headers:req.headers}, response=>{
            res.writeHead(response.statusCode,response.headers);
            response.pipe(res);
        });
        upstream.on('error',()=>{ res.writeHead(502); res.end(); });
        req.pipe(upstream);
    });
    await new Promise((resolve,reject)=>proxy.once('error',reject).listen(18754,'127.0.0.1',resolve));
    return proxy;
}
const out = 'output/playwright/';
mkdirSync(out,{recursive:true});
function sql(input, useDB=true) {
    return execFileSync('mysql',['--no-defaults','--socket='+socket,'-uroot','-BN',...(useDB?[db]:[])],{input,encoding:'utf8'}).trim();
}
const pageURL = (name, params={}) => site+'?'+new URLSearchParams({page:name,...params});
const sizes = [[320,568],[390,844],[768,1024],[1024,768],[1366,768],[1920,1080]];
const problems = [];
function watch(p) {
    p.setDefaultTimeout(5000);
    p.on('pageerror', err=>problems.push(err.message));
    p.on('console', m=>{if (m.type()==='error') problems.push(m.text())});
}
async function layout(p) {
    const issue = await p.evaluate(async()=>{
        await document.fonts.ready;
        const {scrollWidth,clientWidth} = document.documentElement;
        const errors = [];
        if (scrollWidth > clientWidth+1) errors.push('width '+scrollWidth);
        for (const el of document.querySelectorAll('button,input,select,textarea,.header-inner,.panel,.detail,.brand,h1,.trust,.hero-actions')) {
            const r = el.getBoundingClientRect();
            const carousel = el.closest('.carousel .window')?.getBoundingClientRect();
            // Carousel controls inside cards can be partially or fully clipped by the carousel itself.
            const left = carousel ? Math.max(r.left, carousel.left) : r.left;
            const right = carousel ? Math.min(r.right, carousel.right) : r.right;
            if (right > left && (left < -1 || right > clientWidth+1)) errors.push(el.outerHTML.slice(0,65));
            if (r.width && el.matches('button,.panel,.header-inner') && el.scrollWidth>el.clientWidth+2) errors.push('clipping in '+el.className);
        }
        if (document.querySelector('.hero')) {
            const rect=s=>document.querySelector(s).getBoundingClientRect();
            if (rect('.booking-space').top - rect('.hero-actions').bottom < 12) errors.push('hero actions too close');
            if (rect('.header-inner').bottom > rect('.hero-copy .eyebrow').top) errors.push('header overlap');
        }
        return errors;
    });
    if (issue.length) problems.push([p.url(),p.viewportSize(),...issue]);
}
async function goto(p,name,params) {
    const response = await p.goto(pageURL(name,params));
    assert.equal(response.status(),200,p.url());
    await layout(p);
}
async function view(p,[width,height]) {
    await p.setViewportSize({width,height});
    await layout(p);
}
async function submit(p,selector) {
    try {
        await Promise.all([p.waitForNavigation({timeout:9000}),p.locator(selector).click()]);
    } catch (e) {
        await p.screenshot({path:out+'failure.png'});
        console.error('Could not submit', selector, await p.locator('form :invalid').evaluateAll(els=>els.map(el=>[el.name,el.validationMessage])));
        throw e;
    }
}
async function newPage(browser, opts={}) {
    const { showCookieNotice = false, defaultAnimationPreference = false, ...contextOptions } = opts;
    const p=await browser.newPage({ignoreHTTPSErrors:true,viewport:{width:390,height:844},reducedMotion:'reduce',...contextOptions});
    if (!showCookieNotice) {
        await p.addInitScript(()=>localStorage.setItem('axxis-cookie-notice-v1',String(Date.now())));
    }
    if (!defaultAnimationPreference) {
        await p.addInitScript(()=>localStorage.setItem('axxis-animation-preference','system'));
    }
    watch(p);
    return p;
}
async function fillQuote(p) {
    await p.fill('.quote [name=name]','QA');
    await p.fill('.quote [name=email]','check@example.invalid');
    await p.fill('.quote [name=phone]','0000000000');
    await p.check('.quote [name=consent]');
}
async function touchSwipe(p) {
    const cdp=await p.context().newCDPSession(p);
    const {x,y,width,height}=await p.locator('.window').boundingBox();
    const start = x+width*.7, top=y+height*.4;
    for (let i=0;i<=10;i++) await cdp.send('Input.dispatchTouchEvent',{
        type:i===0?'touchStart':i===10?'touchEnd':'touchMove',
        touchPoints:i===10?[]:[{x:start-i*width*.045,y:top}]
    });
    await cdp.detach();
}
async function checkCarousel(browser, count) {
    const p=await newPage(browser,{hasTouch:true});
    await goto(p,'Home');
    const first = p.locator('.package-card').first();
    assert.equal(await p.locator('.track > .package-tile:not([aria-hidden])').count(),count||3);
    for(const size of [[390,844],[768,1024],[1366,768]]) {
        await view(p,size);
        await p.locator('.carousel').scrollIntoViewIfNeeded();
        const before=await p.locator('.track').evaluate(el=>el.style.transform);
        await touchSwipe(p);
        assert.ok(p.url().includes('Home'));
        if(count!==1)assert.notEqual(await p.locator('.track').evaluate(el=>el.style.transform),before);
        for(let i=0;i<(count||3)+1;i++){
            await p.locator('.next').first().click();
            assert(await p.locator('.window').evaluate(el=>{
                const r=el.getBoundingClientRect(), boxes=[...el.querySelectorAll('.package-card')].map(a=>a.getBoundingClientRect());
                return boxes[0].left<=r.left+1 && boxes.at(-1).right>=r.right-1;
            }));
        }
        await p.locator('.previous').first().click();
    }
    await first.focus();
    await p.keyboard.press('Enter');
    await p.waitForURL(count?'**page=Package&id=*':'**page=Get+a+Quote&category=*');
    await p.close();
    console.log('Carousel coverage and swipe passed for '+count+' database packages');
}

async function run() {
    let b, server, proxy;
    sql('CREATE DATABASE '+db,false);
    try {
        sql(readFileSync('axxis-travel/schema.sql','utf8'));
        const hash=execFileSync(php,['-r','echo password_hash(trim(stream_get_contents(STDIN)),PASSWORD_DEFAULT);'],{input:adminPassword,encoding:'utf8'});
        const file=path.join(temp,'config.php');
        const config = (demo, whatsapp = '') => "<?php return ['dsn'=>'mysql:unix_socket="+socket+";dbname="+db+";charset=utf8mb4','user'=>'root','password'=>'','personal_enquiry_key'=>'"+enquiryKey+"','allowed_hosts'=>['127.0.0.1:18754'],'admin_hash'=>'"+hash+"','demo_packages'=>"+demo+",'whatsapp_url'=>'"+whatsapp+"'];";
        writeFileSync(file,config(false));
        server=spawn(php,['-d','session.save_path='+temp,'-S','127.0.0.1:18753','-t','axxis-travel','deploy/preview-router.php'],{
            env:{...process.env,UMRAH_CONFIG:file,UMRAH_HTTPS:'1'},stdio:['ignore','ignore','pipe']});
        server.stderr.on('data',data=>{if (/Fatal error|Warning:|Uncaught|request failed/.test(data)) problems.push(String(data))});
        proxy=await testProxy();
        b=await chromium.launch({executablePath:process.env.CHROMIUM_BIN||undefined});
        assert.equal((await fetch('http://127.0.0.1:18753/ready.php')).status,200);
        const privacy=await newPage(b,{showCookieNotice:true});
        for (const resource of ['config.example.php','app/bootstrap.php','views/admin.php','schema.sql','upgrade.sql']) {
            assert.equal((await privacy.request.get(site+resource)).status(),404);
        }
        assert.equal((await fetch('http://127.0.0.1:18753/?page=Contact+Us')).status,403);
        const externalRequests=[];
        privacy.on('request',r=>{if (new URL(r.url()).origin!==new URL(site).origin) externalRequests.push(r.url());});
        await goto(privacy,'Home');
        assert.equal((await privacy.context().cookies()).length,0);
        assert(await privacy.locator('#cookie-notice').isVisible());
        await privacy.getByRole('button',{name:'Got it'}).click();
        await privacy.reload();
        assert.equal(await privacy.locator('#cookie-notice').isVisible(),false);
        await privacy.getByRole('button',{name:'Cookie settings'}).click();
        assert(await privacy.locator('#cookie-notice').isVisible());
        await privacy.locator('#cookie-notice').getByRole('link',{name:'Cookie Policy'}).click();
        await privacy.waitForURL('**page=Cookie+Policy');
        assert.match(await privacy.locator('.legal-page').innerText(),/30 minutes of inactivity/);
        await privacy.locator('footer').getByRole('link',{name:'Terms & Conditions'}).last().click();
        await privacy.waitForURL('**page=Terms+and+Conditions');
        assert.match(await privacy.locator('.legal-page').innerText(),/An enquiry reference confirms receipt only/);
        await privacy.locator('footer').getByRole('link',{name:'Booking Conditions'}).click();
        await privacy.waitForURL('**page=Booking+Conditions');
        assert.match(await privacy.locator('.legal-page').innerText(),/Draft for client review/);
        await privacy.locator('footer').getByRole('link',{name:'Privacy Policy'}).click();
        await privacy.waitForURL('**page=Privacy+Policy');
        assert.match(await privacy.locator('h1').innerText(),/^Privacy Policy$/);
        assert.match(await privacy.locator('.legal-page').innerText(),/Right to object/);
        const quoteResponse=await privacy.goto(pageURL('Get a Quote'));
        assert.equal(await privacy.locator('.quote').getByRole('link',{name:'Privacy Policy'}).getAttribute('href'),'?page=Privacy+Policy');
        assert.match(await quoteResponse.headerValue('set-cookie'),/__Host-AxxisSession=.*Secure.*HttpOnly.*SameSite=Lax/i);
        assert.match(await quoteResponse.headerValue('cache-control'), /no-store/);
        assert.match(await quoteResponse.headerValue('content-security-policy'), /form-action 'self'/);
        const session=(await privacy.context().cookies()).find(cookie=>cookie.name==='__Host-AxxisSession');
        assert.equal(session.expires,-1);
        const sessionFile=path.join(temp,'sess_'+session.value);
        const idleSession=readFileSync(sessionFile,'utf8').replace(/last_seen\|i:\d+;/,'last_seen|i:'+(Math.floor(Date.now()/1000)-1801)+';');
        writeFileSync(sessionFile,idleSession);
        await privacy.reload();
        assert.notEqual((await privacy.context().cookies()).find(cookie=>cookie.name==='__Host-AxxisSession').value,session.value);
        assert.deepEqual(externalRequests,[]);
        await privacy.close();
        console.log('Legal pages, cookie notice, settings, essential session and idle expiry passed');
        await checkCarousel(b,0);
        const staff=await newPage(b);
        await goto(staff,'Admin');
        await staff.fill('[name=password]',adminPassword);
        await submit(staff,'form.auth button');
        await staff.fill('[name=title]','QA • '+ 'W'.repeat(128));
        await staff.selectOption('[name=airport]','Manchester');
        await staff.selectOption('[name=category]','Ramadan');
        await staff.fill('[name=nights]','2');
        await staff.fill('[name=price]','100.50');
        await staff.selectOption('[name=hotel_stars]','4');
        await staff.selectOption('[name=party_size]','4');
        await staff.selectOption('[name=photo]','kaaba-detail');
        await staff.fill('[name=details]','<QA> & '+ 'D'.repeat(380));
        await submit(staff,'button[value=package]');
        assert.equal(sql('SELECT COUNT(*) FROM packages'),'1');
        assert.equal(sql("SELECT CONCAT(hotel_stars,':',party_size,':',photo) FROM package_options"),'4:4:kaaba-detail');
        await staff.getByText('Edit package options',{exact:true}).click();
        await staff.locator('details [name=party_size]').selectOption('5');
        await submit(staff,'button[value=package_options]');
        assert.equal(sql('SELECT party_size FROM package_options'),'5');
        await staff.getByText('Edit package options',{exact:true}).click();
        await staff.locator('details [name=party_size]').selectOption('4');
        await submit(staff,'button[value=package_options]');
        await checkCarousel(b,1);
        const p=await newPage(b,{hasTouch:true});
        await goto(p,'Home');
        const menu = p.getByRole('button',{name:'Menu'});
        await menu.press('Enter');
        await p.getByRole('navigation',{name:'Main navigation'}).getByRole('link',{name:'Contact',exact:true}).focus();
        await p.keyboard.press('Tab');
        assert.equal(await menu.getAttribute('aria-expanded'),'false');
        await p.locator('.menu-switch').tap();
        await p.locator('.navigation summary').first().tap();
        await p.locator('.navigation details a').first().tap();
        await p.waitForURL('**page=Umrah+Packages');
        await goto(p,'Home');
        await p.locator('[aria-controls=departure-picker]').tap();
        await p.locator('#departure-picker').getByRole('button',{name:'Manchester',exact:true}).tap();
        assert.equal(await p.inputValue('#search [name=airport]'),'Manchester');
        assert.match(await p.locator('[aria-controls=departure-picker]').innerText(),/Manchester/);
        await p.locator('[aria-controls=destination-picker]').tap();
        await p.locator('#destination-picker').getByRole('button',{name:'Madinah',exact:true}).tap();
        assert.equal(await p.inputValue('#search [name=destination]'),'Madinah');
        await p.locator('[aria-controls=destination-picker]').tap();
        assert.equal(await p.locator('#destination-picker [aria-pressed=true]').innerText(),'Madinah');
        await p.keyboard.press('Escape');
        assert.equal(await p.locator('#destination-picker').isVisible(),false);
        await p.locator('[aria-controls=pilgrim-picker]').tap();
        await p.getByRole('button',{name:'3 people',exact:true}).tap();
        assert.equal(await p.inputValue('#search [name=adults]'),'3');
        assert.equal(await p.locator('#pilgrim-picker').isVisible(),false);
        await p.locator('[aria-controls=travel-calendar]').tap();
        const calendar = p.locator('#travel-calendar');
        const year = calendar.getByLabel('Year',{exact:true});
        const month = calendar.getByLabel('Month',{exact:true});
        const initialYear = Number(await year.inputValue());
        const initialMonth = await month.inputValue();
        await year.selectOption(String(initialYear + 2));
        await month.selectOption('1');
        const selectedDate = (initialYear + 2)+'-02-14';
        await calendar.locator('[data-date="'+selectedDate+'"]').tap();
        assert.equal(await p.inputValue('#search [name=date]'),selectedDate);
        await p.locator('[aria-controls=travel-calendar]').tap();
        assert.equal(await year.inputValue(),String(initialYear + 2));
        assert.equal(await month.inputValue(),'1');
        await calendar.getByRole('button',{name:'Clear date'}).tap();
        await p.locator('[aria-controls=travel-calendar]').tap();
        assert.equal(await year.inputValue(),String(initialYear));
        assert.equal(await month.inputValue(),initialMonth);
        assert.equal(await p.getByRole('button',{name:'Previous month',exact:true}).isDisabled(),true);
        await p.getByRole('button',{name:'Next month',exact:true}).tap();
        const firstDay=p.locator('#travel-calendar .calendar-days button:enabled').first();
        const chosenTravelDate=await firstDay.getAttribute('data-date');
        await firstDay.tap();
        assert.equal(await p.inputValue('#search [name=date]'),chosenTravelDate);
        await p.locator('[aria-controls=travel-calendar]').tap();
        assert.equal(await p.locator('#travel-calendar [aria-pressed=true]').getAttribute('data-date'),chosenTravelDate);
        await p.getByRole('button',{name:'Clear date',exact:true}).tap();
        assert.equal(await p.inputValue('#search [name=date]'),'');
        await p.locator('[aria-controls=travel-calendar]').tap();
        await p.getByRole('button',{name:'Next month',exact:true}).tap();
        await p.locator('#travel-calendar [data-date="'+chosenTravelDate+'"]').tap();
        const heroEnd = await p.locator('.hero').evaluate(el=>Math.ceil(el.getBoundingClientRect().bottom+scrollY));
        await p.evaluate(y=>scrollTo(0,y-10),heroEnd);
        await p.waitForTimeout(100);
        assert.equal(await p.locator('.booking.sticky').count(),0);
        await p.evaluate(y=>scrollTo(0,y+10),heroEnd);
        await p.waitForSelector('.booking.sticky');
        if (!(await p.isVisible('#search'))) await p.locator('.booking-toggle').tap();
        assert(await p.isVisible('#search'));
        for (const [id,selector] of [
            ['departure-picker','[data-value=Manchester]'],
            ['destination-picker','[data-value=Madinah]'],
            ['travel-calendar','[data-date="'+chosenTravelDate+'"]'],
            ['pilgrim-picker','[data-value="3"]'],
        ]) {
            await p.locator('[aria-controls='+id+']').tap();
            await p.locator('#'+id+' '+selector).tap();
            assert.equal(await p.locator('.booking-toggle').getAttribute('aria-expanded'),'true');
            assert(await p.isVisible('#search'));
        }
        assert.equal(await p.inputValue('[name=adults]'),'3');
        await submit(p,'#search > button');
        if (await p.isVisible('.catalog-dialog-trigger')) await p.locator('.catalog-dialog-trigger').tap();
        await p.selectOption('[name=category]','Ramadan');
        await p.fill('[name=budget]','120');
        await submit(p,'.catalog-search-actions button');
        assert.equal(await p.locator('.results .package-card').count(),1);
        await p.locator('.results .package-card').tap();
        await p.waitForSelector('.detail');
        for(const size of sizes) await view(p,size);
        await p.locator('.detail .btn').click();
        await p.waitForSelector('.quote');
        for (const [key,val] of Object.entries({airport:'Manchester',destination:'Madinah',adults:'3',budget:'120',date:chosenTravelDate,package:'1'})) {
            assert.equal(await p.inputValue('.quote [name='+key+']'),val);
        }
        await fillQuote(p);
        const form=await p.locator('.quote').evaluate(el=>Object.fromEntries(new FormData(el)));
        const url=p.url();
        assert.equal((await p.request.post(url,{form,headers:{Origin:'https://unrelated.example.invalid'}})).status(),403);
        await submit(p,'.quote button');
        assert.equal(p.url(),pageURL('Get a Quote'));
        assert.match(await p.locator('.notice').innerText(),/Enquiry received.*reference is [a-f0-9]+/);
        assert.equal((await p.request.post(url,{form,maxRedirects:0})).status(),303);
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'1');
        assert.equal((await p.request.post(url,{form:{...form,company_website:'https://example.invalid'}})).status(),403);
        assert.equal((await p.request.post(url,{form:{...form,signature:'x'}})).status(),403);
        assert.equal(sql('SELECT COUNT(*) FROM enquiry_outbox'),'0');
        assert.equal((await p.request.post(url,{form:{...form,csrf:'x'}})).status(),403);
        for (const retired of ['Login','Register','Dashboard']) {
            assert.equal((await p.request.get(pageURL(retired))).status(),404);
        }
        await goto(p,'Admin');
        assert.equal(await p.locator('form.auth').count(),1);
        assert.equal(await p.locator('button[value=package]').count(),0);
        const csrf = await p.locator('form.auth [name=csrf]').inputValue();
        const denied = await p.request.post(pageURL('Admin'),{form:{csrf,action:'status',id:1,status:'Completed'}});
        assert.equal(denied.status(),403);
        assert.equal(sql('SELECT status FROM leads WHERE id=1'),'New');
        await goto(staff,'Admin');
        await staff.selectOption('[name=status]','Completed');
        await submit(staff,'button[value=status]');
        // The fixture is an inert escaping probe in the disposable database.
        const marker='<i data-qa="escaping"></i>';
        sql("INSERT INTO reviews (lead_id,body) VALUES (1,'"+marker+"')");
        await goto(p,'Home');
        assert.equal(await p.locator('#reviews .empty').count(),1);
        await goto(staff,'Admin');
        await submit(staff,'button[value=publish]');
        await goto(p,'Home');
        assert.equal(await p.locator('blockquote p').innerText(),marker);
        assert.equal(await p.locator('blockquote i').count(),0);
        await submit(staff,'button[value=hide]');
        await goto(p,'Home');
        assert.equal(await p.locator('.empty').count(),1);
        console.log('Guest quotes, removed account routes, admin access controls and review moderation passed');
        const guest=await newPage(b);
        await goto(guest,'Home');
        assert.deepEqual(await guest.locator('.navigation summary').allTextContents(),['Packages']);
        for (const service of ['Visa Assistance','International Tours','Hotels']) {
            const link = guest.locator('.navigation a').filter({hasText:new RegExp('^'+service+'$')});
            assert.equal(await link.getAttribute('href'),new URL(pageURL(service)).search);
        }
        assert.equal(await guest.locator('.closing').count(),0);
        assert.equal(await guest.locator('footer.site-footer').count(),1);
        assert.equal(await guest.locator('footer a').filter({hasText:'Send a message'}).count(),1);
        assert.equal((await guest.request.get(pageURL('Umrah Visa'))).status(),404);
        const routes=['Home','Umrah Packages','Ramadan Umrah','Flights','Transportation','Other Travel Services',
            'Hotels','Visa Assistance','International Tours',
            'About Us','Blogs & Umrah Guide','Contact Us','Get a Quote','B2B Travel Agents','Privacy Policy','Terms and Conditions',
            'Booking Conditions','Cancellation and Refund Policy','Cookie Policy','Complaints Policy','Admin'];
        for(const name of routes){
            await goto(guest,name);
            for(const size of sizes) await view(guest,size);
        }
        await goto(staff,'Admin');
        for(const size of sizes) await view(staff,size);
        await goto(guest,'Umrah Packages',{budget:10});
        assert.equal(await guest.locator('.results a').count(),0);
        await goto(guest,'Umrah Packages',{q:'qa',stars:4,party:4,min_price:100,budget:101});
        assert.equal(await guest.locator('.results .package-card').count(),1);
        assert.match(await guest.locator('.results .package-card').innerText(),/4-star hotel/);
        assert.match(await guest.locator('.results .package-card img').getAttribute('src'),/kaaba-detail\.webp$/);
        await goto(guest,'Umrah Packages',{q:'does not exist',stars:4,party:4,budget:101});
        assert.equal(await guest.locator('.results .package-card').count(),0);
        await goto(guest,'B2B Travel Agents');
        await fillQuote(guest);
        await submit(guest,'.quote button');
        assert.match(await guest.locator('.notice').innerText(),/received/);
        const plain=await newPage(b,{javaScriptEnabled:false});
        await goto(plain,'Get a Quote');
        await fillQuote(plain);
        await submit(plain,'.quote button');
        await goto(plain,'Home');
        await plain.locator('footer a').filter({hasText:'Send a message'}).click();
        assert.equal(plain.url(),pageURL('Contact Us')+'#contact-message');
        assert.equal(await plain.locator('.hero, .quote, .carousel').count(),0);
        assert.equal(await plain.locator('footer a[href^="tel:"], footer a[href^="mailto:"]').count(),0);
        const contact = plain.locator('#contact-message');
        await contact.locator('[name=name]').fill('QA Contact');
        await contact.locator('[name=email]').fill('contact@example.invalid');
        await contact.locator('[name=message]').fill('Questions about Umrah dates.');
        await contact.locator('[name=consent]').check();
        const contactForm = await contact.evaluate(form=>Object.fromEntries(new FormData(form)));
        const invalidContact = await plain.request.post(pageURL('Contact Us'),{form:{...contactForm,message:'   '}});
        assert.match(await invalidContact.text(),/Enter a message/);
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'3');
        await submit(plain,'#contact-message button');
        assert.equal(plain.url(),pageURL('Contact Us')+'#contact-message');
        assert.match(await contact.locator('[role=status]').innerText(),/Message received.*reference is [a-f0-9]+/);
        const repeatContact = await plain.request.post(pageURL('Contact Us'),{form:contactForm,maxRedirects:0});
        assert.equal(repeatContact.status(),303);
        assert.equal(sql("SELECT COUNT(*) FROM leads WHERE name='' AND email='' AND phone='' AND details LIKE 'private:v1:%'"),'4');
        assert.equal(sql("SELECT COUNT(*) FROM leads WHERE details LIKE '%contact@example.invalid%'"),'0');
        await goto(staff,'Admin');
        const contactEnquiry = staff.locator('article').filter({hasText:'QA Contact'});
        await contactEnquiry.locator('summary').click();
        assert.match(await contactEnquiry.innerText(),/Questions about Umrah dates/);
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'4');
        assert.equal(sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('customers','customer_leads')"),'0');
        sql('DELETE FROM login_attempts');
        const visa=pageURL('Get a Quote',{service:'Visa Assistance'});
        const hotel=pageURL('Get a Quote',{service:'Hotels'});
        await goto(guest,'Get a Quote',{service:'Visa Assistance'});
        for (const size of sizes) await view(guest,size);
        const enquiry=guest.locator('.personal-enquiry-form');
        const data=await enquiry.evaluate(el=>Object.fromEntries(new FormData(el)));
        Object.assign(data,{name:'Private QA',email:'secure@example.invalid',phone:'0000000000',
            country:'UK',destination:'Madinah',message:'Private test details',consent:'1'});
        const post=(url,body)=>guest.request.post(url,{form:body,maxRedirects:0});
        assert.equal((await post(hotel,data)).status(),403);
        assert.equal((await post(visa,{...data,status:'Completed'})).status(),403);
        assert.equal((await post(visa,{...data,action:'contact'})).status(),403);
        assert.equal((await post(visa,{...data,'message[]':'invalid'})).status(),400);
        assert.equal((await guest.request.post(visa,{data:{}})).status(),415);
        assert.equal((await guest.request.put(visa)).status(),405);
        assert.equal((await post(site,data)).status(),405);
        assert.equal((await p.request.post(pageURL('B2B Travel Agents'),{form})).status(),403);
        assert.equal((await p.request.post(url,{form:{...form,package:'2'}})).status(),403);
        assert.equal((await guest.request.get(pageURL('Get a Quote',{service:'Unknown'}))).status(),404);
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'4');
        assert.equal((await post(visa,data)).status(),303);
        assert.equal((await post(visa,data)).status(),303);
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'5');
        assert.equal(sql("SELECT COUNT(*) FROM leads WHERE name='' AND email='' AND phone='' AND details LIKE 'private:v1:%'"),'5');
        await goto(staff,'Admin');
        const latest=staff.locator('article').first();
        assert.match(await latest.textContent(),/Private QA/);
        assert.match(await latest.textContent(),/Visa Assistance/);
        assert.match(await latest.textContent(),/Private test details/);
        writeFileSync(file,config(false).replace(enquiryKey,''));
        for (const route of [visa,pageURL('Contact Us'),pageURL('Get a Quote')]) {
            assert.equal((await guest.request.get(route)).status(),503);
        }
        assert.equal((await post(visa,data)).status(),503);
        assert.equal((await guest.request.get(site+'ready.php')).status(),503);
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'5');
        writeFileSync(file,config(false));
        sql('DELETE FROM login_attempts');
        console.log('Encrypted forms, service binding, input rejection, missing-key handling and private readback passed');
        await submit(staff,'button[value=delete]');
        assert.equal(sql('SELECT COUNT(*) FROM packages'),'0');
        assert.equal(sql('SELECT COUNT(*) FROM package_options'),'0');
        await submit(staff,'button[value=logout]');
        assert.equal(await staff.locator('form.auth').count(),1);
        console.log('All route layouts checked at six sizes, contact, B2B and JavaScript-free submissions passed');
        for (let n=1;n<=7;n++) {
            sql("INSERT INTO packages (title,category,airport,nights,price,details) VALUES ('QA-"+n+"','Family','Manchester',1,1,'QA')");
            if(n===2||n===7) await checkCarousel(b,n);
        }
        await Promise.all([staff.close(),p.close(),guest.close(),plain.close()]);
        const fresh = await newPage(b,{defaultAnimationPreference:true});
        await goto(fresh,'Home');
        const savedMotion = fresh.getByLabel('Animations', {exact:true});
        assert.equal(await savedMotion.inputValue(),'on');
        assert.equal(await fresh.locator('html').getAttribute('data-motion'),'on');
        await savedMotion.selectOption('system');
        await fresh.reload();
        assert.equal(await savedMotion.inputValue(),'system');
        assert.equal(await fresh.locator('html').getAttribute('data-motion'),'off');
        await fresh.close();
        const motion=await newPage(b,{reducedMotion:'no-preference',viewport:{width:1440,height:920}});
        await goto(motion,'Home');
        await motion.waitForFunction(()=>document.documentElement.classList.contains('lenis'));
        assert.equal(await motion.locator('.watch,#tour,.playback').count(),0);
        await motion.waitForTimeout(950);
        await motion.screenshot({path:out+'phase1-desktop.png'});
        await motion.evaluate(()=>window.scrollTo(0,310));
        await motion.waitForTimeout(250);
        const layers = await motion.evaluate(()=>['.hero-sky','.scenery picture','.hero-arch'].map(selector=>{
            const matrix = new DOMMatrixReadOnly(getComputedStyle(document.querySelector(selector)).transform);
            return [matrix.m41,matrix.m42,matrix.a,matrix.d];
        }));
        assert(layers[2][0]<0 && layers[0][1]>0 && layers[1][1]>layers[0][1]);
        assert(layers.every(layer=>layer[2]===1&&layer[3]===1));
        await motion.locator('.carousel').scrollIntoViewIfNeeded();
        await motion.mouse.move(5,5);
        const x=()=>motion.locator('.track').evaluate(el=>el.style.transform);
        const stationary=await x();
        await motion.waitForTimeout(900);
        assert.equal(await x(),stationary);
        await motion.click('.carousel .next');
        await motion.waitForTimeout(550);
        assert.notEqual(await x(),stationary);
        await motion.click('.carousel .previous');
        await motion.waitForTimeout(550);
        await motion.emulateMedia({reducedMotion:'reduce'});
        await motion.waitForFunction(()=>!document.documentElement.classList.contains('lenis') && !ScrollTrigger.getAll().length);
        const rest=await x();
        await motion.waitForTimeout(200);
        assert.equal(await x(),rest);
        const animationPreference = motion.getByLabel('Animations', {exact:true});
        await animationPreference.selectOption('on');
        await motion.waitForFunction(()=>document.documentElement.dataset.motion==='on' &&
            document.documentElement.classList.contains('lenis'));
        await animationPreference.selectOption('off');
        await motion.waitForFunction(()=>document.documentElement.dataset.motion==='off' &&
            !document.documentElement.classList.contains('lenis'));
        await animationPreference.selectOption('system');
        await motion.emulateMedia({reducedMotion:'no-preference'});
        await motion.waitForFunction(()=>document.documentElement.classList.contains('lenis'));
        const explore = motion.getByRole('link',{name:'Explore Packages',exact:true});
        await explore.hover();
        await motion.waitForFunction(()=>{
            const arrow = document.querySelector('.hero-explore__arrow--copy');
            return new DOMMatrixReadOnly(getComputedStyle(arrow).transform).isIdentity;
        });
        await explore.click();
        await motion.waitForURL('**page=Umrah+Packages');
        assert(await motion.getByRole('heading',{name:'Umrah Packages',exact:true}).isVisible());
        await goto(motion,'Home');
        await motion.getByRole('navigation',{name:'Main navigation'}).getByRole('link',{name:'Contact',exact:true}).click();
        await motion.waitForURL('**page=Contact+Us#contact-message');
        await motion.waitForFunction(()=>scrollY > 0 && document.querySelector('#message-title').getBoundingClientRect().top < innerHeight);
        await goto(motion,'Home');
        await motion.setViewportSize({width:390,height:844});
        await motion.waitForFunction(()=>!document.documentElement.classList.contains('lenis'));
        console.log('Layered motion, manual carousel, live reduced-motion and breakpoint changes passed');
        await motion.close();

        sql('DELETE FROM packages');
        writeFileSync(file,config(true));
        const catalog = await newPage(b,{hasTouch:true,isMobile:true});
        await goto(catalog,'Home');
        assert.match(await catalog.title(),/Axxis Travel/);
        await catalog.screenshot({path:out+'phase1-mobile.png'});
        const homeContact = catalog.locator('.hero-contact-actions');
        assert.equal(await homeContact.getByRole('link',{name:'WhatsApp unavailable'}).getAttribute('aria-disabled'),'true');
        await homeContact.getByRole('link',{name:'Contact Us'}).tap();
        await catalog.waitForURL('**page=Contact+Us#contact-message');
        await catalog.waitForFunction(()=>scrollY > 0 && document.querySelector('#message-title').getBoundingClientRect().top < innerHeight);
        await goto(catalog,'Home');
        await catalog.getByRole('link',{name:'Explore Packages',exact:true}).tap();
        await catalog.waitForURL('**page=Umrah+Packages');
        assert(await catalog.getByRole('heading',{name:'Umrah Packages',exact:true}).isVisible());
        await goto(catalog,'Home');
        assert.equal(await catalog.locator('.track > .package-tile:not([aria-hidden]) .sample-badge').count(),4);
        assert.equal(await catalog.locator('.track > .package-tile:not([aria-hidden]) .package-whatsapp.is-unavailable').count(),4);
        assert.equal(await catalog.locator('a.package-whatsapp').count(),0);
        writeFileSync(file,config(true,'https://example.invalid/not-whatsapp'));
        await goto(catalog,'Umrah Packages');
        assert.equal(await catalog.locator('a.package-whatsapp').count(),0);
        const testWhatsapp = 'https://wa.me/12025550101';
        writeFileSync(file,config(true,testWhatsapp));
        const desktop=await newPage(b,{reducedMotion:'no-preference',viewport:{width:1366,height:900}});
        await goto(desktop,'Umrah Packages');
        await desktop.waitForTimeout(800);
        const firstCard=desktop.locator('.results .package-card').first();
        await firstCard.hover();
        await desktop.waitForTimeout(530);
        const hover=await firstCard.evaluate(el=>[
            getComputedStyle(el).translate,
            new DOMMatrixReadOnly(getComputedStyle(el.querySelector('img')).transform).a,
            getComputedStyle(el.querySelector('.round')).backgroundColor
        ]);
        assert.deepEqual(hover,['0px -4px',1.1,'rgb(113, 9, 26)']);
        const action=desktop.locator('.results .whatsapp-action').first();
        assert.match(await action.locator('.whatsapp-glyph-default').getAttribute('src'),/Glyph_Green_RGB/);
        await action.hover();
        assert(await action.locator('.whatsapp-glyph-white').isVisible());
        await desktop.mouse.move(0,0);
        await desktop.evaluate(()=>scrollTo(0,420));
        await desktop.waitForTimeout(100);
        const beforeSort=await desktop.evaluate(()=>[scrollY,performance.timeOrigin]);
        await desktop.selectOption('[name=sort]','price-desc');
        await desktop.waitForURL(/sort=price-desc/);
        await desktop.waitForTimeout(450);
        assert.deepEqual(await desktop.evaluate(()=>[scrollY,performance.timeOrigin]),beforeSort);
        assert.equal(await desktop.locator('.catalog-results-content').evaluate(el=>getComputedStyle(el).opacity),'1');
        await desktop.goBack();
        await desktop.waitForFunction(()=>document.querySelector('[name=sort]').value==='');
        await desktop.waitForTimeout(450);
        await desktop.screenshot({path:out+'phase1-catalog.png'});

        const search = desktop.getByRole('searchbox');
        await search.fill('Economy');
        await search.press('Enter');
        await desktop.waitForURL(url=>url.searchParams.get('q')==='Economy');
        const economyTitles = await desktop.locator('.results .package-card strong').allTextContents();
        let releaseBackRequest;
        const holdBackRequest = new Promise(resolve=>{ releaseBackRequest = resolve; });
        let markBackStarted;
        const backStarted = new Promise(resolve=>{ markBackStarted = resolve; });
        await desktop.route(pageURL('Umrah Packages'), async route=>{
            markBackStarted();
            await holdBackRequest;
            await route.continue().catch(()=>{});
        });
        await desktop.evaluate(()=>history.back());
        try {
            await Promise.race([
                backStarted,
                desktop.waitForTimeout(5000).then(()=>{throw new Error('Expected a catalogue fetch after Back');})
            ]);
            await desktop.locator('.catalog-loading').waitFor({state:'visible'});
            await desktop.evaluate(()=>history.forward());
            await desktop.waitForURL(url=>url.searchParams.get('q')==='Economy');
        } finally {
            releaseBackRequest();
        }
        await desktop.waitForFunction(()=>!document.querySelector('.catalog-results-content').hasAttribute('aria-busy'));
        assert.equal(await desktop.locator('.catalog-loading').isVisible(),false);
        assert.deepEqual(await desktop.locator('.results .package-card strong').allTextContents(),economyTitles);
        await desktop.close();
        await goto(catalog,'Home');
        assert.equal(await catalog.locator('.track > .package-tile:not([aria-hidden]) a.package-whatsapp').count(),4);
        assert(await catalog.locator('.track > [aria-hidden] a').evaluateAll(links=>links.every(link=>link.tabIndex===-1)));
        await catalog.route(testWhatsapp, route=>route.fulfill({contentType:'text/plain',body:'WhatsApp destination test'}));
        const homeChat = homeContact.getByRole('link',{name:'Chat on WhatsApp'});
        assert.equal(await homeChat.getAttribute('href'),testWhatsapp);
        await homeChat.tap();
        await catalog.waitForURL(testWhatsapp);
        await goto(catalog,'Umrah Packages');
        const chat = catalog.locator('.results > .package-tile').first().getByRole('link',{name:'Chat on WhatsApp'});
        assert.equal(await chat.getAttribute('href'),testWhatsapp);
        const touch=await catalog.context().newCDPSession(catalog);
        const box=await chat.boundingBox();
        await touch.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:box.x+20,y:box.y+20}]});
        assert(await chat.locator('.whatsapp-glyph-white').isVisible());
        await touch.send('Input.dispatchTouchEvent',{type:'touchCancel',touchPoints:[]});
        await touch.detach();
        await chat.tap();
        await catalog.waitForURL(testWhatsapp);
        await goto(catalog,'Package',{id:'sample-airport-1'});
        assert.equal(await catalog.locator('.package-detail-actions a.package-whatsapp').getAttribute('href'),testWhatsapp);
        await goto(catalog,'Home');
        await view(catalog,[320,667]);
        const overview = catalog.locator('#package-overview');
        assert(await overview.evaluate(el=>el.previousElementSibling.id==='packages' && el.nextElementSibling.id==='destinations'));
        assert.equal(await overview.locator('.package-overview-inclusions li').count(),4);
        const starsLinks = overview.getByRole('navigation',{name:'Browse packages by hotel class'});
        for (const stars of [3,4,5]) {
            assert.match(await starsLinks.getByRole('link',{name:stars+'-star'}).getAttribute('href'),new RegExp('stars='+stars+'$'));
        }
        await starsLinks.getByRole('link',{name:'4-star'}).tap();
        await catalog.waitForURL('**stars=4');
        const ratingLabels = await catalog.locator('.results .hotel-stars').allTextContents();
        assert.equal(ratingLabels.length,8);
        assert(ratingLabels.every(label=>label.includes('4-star hotel')));
        await goto(catalog,'Home');
        await catalog.getByRole('button',{name:'Menu',exact:true}).tap();
        await catalog.locator('.navigation summary').first().tap();
        await catalog.locator('.navigation').getByRole('link',{name:'Umrah By Airport',exact:true}).tap();
        await catalog.waitForURL('**page=Umrah+By+Airport');
        await layout(catalog);
        const trigger = catalog.getByRole('button',{name:'Search & filters'});
        const sheet = catalog.getByRole('dialog',{name:'Search & filters'});
        assert(await trigger.isVisible());
        assert.equal(await catalog.locator('#package-name').isVisible(),false);
        await trigger.tap();
        assert(await sheet.isVisible());
        assert(await catalog.locator('.catalog-filters [name=airport]').isVisible());
        assert(await sheet.evaluate(dialog=>{
            const scrollArea = dialog.querySelector('.catalog-search-fields');
            const action = dialog.querySelector('.catalog-search-actions button').getBoundingClientRect();
            return scrollArea.scrollHeight > scrollArea.clientHeight && action.bottom <= innerHeight;
        }));
        await catalog.keyboard.press('Escape');
        assert.equal(await sheet.isVisible(),false);
        assert(await trigger.evaluate(button=>button===document.activeElement));
        await trigger.tap();
        await catalog.setViewportSize({width:1024,height:768});
        await catalog.waitForFunction(()=>!document.querySelector('#catalog-search-dialog').open);
        assert(await catalog.locator('#package-name').isVisible());
        assert.equal(await trigger.isVisible(),false);
        for (const [width, columns] of [[1024,2],[1366,2],[768,2],[320,1]]) {
            await view(catalog,[width,768]);
            const results = catalog.locator('.catalog-layout .results');
            assert.equal(await results.evaluate(grid=>getComputedStyle(grid).gridTemplateColumns.split(' ').length),columns);
            assert.equal(await trigger.isVisible(),width<1000);
            if (width>=1000) {
                const sidebar = await catalog.locator('.catalog-search-slot').boundingBox();
                const cards = await results.boundingBox();
                assert(sidebar.x+sidebar.width<cards.x);
            }
        }
        await view(catalog,[320,667]);
        const groups = {'Umrah Packages':77,'Umrah By Airport':20,'Ramadan Umrah Packages':16,'Family Umrah Packages':22,'Umrah and Holiday':19};
        for (const [name,count] of Object.entries(groups)) {
            await goto(catalog,name);
            assert.equal(await catalog.locator('.catalog-count').textContent(),'Showing 1–8 of '+count+' packages');
            assert.equal(await catalog.locator('#package-results .sample-badge').count(),8);
            await goto(catalog,name,{pg:Math.ceil(count/8)});
            assert.equal(await catalog.locator('#package-results .package-card').count(),(count-1)%8+1);
        }
        await goto(catalog,'Umrah Packages');
        const photos = await catalog.locator('#package-results .package-card img').evaluateAll(images=>images.map(image=>image.getAttribute('src')));
        assert.equal(new Set(photos).size,8);
        await trigger.tap();
        await catalog.locator('#package-name').fill('eCoNoMy UmRaH');
        for (const [name,value] of [['stars','3'],['nights','7'],['party','2']]) {
            await catalog.locator('label:has(input[name='+name+'][value="'+value+'"])').tap();
        }
        await catalog.locator('[name=min_price]').fill('600');
        await catalog.locator('[name=budget]').fill('660');
        const catalogTimeOrigin = await catalog.evaluate(()=>performance.timeOrigin);
        await submit(catalog,'.catalog-search-actions button');
        assert.equal(await catalog.evaluate(()=>performance.timeOrigin),catalogTimeOrigin);
        assert.equal(await sheet.isVisible(),false);
        assert.equal(await catalog.locator('.results .package-card').count(),1);
        const matching = await catalog.locator('.results .package-card').innerText();
        assert.match(matching,/Economy Umrah/);
        assert.match(matching,/3-star hotel/);
        assert.match(matching,/7 nights/);
        assert.match(matching,/Couple/);
        assert.match(matching,/£629/);
        await catalog.locator('.results .package-card').tap();
        assert.match(await catalog.locator('.detail').innerText(),/3-star hotel/);
        await catalog.getByRole('link',{name:'Back to packages'}).tap();
        assert.match(await trigger.innerText(),/6 active/);
        await trigger.tap();
        assert.equal(await catalog.locator('#package-name').inputValue(),'eCoNoMy UmRaH');
        await sheet.getByRole('button',{name:'Close search and filters'}).tap();
        await goto(catalog,'Umrah Packages',{sort:'price-desc'});
        const prices = await catalog.locator('.results .card-bottom b').allTextContents();
        const numericPrices = prices.map(price=>Number(price.replace(/[^0-9.]/g,'')));
        assert.deepEqual(numericPrices,[...numericPrices].sort((a,b)=>b-a));
        await goto(catalog,'Umrah Packages',{min_price:900,budget:600});
        assert.match(await catalog.locator('#package-results').innerText(),/Enter a minimum price/);
        const trip = {date:chosenTravelDate,destination:'Madinah',adults:'3'};
        await goto(catalog,'Umrah Packages',{...trip,q:'no such package'});
        await catalog.getByRole('link',{name:'Clear filters',exact:true}).tap();
        await catalog.waitForURL(url=>!url.searchParams.has('q'));
        for (const [key,value] of Object.entries(trip)) assert.equal(new URL(catalog.url()).searchParams.get(key),value);
        assert.match(await catalog.locator('.catalog-preferences').innerText(),/Madinah.*3 pilgrims/);
        await goto(catalog,'Umrah By Airport');
        await catalog.locator('.catalog-airports').getByRole('link',{name:'Manchester'}).tap();
        await catalog.waitForURL('**airport=Manchester#package-results');
        assert.equal(await catalog.locator('.catalog-count').textContent(),'Showing 1–3 of 3 packages');
        await goto(catalog,'Family Umrah Packages');
        await catalog.getByRole('link',{name:'Next'}).tap();
        await catalog.waitForURL('**pg=2#package-results');
        await catalog.locator('#package-results .package-card').first().tap();
        await catalog.waitForSelector('.detail');
        await catalog.getByRole('link',{name:'Back to packages'}).tap();
        await catalog.waitForURL('**pg=2#package-results');
        await catalog.locator('#package-results .package-card').first().tap();
        await catalog.getByRole('link',{name:'Request a tailored quote'}).tap();
        await catalog.waitForSelector('.quote');
        assert.match(await catalog.locator('.catalog-note').innerText(),/Sample itinerary/);
        assert.match(await catalog.locator('.quote [name=package]').inputValue(),/^sample-family-/);
        assert.notEqual(await catalog.locator('.quote [name=makkah]').inputValue(),'');
        await fillQuote(catalog);
        await submit(catalog,'.quote button');
        assert.match(await catalog.locator('.notice').innerText(),/Enquiry received/);
        assert.equal(sql("SELECT COUNT(*) FROM leads WHERE details NOT LIKE 'private:v1:%'"),'0');
        const reviewer=await newPage(b);
        await goto(reviewer,'Admin');
        await reviewer.fill('[name=password]',adminPassword);
        await submit(reviewer,'form.auth button');
        assert.match(await reviewer.locator('article').first().textContent(),/Sample itinerary/);
        await reviewer.close();
        await goto(catalog,'Umrah Packages',{budget:100});
        assert.equal(await catalog.locator('#package-results .package-card').count(),0);
        await goto(catalog,'Contact Us');
        const spam=await catalog.locator('#contact-message').evaluate(el=>Object.fromEntries(new FormData(el)));
        let limited;
        for (let attempt=0;attempt<13;attempt++) {
            limited=await catalog.request.post(pageURL('Contact Us'),{form:{...spam,company_website:'bot'}});
            if (limited.status()===429) break;
            assert.equal(limited.status(),403);
        }
        assert.equal(limited.status(),429);
        assert.equal(limited.headers()['retry-after'],'600');
        await catalog.close();
        console.log('Axxis Travel mobile navigation, 77 samples, pagination, airport filters and quote submission passed');
        assert.deepEqual(problems,[]);
    } finally {
        await b?.close();
        proxy?.close();
        server?.kill();
        sql('DROP DATABASE '+db,false);
        rmSync(temp,{recursive:true,force:true});
    }
}
run().catch(err=>{ console.error(err);console.error(problems.slice(0,8));process.exitCode=1; });
