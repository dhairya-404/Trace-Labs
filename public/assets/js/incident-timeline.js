function createIncidentTimeline(root, items, openRecord) {
    const el=id=>root.querySelector('#'+id);
    const lanes=['Authentication','Network','System'];
    const tones=['#87baff','#ffbd81','#bd9fff'];
    const events=items.map(item=>{
        const login=/login|logon/i.test(item.action);
        const status=item.action+' '+item.status;
        const outcome=!login?'':/fail|denied|blocked/i.test(status)?'failed':/success|accepted/i.test(status)?'success':'';
        return {...item,seconds:Date.parse(item.start)/1000,t:new Date(item.start).toISOString().slice(11,19),
        lane:item.group==='AUTH'?0:item.group==='NETWORK'?1:2,outcome};
    }).sort((a,b)=>a.seconds-b.seconds || a.id-b.id);
    let matches=events,flat=false,start,end,low,high,selected;
    const stamp=t=>new Date(Math.round(t)*1000).toISOString().slice(0,19).replace('T',' ');
    const percent=t=>100*(t-start)/(end-start);
    function fit(){
        const first=matches[0]?.seconds??events[0].seconds;
        const last=matches.at(-1)?.seconds??events.at(-1).seconds;
        const pad=Math.max(2,(last-first)*.06);
        low=start=first-pad;
        high=end=last+pad;
        selected=null;
        render();
    }
    function zoom(group){
        const first=group[0].seconds,last=group.at(-1).seconds;
        const pad=Math.max(1,(last-first)*.12);
        low=first-pad;high=last+pad;
        selected=group.at(-1);
        render();
        const target=first===last ? el('sequence').querySelector('button') : el('chart').querySelector('.active');
        target?.focus({preventScroll:true});
    }
    function render(){
        const visible=matches.filter(e=>e.seconds>=low&&e.seconds<=high);
        const span=high-low;
        const chart=el('chart');
        const ticks=root.clientWidth<650?2:4;
        chart.innerHTML='<div class="axis">'+Array.from({length:ticks+1},(_,i)=>{
            const date=stamp(low+span*i/ticks);
            return '<time>'+(span>=86400?date.slice(0,10):date.slice(11))+'</time>';
        }).join('')+'</div>';
        chart.classList.toggle('focused',span<=90);
        if(!visible.length)chart.append('No events in view. Fit the timeline or clear filters.');
        el('activity').textContent=visible.length+' of '+matches.length+' matching events · '+stamp(low)+' – '+stamp(high)+' UTC';
        const context=el('context');
        const last=visible.at(-1);
        const burst=visible.length>1&&span<=300&&last.outcome==='success'&&visible.slice(0,-1).every(e=>
        e.outcome==='failed'&&e.account===last.account&&e.ip===last.ip&&e.seconds<last.seconds);
        context.hidden=!burst;
        if(burst)context.textContent='Successful login after '+(visible.length-1)+' failed · '+(last.seconds-visible[0].seconds)+'s · '+last.account+' · '+last.ip;
        const sequence=el('sequence');
        sequence.replaceChildren();
        // Keep coincident events individually accessible even at maximum zoom.
        if(visible.length<=100 || visible[0].seconds===last.seconds){
            for(const e of visible){
                const row=document.createElement('button');
                row.type='button';
                row.textContent=(e.is_flagged?'◆ ':'')+stamp(e.seconds)+' UTC · '+e.action+' · '+e.account+' · '+e.ip;
                row.onclick=()=>openRecord(e.id);
                sequence.append(row);
            }
        }
        (flat ? ["All events"] : lanes).forEach((label,index)=>{
            const items=visible.filter(e=>flat||e.lane===index);
            if(!items.length)return;
            const lane=document.createElement('div');
            lane.className='lane';lane.style.setProperty('--tone',tones[index]);
            lane.innerHTML='<span>'+label+'</span><div class="track"></div>';
            chart.append(lane);
            const track=lane.lastElementChild;
            const width=track.clientWidth;
            const x=e=>30+Math.max(1,width-60)*(e.seconds-low)/span;
            const groups=[];
            for(const e of items){
                const prev=groups.at(-1);
                if(prev&&x(e)-x(prev[0])<(span<=90?(width<350?53:66):50))prev.push(e);
                else groups.push([e]);
            }
            for(const group of groups){
                const e=group[0],many=group.length>1;
                const button=document.createElement('button');
                button.type='button';
                button.className='mark'+(group.includes(selected)?' active':'');
                button.style.setProperty('--x',x(e)+'px');
                const flags=group.filter(item=>item.is_flagged).length;
                const outcome=e.outcome;
                if(!many&&outcome)button.classList.add(outcome);
                button.textContent=many?group.length:outcome==='failed'?'×':outcome==='success'?'✓':'●';
                if(flags)button.innerHTML+='<b>◆</b>';
                if(!many&&span<=90){
                    button.innerHTML+='<time>'+e.t+'</time>';
                    if(outcome)button.innerHTML+='<em>'+(outcome==='failed'?'Failed':'Success')+'</em>';
                }
                button.title=(many?group.length+' events · '+stamp(e.seconds)+' – '+stamp(group.at(-1).seconds):e.action+' · '+e.account+' · '+stamp(e.seconds))+' UTC · '+flags+' flagged';
                button.setAttribute('aria-label',button.title);
                button.onclick=()=>many?zoom(group):openRecord(e.id);
                button.dataset.eventId=e.id;
                track.append(button);
            }
        });
        const mini=el('mini');
        mini.classList.toggle('zoomed',span<end-start);
        mini.querySelectorAll('i').forEach(bar=>bar.remove());
        const bins=new Map();
        for(const e of matches){
            const bin=Math.floor(percent(e.seconds));
            bins.set(bin,(bins.get(bin)||0)+1);
        }
        bins.forEach((n,x)=>{
            const bar=document.createElement('i');
            bar.style.left=x+'%';bar.style.height=Math.min(48,8+9*n)+'px';mini.prepend(bar);
        });
        el('brush').style.left=Math.max(0,percent(low))+'%';
        el('brush').style.width=Math.max(.6,Math.min(100,percent(high))-Math.max(0,percent(low)))+'%';
    }
    const mini=el('mini');
    let anchor;
    function position(event){
        const rect=mini.getBoundingClientRect();
        return Math.max(0,Math.min(1,(event.clientX-rect.left)/rect.width));
    }
    mini.onpointerdown=event=>{mini.setPointerCapture(event.pointerId);anchor=position(event)};
    mini.onpointermove=event=>{
        if(anchor===undefined)return;
        const pos=position(event);
        el('brush').style.left=Math.min(anchor,pos)*100+'%';
        el('brush').style.width=Math.abs(pos-anchor)*100+'%';
    };
    mini.onpointerup=event=>{
        if(anchor===undefined)return;
        const pos=position(event);
        if(Math.abs(pos-anchor)>.01){
            low=start+(end-start)*Math.min(anchor,pos);
            high=start+(end-start)*Math.max(anchor,pos);
        }
        anchor=undefined;render();
    };
    mini.onpointercancel=()=>{anchor=undefined;render()};
    let width=root.clientWidth;
    new ResizeObserver(()=>{
        if(width===root.clientWidth)return;
        width=root.clientWidth;
        if(start!==undefined)render();
    }).observe(root);
    return {
        fit,
        filter(ids){matches=events.filter(e=>ids.has(String(e.id)));fit()},
        setMode(mode){flat=mode==='unified';render()},
        getWindow(){return {start:new Date(low*1000),end:new Date(high*1000)}},
        setWindow(from,to){
            const a=Number(from.start??from)/1000,b=Number(from.end??to)/1000;
            const half=Math.min((end-start)/2,Math.max(1,(b-a)/2));
            low=Math.max(start,Math.min(end-half*2,(a+b)/2-half));
            high=low+half*2;
            render();
        }
    };
}
