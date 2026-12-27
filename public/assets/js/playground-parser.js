/* Client-side deterministic normalization. Never invent timestamps or upload input. */
(function (root, factory) {
    const api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.TraceLabPlayground = api;
})(typeof globalThis === 'object' ? globalThis : this, function () {
    'use strict';
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const clean = v => String(v ?? '').trim();
    function timestamp(value) {
        const m = clean(value).match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2}):(\d{2})(\.\d{1,9})?(Z|[+-]\d{2}:?\d{2})?$/i);
        if (!m) throw Error('Timestamp must have a valid date and time (ISO or YYYY-MM-DD HH:mm:ss).');
        const [y, mo, d, h, min, sec] = m.slice(1, 7).map(Number);
        const leap = y % 4 === 0 && (y % 100 !== 0 || y % 400 === 0);
        if (y < 1000 || mo < 1 || mo > 12 || d < 1 || d > [31,leap?29:28,31,30,31,30,31,31,30,31,30,31][mo-1] || h>23 || min>59 || sec>59) throw Error('Invalid calendar date or time.');
        const zone = (m[8] || 'Z').toUpperCase();
        if (zone !== 'Z' && (+zone.slice(1,3)>14 || (+zone.slice(1,3)===14 && +zone.slice(-2)!==0) || +zone.slice(-2)>59)) throw Error('Invalid timezone offset.');
        const iso = m[1]+'-'+m[2]+'-'+m[3]+'T'+m[4]+':'+m[5]+':'+m[6]+(m[7] ? '.'+m[7].slice(1,4).padEnd(3,'0') : '')+zone;
        const parsed = new Date(iso);
        if (!Number.isFinite(parsed.getTime())) throw Error('Invalid timestamp.');
        return parsed.toISOString();
    }
    // CSV quoting including embedded newlines and doubled quotes; retain physical row start.
    function csvRows(text) {
        const rows=[]; let fields=[], field='', quoted=false, closed=false, line=1, start=1;
        const finishField=()=>{fields.push(field);field='';closed=false;};
        const finishRow=()=>{finishField();if(fields.some(v=>v.trim()!=='')) rows.push({fields,line:start});fields=[];};
        for(let i=0;i<text.length;i++) {
            let c=text[i];
            if(quoted){if(c==='"'){if(text[i+1]==='"'){field+='"';i++;}else{quoted=false;closed=true;}}else{field+=c;if(c==='\n')line++;}continue;}
            if(c==='"' && field===''){quoted=true;continue;}
            if(c===','){finishField();continue;}
            if(c==='\r'||c==='\n'){finishRow();if(c==='\r'&&text[i+1]==='\n')i++;line++;start=line;continue;}
            if(closed){if(/\s/.test(c))continue;throw Error('Line '+line+': unexpected text after quoted field.');}
            if(c==='"')throw Error('Line '+line+': unexpected quote in unquoted field.');
            field+=c;
        }
        if(quoted)throw Error('Line '+start+': unterminated quoted field.');
        finishRow();return rows;
    }
    function makeEvent(row,line,kind) {
        if(!row || typeof row!=='object'||Array.isArray(row))throw Error('Expected an event object.');
        for (const key of ['account','user','username','action','event','event_type','activity','status','ip_address','timestamp','bytes_sent']) {
            if(row[key]!=null && !['string','number'].includes(typeof row[key]))throw Error('Invalid '+key+' field.');
        }
        const ts=timestamp(row.timestamp??row.timestamp_utc??row.receive_time??row.time??row.datetime??row.date??row.eventtime);
        const account=clean(row.account??row.targetusername??row.user??row.username??row.src_user);
        const ip=clean(row.ip_address??row.ipaddress??row.src_ip??row.remote_ip??row.client_ip??row.ip??row.sourceipaddress);
        let action=clean(row.action??row.event??row.event_type??row.activity??row.eventname).toLowerCase();
        let status=clean(row.status??row.result??row.outcome).toLowerCase();
        let group=kind;
        if(row.eventid!==undefined){
            let id=clean(row.eventid);action=({'4624':'login_success','4625':'login_failed','4634':'logout','4647':'logout','4672':'privilege_escalation','1102':'audit_log_cleared'})[id]||'win_event_'+id;
            status=id==='4625'?'failed':id==='4624'?'success':'unknown';group='AUTH';
        }
        if(row.bytes_sent!==undefined && row.src_ip!==undefined){
            const bytes=Number(row.bytes_sent);if(!/^[0-9]{1,20}$/.test(clean(row.bytes_sent))||!Number.isFinite(bytes)||bytes<0)throw Error('Invalid outbound byte count.');
            action=bytes>=100000000?'data_export':'network_traffic';status='observed';group='NETWORK';
        }
        if(!action)throw Error('Missing a recognizable activity/action field.');
        if(!group)group=/login|logout|auth/.test(action)?'AUTH':/firewall|traffic|conn|export|network/.test(action)?'NETWORK':'SYSTEM';
        return {line,start:ts,account,ip,action,status:status||'unknown',group,threat:/fail/.test(status+' '+action)||/privilege|shadow|export/.test(action)};
    }
    function rawRecord(line,year) {
        let m=line.match(/^(\S+)\s+\S+\s+(\S+)\s+\[(\d{2})\/([A-Za-z]{3})\/(\d{4}):(\d{2}:\d{2}:\d{2}) ([+-]\d{4})\]\s+"([A-Z]+)\s+([^\s"]+)[^"]*"\s+(\d{3})\s+\S+/);
        if(m){const month=months.indexOf(m[4])+1;if(!month)throw Error('Invalid web log month.');const status=+m[10];
            return {kind:'SYSTEM',row:{timestamp:m[5]+'-'+String(month).padStart(2,'0')+'-'+m[3]+'T'+m[6]+m[7],account:m[2]==='-'?'':m[2],ip_address:m[1],action:'http_'+m[8].toLowerCase(),status:status>=400?'failed':'success'}};
        }
        m=line.match(/^(\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})?|[A-Za-z]{3}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2})\s+(\S+)\s+[^\s:]+:\s+(.+)$/);
        if(m){let ts=m[1];if(!/^\d{4}-/.test(ts)){if(!/^\d{4}$/.test(String(year||'')))throw Error('This syslog has no year. Set the log year before parsing.');
            const [month,day,time]=ts.split(/\s+/);const mon=months.indexOf(month)+1;if(!mon)throw Error('Invalid syslog month.');ts=year+'-'+String(mon).padStart(2,'0')+'-'+day.padStart(2,'0')+' '+time;}
            const msg=m[3],fail=/failed password|authentication failure|invalid user/i.test(msg),success=/accepted (?:password|publickey)/i.test(msg),acct=msg.match(/(?:for (?:invalid user )?|user=)([\w.-]+)/i),ip=msg.match(/\bfrom\s+([^\s]+)/i);
            return {kind:'AUTH',row:{timestamp:ts,account:acct?.[1]||'',ip_address:ip?.[1]||'',action:fail?'login_failed':success?'login_success':'auth_event',status:fail?'failed':success?'success':'unknown'}};
        }
        return null;
    }
    function parse(text, options={}) {
        const events=[],errors=[];let format='unknown';const original=String(text??'');const trimmed=original.trim();
        const add=(row,line,kind)=>{try{events.push(makeEvent(row,line,kind));}catch(e){errors.push({line,message:e.message});}};
        if(!trimmed)return {events,errors:[{line:1,message:'Paste log data before parsing.'}],format,entityCount:0,threatCount:0};
        try {
            if(/^[\[{]/.test(trimmed)){format='JSON';let data;
                try { data=JSON.parse(trimmed); }
                catch(error) {
                    if(!trimmed.startsWith('{') || !trimmed.includes('\n'))throw error;
                    format='NDJSON';
                    original.split(/\r\n|\n|\r/).forEach((line,i)=>{
                        if(!line.trim())return;
                        try {add(JSON.parse(line),i+1);} catch {errors.push({line:i+1,message:'Invalid JSON line.'});}
                    });
                    data=[];
                }
                let list=Array.isArray(data)?data:Array.isArray(data?.Records)?data.Records:[data];
                list.forEach((r,i)=>{if(r&&r.eventTime){r={...r,timestamp:r.eventTime,action:r.eventName,account:r.userIdentity?.userName||r.userIdentity?.arn,ip_address:r.sourceIPAddress,status:r.errorCode?'failed':'unknown'};}add(r,i+1);});
            } else if(/^\S+\s+\S+\s+\S+\s+\[\d{2}\//.test(trimmed)||/^(?:[A-Za-z]{3}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2}|\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d{1,9})?(?:Z|[+-]\d{2}:?\d{2})?)\s+\S+\s+[^\s:]+:\s+/.test(trimmed)){
                format='syslog / web access';original.split(/\r\n|\n|\r/).forEach((s,i)=>{if(!s.trim())return;try{const r=rawRecord(s.trim(),options.year);if(!r)throw Error('Unrecognized log line.');add(r.row,i+1,r.kind);}catch(e){errors.push({line:i+1,message:e.message});}});
            } else {
                format='CSV';const rows=csvRows(original.replace(/^\uFEFF/,''));if(!rows.length)throw Error('No records found.');const first=rows[0].fields.map(x=>x.trim().toLowerCase());let header,start=1;
                if(/^\d{4}-\d{2}-\d{2}/.test(first[0])&&/^\d{4}$/.test(first[1]||'')&&first.length===8){format='Windows event CSV';header=['timestamp','eventid','targetusername','targetdomainname','logontype','ipaddress','workstationname','status'];start=0;}
                else if(/^\d{4}-\d{2}-\d{2}/.test(first[0])&&/^[\da-f:.]+$/.test(first[1]||'')&&/^[\da-f:.]+$/.test(first[2]||'')&&[8,9].includes(first.length)){format='Palo Alto traffic CSV';header=first.length===8?['timestamp','src_ip','dst_ip','dst_port','app','bytes_sent','bytes_received','session_end_reason']:['timestamp','src_ip','dst_ip','src_port','dst_port','app','bytes_sent','bytes_received','session_end_reason'];start=0;}
                else{header=first;if(!header.some(h=>['timestamp','timestamp_utc','receive_time','time','datetime','date','eventtime'].includes(h))||!header.some(h=>['action','event','event_type','activity','eventname','eventid','bytes_sent'].includes(h))||header.includes('')||new Set(header).size!==header.length)throw Error('Unsupported CSV header. Include a timestamp and activity field, or use a supported log sample.');}
                for(let i=start;i<rows.length;i++){const r=rows[i];if(r.fields.length!==header.length){errors.push({line:r.line,message:'Expected '+header.length+' columns, found '+r.fields.length+'.'});continue;}const row=Object.fromEntries(header.map((h,j)=>[h,r.fields[j]]));add(row,r.line);}
            }
        }catch(e){errors.push({line:1,message:e.message});}
        if(!events.length&&!errors.length)errors.push({line:1,message:'No event records found after the header.'});
        const entities=new Set(events.flatMap(e=>[e.account&&'account:'+e.account,e.ip&&'ip:'+e.ip].filter(Boolean)));
        return {events,errors,format,entityCount:entities.size,threatCount:events.filter(e=>e.threat).length};
    }
    async function hash(text, cryptoProvider=globalThis.crypto) {const bytes=new TextEncoder().encode(text);return Array.from(new Uint8Array(await cryptoProvider.subtle.digest('SHA-256',bytes)),b=>b.toString(16).padStart(2,'0')).join('');}
    return {parse,hash,timestamp};
});
