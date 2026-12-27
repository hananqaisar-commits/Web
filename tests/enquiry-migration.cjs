// Only use the socket of a disposable test instance.
const {execFileSync,spawnSync} = require('node:child_process');
const {mkdtempSync,readFileSync,writeFileSync,rmSync} = require('node:fs');
const {randomBytes} = require('node:crypto');
const {tmpdir} = require('node:os');
const {join,isAbsolute} = require('node:path');
const assert = require('node:assert/strict');
const socket = process.env.UMRAH_TEST_SOCKET;
assert(socket && isAbsolute(socket));
const db='axxis_migration_'+randomBytes(6).toString('hex');
const dir=mkdtempSync(join(tmpdir(),'axxis-migration-'));
const file=join(dir,'config.php');
const sql=(input,selected=true)=>execFileSync('mysql',['--no-defaults','--socket='+socket,'-uroot','-BN',...(selected?[db]:[])],{input,encoding:'utf8'}).trim();
const key=randomBytes(32).toString('hex');
function run(apply=false,secret=key) {
    writeFileSync(file, `<?php return ['dsn'=>'mysql:unix_socket=${socket};dbname=${db};charset=utf8mb4',
        'user'=>'root','password'=>'','personal_enquiry_key'=>'${secret}'];`,{mode:0o600});
    return spawnSync(process.env.PHP_BIN||'php',['axxis-travel/app/encrypt-existing.php',...(apply?['--apply']:[])],
        {env:{...process.env,UMRAH_CONFIG:file},encoding:'utf8'});
}
sql('CREATE DATABASE '+db,false);
try {
    sql(readFileSync('axxis-travel/schema.sql','utf8'));
    sql(`INSERT INTO leads (ref,name,email,phone,details) VALUES
        ('first','QA','user@example.invalid',NULL,'Plain text'),
        ('second','QA','user@example.invalid','00000000','{"source":"Contact Us","message":"Test"}')`);
    assert.equal(run().stdout.trim(),'Pending enquiries: 2');
    assert.equal(sql("SELECT COUNT(*) FROM leads WHERE name='QA'"),'2');
    assert.equal(run(true).stdout.trim(),'Encrypted enquiries: 2');
    assert.equal(sql("SELECT COUNT(*) FROM leads WHERE name='' AND email='' AND phone='' AND details LIKE 'private:v1:%'"),'2');
    assert.equal(run(true).stdout.trim(),'Encrypted enquiries: 0');
    // A later unreadable record must roll back changes to earlier rows.
    sql("UPDATE leads SET name='QA',details='Older message' WHERE ref='first'");
    assert.equal(run(true,randomBytes(32).toString('hex')).status,1);
    assert.equal(sql("SELECT details FROM leads WHERE ref='first'"),'Older message');
    assert.equal(run(true).stdout.trim(),'Encrypted enquiries: 1');
    console.log('Migration dry run, encrypted readback, repeat run and rollback passed.');
} finally {
    sql('DROP DATABASE '+db,false);
    rmSync(dir,{recursive:true,force:true});
}
