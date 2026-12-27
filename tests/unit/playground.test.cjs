const test = require('node:test');
const assert = require('node:assert/strict');
const { createHash, webcrypto } = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const parser = require('../../public/assets/js/playground-parser.js');

const header = 'timestamp,account,ip_address,action,status';
const good = header + '\n2026-11-07 02:14:05,qa,192.0.2.10,login_failed,failed';
test('hash exactly matches pasted text, including final newline and spaces', async () => {
    for (const text of [good, good+'\n', ' '+good+' ']) {
        assert.equal(await parser.hash(text,webcrypto),createHash('sha256').update(text).digest('hex'));
    }
    assert.notEqual(await parser.hash(good,webcrypto),await parser.hash(good+'\n',webcrypto));
});
test('valid CSV, exact time, count, entities, threat flag', () => {
    const result = parser.parse(good);
    assert.equal(result.events.length,1);
    assert.equal(result.events[0].start,'2026-11-07T02:14:05.000Z');
    assert.equal(result.events[0].line,2);
    assert.equal(result.entityCount,2);
    assert.equal(result.threatCount,1);
    assert.deepEqual(result.errors,[]);
});
test('empty, header-only and garbage produce no events and explicit errors', () => {
    for (const input of ['',header,'random\ntext','\n  ']) {
        const r=parser.parse(input);
        assert.equal(r.events.length,0);
        assert.ok(r.errors.length);
    }
});
test('invalid date, impossible calendar date, missing date, invalid zone', () => {
    for (const date of ['not-a-date','2026-02-30 02:00:00','','2026-01-01T10:20:30+99:00']) {
        const r=parser.parse(header+'\n'+date+',qa,192.0.2.10,login_success,success');
        assert.equal(r.events.length,0);assert.equal(r.errors[0].line,2);
    }
});
test('quoted comma, escaped quote and mixed malformed rows', () => {
    const r=parser.parse(good+'\n2026-11-07 02:14:05,"Doe, ""Jane""",192.0.2.1,login_success,success\nbroken');
    assert.equal(r.events.length,2);
    assert.equal(r.events[1].account,'Doe, "Jane"');
    assert.equal(r.errors[0].line,4);
});
test('JSON and yearless syslog validation', () => {
    const input=JSON.stringify([{timestamp:'2026-11-07T02:14:05+05:30',account:'qa',action:'login_success'}]);
    assert.equal(parser.parse(input).events[0].start,'2026-11-06T20:44:05.000Z');
    const ssh='Nov 07 02:14:05 web01 sshd[42]: Failed password for qa from 192.0.2.1 port 12345 ssh2';
    assert.equal(parser.parse(ssh).events.length,0);
    assert.equal(parser.parse(ssh,{year:2026}).events[0].start,'2026-11-07T02:14:05.000Z');
});
test('every exact SIEM guide sample parses all records into the expected swimlane', () => {
    const code=fs.readFileSync(path.join(__dirname,'../../app/Controllers/LandingController.php'),'utf8');
    const samples=[...code.matchAll(/'sample_snippet'\s*=>\s*"((?:\\.|[^"\\])*)"/g)].map(m=>JSON.parse('"'+m[1]+'"'));
    assert.equal(samples.length,4);
    const expected=[[5,'AUTH',4],[3,'NETWORK',1],[4,'AUTH',3],[3,'SYSTEM',2]];
    samples.forEach((sample,i)=>{
        const r=parser.parse(sample),[count,group,threats]=expected[i];
        assert.deepEqual(r.errors,[], 'guide '+i+': '+JSON.stringify(r.errors));
        assert.equal(r.events.length,count);
        assert.ok(r.events.every(e=>e.group===group));
        assert.equal(r.threatCount,threats);
        assert.ok(r.events.every(e=>e.start.startsWith('2026-11-07')));
    });
});

test('fractional SSH, NDJSON physical references, and strict field types', () => {
    const ssh='2026-11-07T04:00:05.125Z web sshd[1]: Failed password for qa from 2001:db8::1 port 22';
    assert.equal(parser.parse(ssh).events[0]?.start,'2026-11-07T04:00:05.125Z');
    const row = {timestamp:'2026-11-07T04:00:05Z',action:'read'};
    const json = JSON.stringify(row);
    assert.deepEqual(parser.parse(json+'\n\n'+json).events.map(e=>e.line),[1,3]);
    for (const extra of [{action:['read']},{timestamp:'2026-11-07T04:00:05+14:30'},{bytes_sent:'1.2',src_ip:'192.0.2.3'}]) {
        assert.equal(parser.parse(JSON.stringify({...row,...extra})).events.length,0);
    }
    assert.equal(parser.parse(JSON.stringify({...row,eventid:'1102'})).events[0].action,'audit_log_cleared');
});
