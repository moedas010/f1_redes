(()=>{
    const launcher=document.getElementById('f1-ai-launcher');
    const panel=document.getElementById('f1-ai-panel');
    const closeButton=panel?.querySelector('.f1-ai-close');
    const form=document.getElementById('f1-ai-form');
    const input=document.getElementById('f1-ai-input');
    const feed=document.getElementById('f1-ai-messages');
    const csrf=document.getElementById('f1-ai-csrf');
    if(!launcher||!panel||!form||!input||!feed||!csrf)return;
    const history=[];
    let pending=false;
    const setOpen=open=>{panel.classList.toggle('is-open',open);panel.setAttribute('aria-hidden',String(!open));launcher.setAttribute('aria-expanded',String(open));if(open)input.focus();};
    const addMessage=(role,text,extra='')=>{const bubble=document.createElement('div');bubble.className=`f1-ai-message ${role}${extra?' '+extra:''}`;bubble.textContent=text;feed.appendChild(bubble);feed.scrollTop=feed.scrollHeight;return bubble;};
    const resizeInput=()=>{input.style.height='auto';input.style.height=Math.min(input.scrollHeight,104)+'px';};
    const send=async text=>{
        const question=(text??input.value).trim();if(!question||pending)return;
        setOpen(true);input.value='';resizeInput();addMessage('user',question);history.push({role:'user',content:question});
        const loading=addMessage('assistant','O Mestre está a pensar…','is-typing');pending=true;form.classList.add('is-busy');
        try{
            const response=await fetch('api/ai-chat.php',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({csrf:csrf.value,messages:history.slice(-10)})});
            const data=await response.json();loading.remove();
            if(!response.ok)throw new Error(data.error||'Não foi possível obter uma resposta.');
            addMessage('assistant',data.reply);history.push({role:'assistant',content:data.reply});
        }catch(error){loading.remove();addMessage('assistant',error.message||'O chat não conseguiu responder. Tenta novamente.','is-error');history.pop();}
        finally{pending=false;form.classList.remove('is-busy');input.focus();}
    };
    launcher.addEventListener('click',()=>setOpen(panel.getAttribute('aria-hidden')==='true'));
    closeButton?.addEventListener('click',()=>setOpen(false));
    form.addEventListener('submit',event=>{event.preventDefault();send();});
    input.addEventListener('input',resizeInput);
    input.addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();form.requestSubmit();}});
    feed.querySelectorAll('.f1-ai-suggestions button').forEach(button=>button.addEventListener('click',()=>send(button.textContent)));
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&panel.classList.contains('is-open'))setOpen(false);});
})();
