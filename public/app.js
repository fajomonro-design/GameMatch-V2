(() => {
  const chat = document.getElementById('chat');
  const alerts = document.getElementById('v4-alert-count');
  if (chat) chat.scrollTop = chat.scrollHeight;
  if (!alerts && !chat) return;
  let last = null, busy = false;
  async function refresh() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const params = new URLSearchParams({p:'v4-live'});
      if (chat?.dataset.peer) params.set('peer', chat.dataset.peer);
      const response = await fetch('/?' + params, {cache:'no-store', credentials:'same-origin'});
      if (response.status === 401 || response.status === 403) {
        if (chat) {chat.replaceChildren(document.createTextNode('Conversation indisponible. Recharge la page.')); chat.closest('.chat-main')?.querySelector('form')?.remove();}
        clearInterval(timer); return;
      }
      if (!response.ok) return;
      const data = await response.json();
      if (alerts && Number.isInteger(data.alerts)) alerts.textContent = data.alerts;
      if (chat && Array.isArray(data.messages)) {
        const signature = JSON.stringify(data.messages);
        if (signature === last) return;
        last = signature;
        const atEnd = chat.scrollHeight-chat.scrollTop-chat.clientHeight < 60;
        const fragment = document.createDocumentFragment();
        for (const msg of data.messages) {
          const bubble = document.createElement('div'); bubble.className = 'bubble' + (msg.own ? ' own' : '');
          const body = document.createElement('div'); body.textContent = msg.body; body.className = 'v4-message-body';
          const date = document.createElement('small'); date.textContent = msg.date;
          bubble.append(body,date); fragment.append(bubble);
        }
        chat.replaceChildren(fragment); if (atEnd) chat.scrollTop = chat.scrollHeight;
      }
    } catch (_) { /* La prochaine tentative reprend automatiquement. */ }
    finally {busy=false;}
  }
  const timer = setInterval(refresh,chat ? 15000 : 45000);
  document.addEventListener('visibilitychange',refresh);
})();
