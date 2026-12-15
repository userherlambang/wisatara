/**
 * WISATARA AI — Floating Assistant UI & Filter Context Sharing
 */
(function () {
  'use strict';

  const fab = document.getElementById('ai-fab');
  const panel = document.getElementById('ai-panel');
  const navTrigger = document.getElementById('nav-ai-trigger');
  const mobileTrigger = document.getElementById('mobile-ai-trigger');
  const minBtn = document.getElementById('ai-minimize-btn');
  const closeBtn = document.getElementById('ai-close-btn');
  const contextText = document.getElementById('ai-context-summary');
  const messagesEl = document.getElementById('ai-messages');
  const form = document.getElementById('ai-form');
  const input = document.getElementById('ai-input');
  const sendBtn = document.getElementById('ai-send-btn');
  const statusText = document.getElementById('ai-status-text');

  if (!fab || !panel) return;

  const esc = (s) =>
    String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');

  const formatContextSummary = () => {
    const c = window.WISATARA_CONTEXT || {};
    const parts = [`Halaman: ${c.page || 'home'}`];
    if (c.beach_name) {
      parts.push(`Pantai: ${c.beach_name}`);
    } else if (c.province && c.province !== 'ALL') {
      parts.push(`Provinsi: ${c.province}`);
    } else {
      parts.push('Wilayah: Nasional (24)');
    }
    if (c.year_from && c.year_to && (Number(c.year_from) !== 2013 || Number(c.year_to) !== 2025)) {
      parts.push(c.year_from === c.year_to ? `Tahun: ${c.year_from}` : `Tahun: ${c.year_from}–${c.year_to}`);
    }
    if (c.sentiment && c.sentiment !== 'ALL') {
      parts.push(`Sentimen: ${c.sentiment}`);
    }
    if (contextText) {
      contextText.textContent = parts.join(' • ');
    }
  };

  window.addEventListener('wisatara:context-changed', formatContextSummary);
  formatContextSummary();

  const openPanel = () => {
    panel.classList.add('is-open');
    panel.classList.remove('is-minimized');
    panel.setAttribute('aria-hidden', 'false');
    fab.classList.add('is-hidden');
    formatContextSummary();
    setTimeout(() => input?.focus(), 180);
  };

  const closePanel = () => {
    panel.classList.remove('is-open', 'is-minimized');
    panel.setAttribute('aria-hidden', 'true');
    fab.classList.remove('is-hidden');
  };

  const toggleMinimize = () => {
    panel.classList.toggle('is-minimized');
  };

  fab.addEventListener('click', openPanel);
  navTrigger?.addEventListener('click', openPanel);
  mobileTrigger?.addEventListener('click', () => {
    document.getElementById('mobile-drawer')?.classList.remove('is-open');
    openPanel();
  });
  closeBtn?.addEventListener('click', closePanel);
  minBtn?.addEventListener('click', toggleMinimize);

  const appendMessage = (role, html, sourceLabel = '') => {
    const wrap = document.createElement('div');
    wrap.className = `ai-msg ai-msg--${role}`;
    const bubble = document.createElement('div');
    bubble.className = 'ai-msg__bubble';
    bubble.innerHTML = html;
    if (sourceLabel) {
      const src = document.createElement('div');
      src.className = 'ai-msg__source';
      src.textContent = `Sumber: ${sourceLabel}`;
      bubble.appendChild(src);
    }
    wrap.appendChild(bubble);
    messagesEl.appendChild(wrap);
    messagesEl.scrollTop = messagesEl.scrollHeight;
    return wrap;
  };

  const sendQuestion = async (text) => {
    const q = String(text || '').trim();
    if (q.length < 2) return;

    appendMessage('user', `<p>${esc(q)}</p>`);
    if (input) input.value = '';
    if (sendBtn) sendBtn.disabled = true;

    const typingNode = appendMessage('bot', '<p style="color:var(--text-subtle);">Menganalisis data MySQL sesuai filter aktif...</p>');

    try {
      const res = await fetch('api/ai_assistant.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          message: q,
          context: window.WISATARA_CONTEXT || {},
        }),
      });
      const rawText = await res.text();
      let data = null;
      try {
        data = JSON.parse(rawText);
      } catch (_) {
        data = null;
      }
      typingNode.remove();

      if (!res.ok || !data || data.error) {
        const errMsg = (data && data.error)
          ? data.error
          : `Server AI mengembalikan status HTTP ${res.status}. Pastikan database MySQL sudah terhubung.`;
        appendMessage('bot', `<p style="color:var(--neg);">${esc(errMsg)}</p>`);
      } else {
        if (statusText && data.mode_label) {
          statusText.textContent = data.mode_label;
        }
        appendMessage('bot', data.answer_html, data.source || '');
      }
    } catch (err) {
      typingNode.remove();
      appendMessage('bot', '<p style="color:var(--neg);">Koneksi ke backend WISATARA AI gagal. Pastikan Apache &amp; MySQL aktif.</p>');
    } finally {
      if (sendBtn) sendBtn.disabled = false;
    }
  };

  form?.addEventListener('submit', (ev) => {
    ev.preventDefault();
    sendQuestion(input?.value);
  });

  document.querySelectorAll('#ai-quick-prompts .ai-chip').forEach((chip) => {
    chip.addEventListener('click', () => {
      sendQuestion(chip.dataset.prompt || chip.textContent);
    });
  });

  window.WisataraAI = {
    open: openPanel,
    close: closePanel,
    openWithPrompt: (promptText) => {
      openPanel();
      if (promptText) {
        sendQuestion(promptText);
      }
    },
  };
})();
