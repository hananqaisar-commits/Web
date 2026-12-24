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
const site = 'http://127.0.0.1:18753/';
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
            if (r.width && (r.left < -1 || r.right > clientWidth+1)) errors.push(el.outerHTML.slice(0,65));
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
    const p=await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce',...opts});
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
    assert.equal(await p.locator('.track > a:not([aria-hidden])').count(),count||3);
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
    let b, server;
    sql('CREATE DATABASE '+db,false);
    try {
        sql(readFileSync('axxis-travel/schema.sql','utf8'));
        const hash=execFileSync(php,['-r','echo password_hash(trim(stream_get_contents(STDIN)),PASSWORD_DEFAULT);'],{input:adminPassword,encoding:'utf8'});
        const file=path.join(temp,'config.php');
        writeFileSync(file,"<?php return ['dsn'=>'mysql:unix_socket="+socket+";dbname="+db+";charset=utf8mb4','user'=>'root','password'=>'','admin_hash'=>'"+hash+"'];");
        server=spawn(php,['-d','session.save_path='+temp,'-S','127.0.0.1:18753','-t','axxis-travel'],{
            env:{...process.env,UMRAH_CONFIG:file},stdio:['ignore','ignore','pipe']});
        server.stderr.on('data',data=>{if (/Fatal error|Warning:|Uncaught|request failed/.test(data)) problems.push(String(data))});
        b=await chromium.launch({executablePath:process.env.CHROMIUM_BIN||undefined});
        assert.equal((await fetch(site+'ready.php')).status,200);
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
        await staff.fill('[name=details]','<QA> & '+ 'D'.repeat(380));
        await submit(staff,'button[value=package]');
        assert.equal(sql('SELECT COUNT(*) FROM packages'),'1');
        await checkCarousel(b,1);
        const p=await newPage(b,{hasTouch:true});
        await goto(p,'Home');
        await p.locator('.menu-switch').tap();
        await p.locator('.navigation summary').first().tap();
        await p.locator('.navigation details a').first().tap();
        await p.waitForURL('**page=Umrah+Packages');
        await goto(p,'Register');
        await p.fill('[name=name]','QA');
        await p.fill('[name=email]','journey@example.invalid');
        await p.fill('[name=password]',adminPassword);
        await submit(p,'form.auth button');
        assert.equal(await p.locator('h1').innerText(),'My Booking');
        await submit(p,'button[value=logout]');
        await goto(p,'Login');
        await p.fill('[name=email]','journey@example.invalid');
        await p.fill('[name=password]',adminPassword);
        await submit(p,'form.auth button');
        await goto(p,'Home');
        await p.selectOption('[name=airport]','Manchester');
        await p.selectOption('[name=destination]','Madinah');
        await p.selectOption('[name=adults]','3');
        await p.fill('[name=date]','2099-06-04');
        await p.evaluate(()=>scrollTo(0,1000));
        await p.waitForSelector('.booking.sticky');
        if (!(await p.isVisible('#search'))) await p.locator('.booking-toggle').tap();
        assert(await p.isVisible('#search'));
        assert.equal(await p.inputValue('[name=adults]'),'3');
        await submit(p,'#search button');
        await p.selectOption('[name=category]','Ramadan');
        await p.fill('[name=budget]','120');
        await submit(p,'.filters button');
        assert.equal(await p.locator('.results .package-card').count(),1);
        await p.locator('.results .package-card').tap();
        await p.waitForSelector('.detail');
        for(const size of sizes) await view(p,size);
        await p.locator('.detail .btn').click();
        await p.waitForSelector('.quote');
        for (const [key,val] of Object.entries({airport:'Manchester',destination:'Madinah',adults:'3',budget:'120',date:'2099-06-04',package:'1'})) {
            assert.equal(await p.inputValue('.quote [name='+key+']'),val);
        }
        await fillQuote(p);
        const form=await p.locator('.quote').evaluate(el=>Object.fromEntries(new FormData(el)));
        const url=p.url();
        await submit(p,'.quote button');
        await p.waitForSelector('article.panel');
        assert.equal((await p.request.post(url,{form,maxRedirects:0})).status(),303);
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'1');
        assert.equal((await p.request.post(url,{form:{...form,csrf:'x'}})).status(),403);
        assert.equal(await p.locator('[name=body]').count(),0);
        await goto(staff,'Admin');
        await staff.selectOption('[name=status]','Completed');
        await submit(staff,'button[value=status]');
        await goto(p,'Dashboard');
        await p.waitForSelector('[name=body]');
        // An inert HTML escaping probe in an isolated, discarded database, never a testimonial.
        const marker='<i data-qa="escaping"></i>';
        await p.fill('[name=body]',marker);
        await p.check('[name=consent]');
        await submit(p,'button[value=review]');
        assert.equal(sql('SELECT COUNT(*) FROM reviews'),'1');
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
        console.log('Admin, sign-up, sign-in, search, quote, duplicate, CSRF, dashboard and review moderation passed');
        const guest=await newPage(b);
        const routes=['Home','Umrah Packages','Ramadan Umrah','Umrah Visa','Hotels','Flights','Transportation','Other Travel Services',
            'About Us','Blogs & Umrah Guide','Contact Us','Get a Quote','B2B Travel Agents','Privacy Policy','Terms and Conditions',
            'Booking Conditions','Cancellation and Refund Policy','Cookie Policy','Complaints Policy','Login','Register','Admin'];
        for(const name of routes){
            await goto(guest,name);
            for(const size of sizes) await view(guest,size);
        }
        for(const [page,name] of [[staff,'Admin'],[p,'Dashboard']]){
            await goto(page,name);
            for(const size of sizes) await view(page,size);
        }
        await goto(guest,'Dashboard');
        assert(guest.url().includes('page=Login'));
        await goto(guest,'Umrah Packages',{budget:10});
        assert.equal(await guest.locator('.results a').count(),0);
        for (const name of ['Contact Us','B2B Travel Agents']){
            await goto(guest,name);
            await fillQuote(guest);
            await submit(guest,'.quote button');
            assert.match(await guest.locator('.notice').innerText(),/received/);
        }
        const plain=await newPage(b,{javaScriptEnabled:false});
        await goto(plain,'Get a Quote');
        await fillQuote(plain);
        await submit(plain,'.quote button');
        assert.equal(sql('SELECT COUNT(*) FROM leads'),'4');
        assert.equal(sql('SELECT COUNT(*) FROM customer_leads'),'1');
        await submit(staff,'button[value=delete]');
        assert.equal(sql('SELECT COUNT(*) FROM packages'),'0');
        console.log('All route layouts checked at six sizes, contact, B2B and JavaScript-free submissions passed');
        for (let n=1;n<=7;n++) {
            sql("INSERT INTO packages (title,category,airport,nights,price,details) VALUES ('QA-"+n+"','Family','Manchester',1,1,'QA')");
            if(n===2||n===7) await checkCarousel(b,n);
        }
        await Promise.all([staff.close(),p.close(),guest.close(),plain.close()]);
        const motion=await newPage(b,{reducedMotion:'no-preference',viewport:{width:1440,height:920}});
        await goto(motion,'Home');
        await motion.waitForFunction(()=>document.documentElement.classList.contains('lenis'));
        await motion.click('.watch');
        await motion.click('#tour .next');
        await motion.waitForTimeout(350);
        assert.equal(await motion.evaluate(()=>window.scrollY),0,'The tour must not scroll the underlying page');
        await motion.keyboard.press('Escape');
        await motion.click('.hero-actions .btn');
        await motion.waitForFunction(()=>{
            const rect=document.querySelector('.carousel').getBoundingClientRect();
            return rect.top>=0 && rect.bottom<=innerHeight;
        });
        await motion.mouse.move(5,5);
        const x=()=>motion.locator('.track').evaluate(el=>el.style.transform);
        const running=await x();
        await motion.waitForFunction(initial=>document.querySelector('.track').style.transform!==initial,running);
        assert.notEqual(await x(),running);
        await motion.locator('.window').hover();
        const stopped=await x();
        await motion.waitForTimeout(300);
        assert.equal(await x(),stopped);
        await motion.mouse.move(5,5);
        await motion.waitForFunction(initial=>document.querySelector('.track').style.transform!==initial,stopped);
        await motion.click('.playback');
        const paused=await x();
        await motion.mouse.move(5,5);
        await motion.waitForTimeout(300);
        assert.equal(await x(),paused);
        await motion.click('.playback');
        await motion.mouse.move(5,5);
        await motion.emulateMedia({reducedMotion:'reduce'});
        await motion.waitForFunction(()=>!document.documentElement.classList.contains('lenis') && !ScrollTrigger.getAll().length);
        const rest=await x();
        await motion.waitForTimeout(200);
        assert.equal(await x(),rest);
        await motion.emulateMedia({reducedMotion:'no-preference'});
        await motion.waitForFunction(()=>document.documentElement.classList.contains('lenis'));
        await motion.setViewportSize({width:390,height:844});
        await motion.waitForFunction(()=>!document.documentElement.classList.contains('lenis'));
        console.log('Autoplay, hover, modal, live reduced-motion and breakpoint changes passed');
        assert.deepEqual(problems,[]);
    } finally {
        await b?.close();
        server?.kill();
        sql('DROP DATABASE '+db,false);
        rmSync(temp,{recursive:true,force:true});
    }
}
run().catch(err=>{ console.error(err);console.error(problems.slice(0,8));process.exitCode=1; });
