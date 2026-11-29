/* Simulator chat: mengirim pesan ke /chat/kirim dan menampilkan balasan seperti WhatsApp. */
(function () {
  const chat = document.getElementById('chat');
  const form = document.getElementById('composer');
  const input = document.getElementById('msg');
  const token = document.querySelector('meta[name=csrf-token]').content;

  const now = () => new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.');

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }

  // Format ala WhatsApp: *tebal* dan _miring_
  function waFormat(text) {
    return esc(text).replace(/\*([^*\n]+)\*/g, '<strong>$1</strong>').replace(/(^|\s)_([^_\n]+)_/g, '$1<em>$2</em>');
  }

  function scroll() { chat.scrollTop = chat.scrollHeight; }

  function addOut(html, forwarded) {
    const b = document.createElement('div');
    b.className = 'bubble out';
    b.innerHTML = (forwarded ? '<span class="fwd">↪ Diteruskan</span>' : '') + html + '<span class="time">' + now() + ' ✓✓</span>';
    chat.appendChild(b);
    scroll();
  }

  function addIn(reply) {
    const b = document.createElement('div');
    b.className = 'bubble in';
    let html = waFormat(reply.text);
    const hasActions = (reply.buttons && reply.buttons.length) || reply.link;
    if (hasActions) {
      html += '<div class="actions">';
      if (reply.link) html += '<a href="' + esc(reply.link.url) + '" target="_blank" rel="noopener">' + esc(reply.link.label) + '</a>';
      (reply.buttons || []).forEach((btn) => {
        html += '<button type="button" data-id="' + esc(btn.id) + '">' + esc(btn.label) + '</button>';
      });
      html += '</div>';
    }
    b.innerHTML = html + '<span class="time">' + now() + '</span>';
    b.querySelectorAll('button[data-id]').forEach((btn) => btn.addEventListener('click', () => {
      b.querySelectorAll('button[data-id]').forEach((x) => (x.disabled = true));
      addOut(esc(btn.textContent));
      send({ type: 'text', text: btn.textContent, button: btn.dataset.id });
    }));
    chat.appendChild(b);
    scroll();
  }

  async function send(payload) {
    try {
      const res = await fetch('/chat/kirim', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(payload),
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      for (let i = 0; i < data.replies.length; i++) {
        await new Promise((r) => setTimeout(r, i === 0 ? 250 : 700));
        addIn(data.replies[i]);
      }
    } catch (e) {
      addIn({ text: '_Gagal terhubung ke server (' + e.message + '). Pastikan php artisan serve masih berjalan._' });
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;
    addOut(esc(text));
    input.value = '';
    send({ type: 'text', text });
  });

  document.querySelectorAll('[data-send]').forEach((b) => b.addEventListener('click', () => {
    addOut(esc(b.dataset.send));
    send({ type: 'text', text: b.dataset.send });
  }));
  document.querySelectorAll('[data-fwd]').forEach((b) => b.addEventListener('click', () => {
    addOut(esc(b.dataset.fwd), true);
    send({ type: 'text', text: b.dataset.fwd });
  }));
  document.querySelector('[data-image]').addEventListener('click', () => {
    addOut('<em>[tangkapan layar]</em>');
    send({ type: 'image' });
  });
  document.querySelectorAll('[data-file]').forEach((b) => b.addEventListener('click', () => {
    addOut('📎 ' + esc(b.dataset.file));
    send({ type: 'document', filename: b.dataset.file });
  }));
  document.getElementById('reset').addEventListener('click', async () => {
    await fetch('/chat/reset', { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
    chat.innerHTML = '<span class="day">Nomor baru</span>';
  });
})();
