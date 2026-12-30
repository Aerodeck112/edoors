// Fereastra asistentului Edors. Se încarcă doar la prima deschidere.
let panel = null, session = null, busy = false, ctx = null;
const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids); return n; };

function bubble(text, who) {
  const b = el('div', { className: `balon balon--${who}`, textContent: text });
  panel.log.append(b);
  panel.log.scrollTop = panel.log.scrollHeight;
  return b;
}

function renderReply(r) {
  const b = bubble(r.text, 'ai');
  if (r.sources?.length) {
    const ul = el('ul', { className: 'balon__surse' });
    ul.setAttribute('aria-label', ctx.ui.sources);
    r.sources.slice(0, 3).forEach((s) => ul.append(el('li', {}, el('a', { href: s.url, textContent: s.title }))));
    b.append(ul);
  }
  const acts = el('div', { className: 'balon__actiuni' });
  if (r.actions?.includes('transfer')) acts.append(el('button', { type: 'button', textContent: ctx.ui.transfer, onclick: () => transfer(r.summary || {}) }));
  if (r.message_id) {
    const fb = (v) => el('button', { type: 'button', textContent: v ? ctx.ui.yes : ctx.ui.no, onclick: async () => {
      await ctx.post(ctx.cfg.routes.feedback, { session, message_id: r.message_id, helpful: v }).catch(() => null);
      acts.querySelectorAll('[data-fb]').forEach((x) => x.remove());
      acts.append(el('span', { textContent: ctx.ui.thanks }));
    } });
    const q = el('span', { textContent: ctx.ui.helpful }); q.dataset.fb = '1'; q.className = 'sr';
    const y = fb(true), n = fb(false); y.dataset.fb = '1'; n.dataset.fb = '1';
    y.setAttribute('aria-label', `${ctx.ui.helpful} ${ctx.ui.yes}`); n.setAttribute('aria-label', `${ctx.ui.helpful} ${ctx.ui.no}`);
    y.textContent = '👍'; n.textContent = '👎';
    acts.append(q, y, n);
  }
  if (acts.children.length) b.append(acts);
  panel.log.scrollTop = panel.log.scrollHeight;
}

async function send(text) {
  if (busy || !text.trim()) return;
  busy = true;
  bubble(text, 'eu');
  const wait = bubble(ctx.ui.typing, 'ai');
  const r = await ctx.post(ctx.cfg.routes.assistant, { message: text, session }).catch(() => null);
  wait.remove();
  if (r?.ok) { session = r.body.session; try { sessionStorage.setItem('edoors.edors', session); } catch { /* */ } renderReply(r.body.reply); ctx.track('asistent_mesaj'); }
  else bubble(r?.status === 429 ? ctx.cfg.t.rate : ctx.ui.error, 'ai');
  busy = false;
}

// Transfer către echipă: vizitatorul vede întâi exact datele care pleacă și confirmă explicit.
function transfer(summary) {
  if (panel.root.querySelector('.edors__transfer')) return;
  const dl = el('dl', { className: 'rezumat' });
  const rows = Object.entries(summary);
  if (rows.length) rows.forEach(([k, v]) => dl.append(el('dt', { textContent: `${k}:` }), el('dd', { textContent: v })));
  else dl.append(el('dd', { textContent: ctx.ui.transfer_empty }));
  const field = (label, name, type, auto) => el('label', { className: 'camp' }, el('span', { textContent: label }), el('input', { name, type, required: true, autocomplete: auto, maxLength: name === 'phone' ? 22 : 160 }));
  const check = (label, name) => el('label', { className: 'acord' }, el('input', { type: 'checkbox', name, value: '1', required: true }), el('span', { textContent: label }));
  const msg = el('p', { className: 'mesaj-form' }); msg.setAttribute('role', 'alert');
  const trap = el('div', { className: 'capcana' }, el('input', { name: 'website', tabIndex: -1, autocomplete: 'off' })); trap.setAttribute('aria-hidden', 'true');
  const form = el('form', { className: 'edors__transfer', noValidate: true },
    el('strong', { textContent: ctx.ui.transfer_title }), el('p', { textContent: ctx.ui.transfer_text }), dl, trap,
    field(ctx.ui.name, 'name', 'text', 'name'), field(ctx.ui.phone, 'phone', 'tel', 'tel'),
    check(ctx.ui.consent, 'gdpr'), check(ctx.ui.confirm, 'confirm'),
    el('div', { className: 'balon__actiuni' }, el('button', { type: 'submit', className: 'btn btn--mic', textContent: ctx.ui.submit }),
      el('button', { type: 'button', className: 'btn btn--contur btn--mic', textContent: ctx.ui.cancel, onclick: () => { form.remove(); panel.input.focus(); } })), msg);
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!form.checkValidity()) { msg.textContent = ctx.cfg.t.required; form.querySelector(':invalid').focus(); return; }
    const r = await ctx.post(ctx.cfg.routes.transfer, { ...Object.fromEntries(new FormData(form)), session }).catch(() => null);
    if (r?.ok) { form.remove(); bubble(r.body.message, 'ai'); ctx.track('generate_lead', { form: 'asistent' }); panel.input.focus(); }
    else msg.textContent = (r?.body?.errors && Object.values(r.body.errors)[0]?.[0]) || ctx.ui.error;
  });
  panel.form.before(form);
  form.querySelector('input[name="name"]').focus();
}

function build() {
  const log = el('div', { className: 'edors__mesaje' });
  log.setAttribute('role', 'log'); log.setAttribute('aria-live', 'polite');
  const input = el('input', { type: 'text', maxLength: 600, placeholder: ctx.ui.placeholder, autocomplete: 'off' });
  input.setAttribute('aria-label', ctx.ui.placeholder);
  const form = el('form', { className: 'edors__form' }, input, el('button', { type: 'submit', className: 'btn btn--mic', textContent: ctx.ui.send }));
  const x = el('button', { type: 'button', textContent: '×' }); x.setAttribute('aria-label', ctx.ui.close);
  const root = el('section', { className: 'edors' },
    el('div', { className: 'edors__cap' }, el('div', {}, el('strong', { textContent: ctx.cfg.assistant.name }), el('small', { textContent: ctx.ui.subtitle })), x),
    log, form, el('p', { className: 'edors__nota', textContent: ctx.ui.disclosure }));
  root.setAttribute('role', 'dialog'); root.setAttribute('aria-label', `${ctx.cfg.assistant.name} — ${ctx.ui.subtitle}`);
  form.addEventListener('submit', (e) => { e.preventDefault(); const v = input.value; input.value = ''; send(v); });
  const close = () => { root.hidden = true; ctx.button.hidden = false; ctx.button.focus(); };
  x.addEventListener('click', close);
  root.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
  document.body.append(root);
  panel = { root, log, input, form };
  bubble(ctx.ui.greeting, 'ai');
  const sug = el('div', { className: 'balon__actiuni' });
  (ctx.ui.suggestions || []).forEach((s) => sug.append(el('button', { type: 'button', textContent: s, onclick: () => { sug.remove(); send(s); } })));
  log.append(sug);
}

export function open(context) {
  ctx = context;
  try { session = sessionStorage.getItem('edoors.edors'); } catch { /* */ }
  if (!panel) build();
  panel.root.hidden = false;
  ctx.button.hidden = true;
  panel.input.focus();
  ctx.track('asistent_deschis');
}
