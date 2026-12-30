// eDoors — comportament public. Fără dependențe; fiecare modul pornește doar dacă își găsește elementele.

const cfg = JSON.parse(document.getElementById('edoors-config')?.textContent || '{}');
const T = cfg.t || {};
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const store = {
  get(k, d) { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } },
  set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch { /* stocare indisponibilă */ } },
};
const key = () => (crypto.randomUUID ? crypto.randomUUID() : Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('')).replace(/-/g, '');

export async function post(url, data) {
  const res = await fetch(url, {
    method: 'POST', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(data),
  });
  let body = {};
  try { body = await res.json(); } catch { /* răspuns fără JSON */ }
  return { ok: res.ok, status: res.status, body };
}
const firstError = (r) => {
  if (r.status === 429) return T.rate;
  if (r.status === 419) return T.generic;
  const e = r.body?.errors;
  return (e && Object.values(e)[0]?.[0]) || r.body?.message || T.generic;
};

/* ---------- Consimțământ și măsurare ---------- */
const CONSENT = 'edoors_consent';
const consent = () => (document.cookie.match(/(?:^|; )edoors_consent=v1\.(\d)/) || [])[1];
function track(name, params = {}) { if (window.gtag && consent() === '1') window.gtag('event', name, params); }
window.edoorsTrack = track;
function loadGa() {
  if (!cfg.ga4 || window.gtag) return;
  window.dataLayer = window.dataLayer || [];
  window.gtag = function () { window.dataLayer.push(arguments); };
  window.gtag('js', new Date());
  window.gtag('config', cfg.ga4, { anonymize_ip: true });
  const s = document.createElement('script');
  s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga4);
  document.head.append(s);
}
(function cookies() {
  const box = $('.cookie');
  if (!box) return;
  if (consent() === undefined) box.hidden = false;
  if (consent() === '1') loadGa();
  $$('[data-cookie]', box).forEach((b) => b.addEventListener('click', () => {
    document.cookie = `${CONSENT}=v1.${b.dataset.cookie}; Max-Age=${180 * 86400}; Path=/; SameSite=Lax` + (location.protocol === 'https:' ? '; Secure' : '');
    box.hidden = true;
    if (b.dataset.cookie === '1') loadGa();
  }));
  $$('[data-cookie-setari]').forEach((b) => b.addEventListener('click', () => { box.hidden = false; $('button', box).focus(); }));
})();
document.addEventListener('click', (e) => {
  const el = e.target.closest('[data-ev]');
  if (el) track(el.dataset.ev === 'telefon' ? 'click_telefon' : 'click_traseu');
});

/* ---------- Meniu ---------- */
(function nav() {
  const btn = $('.antet__meniu'), nav = $('#nav-principal');
  if (!btn || !nav) return;
  btn.addEventListener('click', () => {
    const open = nav.classList.toggle('e-deschis');
    btn.setAttribute('aria-expanded', open);
  });
  const subs = $$('details', nav);
  subs.forEach((d) => d.addEventListener('toggle', () => { if (d.open) subs.forEach((o) => { if (o !== d) o.open = false; }); }));
  document.addEventListener('click', (e) => { if (!e.target.closest('.antet__nav details')) subs.forEach((d) => { d.open = false; }); });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    subs.forEach((d) => { if (d.open) { d.open = false; $('summary', d).focus(); } });
    if (nav.classList.contains('e-deschis')) { nav.classList.remove('e-deschis'); btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
  });
})();

/* ---------- Hero: fotografii reale; ușa se deschide o singură dată la încărcare (CSS) ---------- */
(function hero() {
  const root = $('[data-hero]');
  if (!root) return;
  const photos = $$('.hero__foto', root), title = $('[data-hero-titlu]', root), sub = $('[data-hero-sub]', root);
  let i = 0, timer = null;
  const show = (n) => {
    i = (n + photos.length) % photos.length;
    photos.forEach((p, k) => p.classList.toggle('e-activa', k === i));
    photos[i].loading = 'eager';
    title.textContent = photos[i].dataset.titlu; sub.textContent = photos[i].dataset.sub;
  };
  const stop = () => { clearInterval(timer); timer = null; };
  const start = () => { if (!reduced && !timer) timer = setInterval(() => show(i + 1), 6500); };
  $$('[data-hero-dir]', root).forEach((b) => b.addEventListener('click', () => { stop(); show(i + Number(b.dataset.heroDir)); }));
  root.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') { stop(); show(i + 1); } else if (e.key === 'ArrowLeft') { stop(); show(i - 1); }
  });
  root.addEventListener('pointerenter', stop); root.addEventListener('focusin', stop);
  root.addEventListener('pointerleave', start);
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
  start();
})();

/* ---------- Lightbox ---------- */
(function lightbox() {
  const dlg = $('dialog.lightbox');
  if (!dlg || !dlg.showModal) return;
  const img = $('img', dlg);
  let set = [], at = 0, opener = null;
  const show = (n) => {
    at = (n + set.length) % set.length;
    img.src = set[at].dataset.lightbox;
    img.alt = set[at].getAttribute('aria-label') || $('img', set[at])?.alt || '';
    $$('.lightbox__nav', dlg).forEach((b) => { b.hidden = set.length < 2; });
  };
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-lightbox]');
    if (!t) return;
    e.preventDefault();
    opener = t;
    const group = t.closest('.galerie, .fisa__foto, main');
    set = $$('[data-lightbox]', group);
    show(set.indexOf(t));
    dlg.showModal();
  });
  $('.lightbox__x', dlg).addEventListener('click', () => dlg.close());
  $('.lightbox__nav--st', dlg).addEventListener('click', () => show(at - 1));
  $('.lightbox__nav--dr', dlg).addEventListener('click', () => show(at + 1));
  dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight') show(at + 1); if (e.key === 'ArrowLeft') show(at - 1); });
  dlg.addEventListener('close', () => { img.removeAttribute('src'); opener?.focus(); });
})();

/* ---------- Hartă: se încarcă doar la cerere ---------- */
$$('[data-harta]').forEach((box) => $('[data-harta-incarca]', box)?.addEventListener('click', () => {
  const f = document.createElement('iframe');
  f.src = box.dataset.harta; f.loading = 'lazy'; f.title = 'Google Maps — eDoors'; f.referrerPolicy = 'no-referrer-when-downgrade';
  box.replaceChildren(f);
}));

/* ---------- Favorite și comparare (doar în browser) ---------- */
(function lists() {
  const FAV = 'edoors.fav', CMP = 'edoors.cmp';
  const fav = () => store.get(FAV, []), cmp = () => store.get(CMP, []);
  const tray = $('[data-tava]');
  const live = Object.assign(document.createElement('div'), { className: 'sr' });
  live.setAttribute('role', 'status'); document.body.append(live);
  function paint() {
    const f = fav(), c = cmp();
    $$('[data-favorit]').forEach((b) => {
      const on = f.includes(Number(b.dataset.favorit));
      b.setAttribute('aria-pressed', on);
      const label = b.getAttribute('aria-label') || '';
      const tail = label.includes(':') ? label.slice(label.indexOf(':')) : '';
      b.setAttribute('aria-label', (on ? T.favRemove : T.favAdd) + tail);
    });
    $$('[data-compara]').forEach((b) => b.setAttribute('aria-pressed', c.includes(Number(b.dataset.compara))));
    if (tray) {
      tray.hidden = c.length === 0;
      $('[data-tava-text]', tray).textContent = `${c.length}/3`;
      $('[data-tava-leg]', tray).href = `${cfg.routes.compare}?p=${c.join(',')}`;
      $('[data-tava-leg]', tray).textContent = T.compareGo;
    }
  }
  document.addEventListener('click', (e) => {
    const f = e.target.closest('[data-favorit]'), c = e.target.closest('[data-compara]');
    if (f) {
      const id = Number(f.dataset.favorit); let list = fav();
      list = list.includes(id) ? list.filter((x) => x !== id) : [...list, id].slice(-60);
      store.set(FAV, list); paint();
      if (list.includes(id)) track('favorit_adaugat');
      if ($('[data-favorite-lista]') && !list.includes(id)) f.closest('li')?.remove();
    }
    if (c) {
      const id = Number(c.dataset.compara); let list = cmp();
      if (list.includes(id)) list = list.filter((x) => x !== id);
      else if (list.length >= 3) { live.textContent = ''; live.textContent = T.compareMax; alertInline(c, T.compareMax); return; }
      else list.push(id);
      store.set(CMP, list); paint();
      if ('comparaReincarca' in c.dataset) location.href = list.length ? `${cfg.routes.compare}?p=${list.join(',')}` : cfg.routes.compare;
    }
  });
  function alertInline(el, text) {
    let tip = $('.produs__aviz', el.parentElement);
    if (!tip) { tip = Object.assign(document.createElement('span'), { className: 'produs__aviz' }); el.parentElement.append(tip); }
    tip.textContent = text; setTimeout(() => tip.remove(), 4000);
  }
  const list = $('[data-favorite-lista]');
  if (list) {
    const ids = fav(), empty = $('[data-favorite-gol]');
    if (!ids.length) empty.hidden = false;
    else fetch(`${cfg.routes.cards}?ids=${ids.join(',')}`, { headers: { Accept: 'text/html' } }).then((r) => r.text()).then((html) => {
      list.innerHTML = html; // fragment generat de server din catalog
      if (!list.children.length) empty.hidden = false;
      paint();
    }).catch(() => { empty.hidden = false; });
  }
  paint();
})();

/* ---------- Formularul în 4 pași ---------- */
$$('[data-cerere]').forEach((root, idx) => {
  const form = $('[data-cerere-form]', root), steps = $$('fieldset.pas', form);
  const back = $('[data-cerere-inapoi]', root), next = $('[data-cerere-inainte]', root), send = $('[data-cerere-trimite]', root);
  const msg = $('[data-cerere-mesaj]', root), ok = $('[data-cerere-succes]', root);
  const SAVE = `edoors.cerere.${idx}`;
  let step = 1, busy = false, started = false;

  // Datele rămân în sesiunea browserului până la trimitere: întoarcerea sau reîncărcarea nu le pierde.
  const saved = (() => { try { return JSON.parse(sessionStorage.getItem(SAVE)) || {}; } catch { return {}; } })();
  for (const [name, value] of Object.entries(saved.fields || {})) {
    $$(`[name="${name}"]`, form).forEach((el) => {
      if (el.type === 'radio') el.checked = el.value === value;
      else if (el.type === 'checkbox') el.checked = !!value;
      else if (el.type !== 'hidden') el.value = value;
    });
  }
  form.idempotency_key.value = saved.key || key();
  const persist = () => {
    const fields = {};
    new FormData(form).forEach((v, k) => { if (!['_token', 'website', 'idempotency_key', 'gdpr'].includes(k)) fields[k] = v; });
    try { sessionStorage.setItem(SAVE, JSON.stringify({ key: form.idempotency_key.value, fields, step })); } catch { /* fără stocare */ }
  };
  const params = new URLSearchParams(location.search);
  ['utm_source', 'utm_medium', 'utm_campaign'].forEach((k) => {
    if (params.get(k)) form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: k, value: params.get(k).slice(0, 100) }));
  });

  function valid(n) {
    const fs = steps[n - 1];
    let first = null;
    $$('.e-eroare', fs).forEach((x) => x.classList.remove('e-eroare'));
    $$('.camp__eroare', fs).forEach((x) => x.remove());
    const seen = new Set();
    $$('input, select, textarea', fs).forEach((el) => {
      if (seen.has(el.name) || el.checkValidity()) return;
      seen.add(el.name);
      const holder = el.type === 'radio' ? el.closest('[data-grup]') : el.closest('.camp, .acord');
      holder.classList.add('e-eroare');
      const note = Object.assign(document.createElement('p'), { className: 'camp__eroare', textContent: el.validity.valueMissing ? T.required : el.validationMessage });
      note.id = `er-${idx}-${el.name}`;
      holder.after(note);
      el.setAttribute('aria-describedby', note.id);
      first ??= el;
    });
    if (first) { first.focus(); msg.textContent = T.required; }
    return !first;
  }
  function go(n, focus = true) {
    step = n;
    root.dataset.pas = n;
    steps.forEach((fs, k) => { fs.hidden = k !== n - 1; });
    back.hidden = n === 1; next.hidden = n === steps.length; send.hidden = n !== steps.length;
    $('[data-cerere-nr]', root).textContent = n;
    $('[data-cerere-pas-text]', root).textContent = T.step.replace(':n', n).replace(':total', steps.length);
    const bar = $('.cerere__progres span', root); if (bar) bar.style.width = `${(n / steps.length) * 100}%`;
    msg.textContent = '';
    if (focus) { const l = $('legend', steps[n - 1]); l.tabIndex = -1; l.focus(); }
    persist();
  }
  next.addEventListener('click', () => { if (valid(step)) go(step + 1); });
  back.addEventListener('click', () => go(step - 1));
  form.addEventListener('input', () => { persist(); if (!started) { started = true; track('formular_inceput'); } });
  // Alegerea unei opțiuni în pașii fără alte câmpuri trece direct mai departe (ca în formularul original).
  form.addEventListener('change', (e) => {
    if (e.target.type === 'radio' && step < 3 && !reduced) setTimeout(() => { if (valid(step)) go(step + 1); }, 180);
  });
  form.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && e.target.type !== 'submit' && step < steps.length) { e.preventDefault(); if (valid(step)) go(step + 1); }
  });
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (busy) return; // protecție la dublu-click; serverul deduplică și el după cheia de idempotență
    for (let n = 1; n <= steps.length; n++) if (!valid(n)) { if (n !== step) { go(n, false); valid(n); } return; }
    busy = true; send.disabled = true;
    const label = send.textContent; send.textContent = T.sending; msg.textContent = '';
    try {
      const r = await post(form.action, Object.fromEntries(new FormData(form)));
      if (r.ok && r.body.ok) {
        form.hidden = true; $('[data-cerere-cap]', root).hidden = true; ok.hidden = false; ok.focus();
        root.dataset.pas = 5;
        try { sessionStorage.removeItem(SAVE); } catch { /* */ }
        track('generate_lead', { form: 'cerere' });
      } else {
        msg.textContent = firstError(r);
        const bad = r.body?.errors && Object.keys(r.body.errors)[0];
        const el = bad && form.elements[bad];
        const fs = el && (el.closest ? el : el[0])?.closest('fieldset.pas');
        if (fs) go(Number(fs.dataset.pas), false);
      }
    } catch { msg.textContent = T.generic; }
    busy = false; send.disabled = false; send.textContent = label;
  });
  $('[data-cerere-reia]', root).addEventListener('click', () => {
    form.reset(); form.idempotency_key.value = key(); form.hidden = false; $('[data-cerere-cap]', root).hidden = false; ok.hidden = true; go(1);
  });
  if (saved.step > 1 && saved.step <= steps.length) go(saved.step, false);
});

/* ---------- Reapelare ---------- */
$$('[data-reapelare]').forEach((form) => {
  form.idempotency_key.value = key();
  let busy = false;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = $('[data-mesaj]', form);
    msg.classList.remove('e-ok');
    if (!form.checkValidity()) { msg.textContent = T.required; $(':invalid', form).focus(); return; }
    if (busy) return;
    busy = true;
    try {
      const r = await post(form.action, Object.fromEntries(new FormData(form)));
      if (r.ok && r.body.ok) { msg.classList.add('e-ok'); msg.textContent = r.body.message; form.reset(); form.idempotency_key.value = key(); track('generate_lead', { form: 'reapelare' }); }
      else msg.textContent = firstError(r);
    } catch { msg.textContent = T.generic; }
    busy = false;
  });
});

/* ---------- Configurator ---------- */
(function configurator() {
  const root = $('[data-config]');
  if (!root) return;
  const form = $('[data-config-form]', root), lines = $('[data-config-linii]', root), tpl = $('[data-config-sablon]');
  const rows = $('[data-config-randuri]', root), total = $('[data-config-total]', root), totalLabel = $('[data-config-total-et]', root);
  const reasons = $('[data-config-motive]', root), err = $('[data-config-eroare]', root), msg = $('[data-config-mesaj]', root);
  const pdfBtn = $('[data-config-pdf]', root), agree = $('[data-config-acord]', root), dl = $('[data-config-descarca]', root), sendForm = $('[data-config-trimite]', root);
  const totalText = totalLabel.textContent;
  let hash = null, uuid = null, seq = 0, timer = null;

  function add(focus) {
    const node = tpl.content.firstElementChild.cloneNode(true);
    lines.append(node);
    renumber();
    if (focus) $('select', node).focus();
  }
  function renumber() {
    const all = $$('[data-linie]', lines);
    all.forEach((l, i) => {
      $('legend', l).textContent = `${i + 1}`;
      $('[data-linie-sterge]', l).hidden = all.length === 1;
      $('[data-linie-sterge]', l).setAttribute('aria-label', `${T.removeRoom} ${i + 1}`);
    });
  }
  function payload() {
    return {
      montaj: form.montaj.checked, transport: form.transport.checked,
      lines: $$('[data-linie]', lines).map((l) => {
        const o = {};
        $$('[data-camp]', l).forEach((el) => {
          const k = el.dataset.camp, v = el.value.trim();
          if (k === 'item') { if (v.startsWith('p:')) o.product_id = Number(v.slice(2)); else o.type = v.slice(2); } else if (v !== '') o[k] = v;
        });
        return o;
      }),
    };
  }
  const cell = (text, tag = 'td') => Object.assign(document.createElement(tag), { textContent: text });
  function render(q) {
    hash = q.hash;
    rows.replaceChildren(...q.lines.map((l) => {
      const tr = document.createElement('tr');
      tr.append(cell(l.label + (l.room ? ` — ${l.room}` : '')), cell(l.qty), cell(l.free ? T.free : (l.unit_fmt ?? T.onRequest)), cell(l.free ? T.free : (l.total_fmt ?? T.onRequest)));
      return tr;
    }));
    if (q.total_fmt) { totalLabel.textContent = totalText; total.textContent = q.total_fmt; }
    else { totalLabel.textContent = root.dataset.servicii || totalText; total.textContent = T.onRequest; }
    reasons.replaceChildren(...q.reasons.map((r) => cell(r, 'li')));
  }
  async function calc() {
    const my = ++seq;
    const r = await post(cfg.routes.quote, payload()).catch(() => null);
    if (my !== seq) return;
    if (!r) { err.textContent = T.generic; return; }
    if (r.ok) { err.textContent = ''; render(r.body); } else { err.textContent = firstError(r); hash = null; }
    dl.hidden = true; sendForm.hidden = true; uuid = null; msg.textContent = '';
  }
  const soon = () => { clearTimeout(timer); timer = setTimeout(calc, 350); };
  form.addEventListener('input', soon);
  form.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  $('[data-config-adauga]', root).addEventListener('click', () => { add(true); soon(); });
  lines.addEventListener('click', (e) => {
    const b = e.target.closest('[data-linie-sterge]');
    if (b) { b.closest('[data-linie]').remove(); renumber(); soon(); $('[data-config-adauga]', root).focus(); }
  });
  pdfBtn.addEventListener('click', async () => {
    msg.classList.remove('e-ok');
    if (!hash) { await calc(); if (!hash) return; }
    pdfBtn.disabled = true;
    const r = await post(cfg.routes.estimate, { ...payload(), hash, consent: agree.checked ? 1 : 0 }).catch(() => null);
    pdfBtn.disabled = false;
    if (!r) { msg.textContent = T.generic; return; }
    if (r.ok) {
      uuid = r.body.uuid; msg.classList.add('e-ok'); msg.textContent = r.body.message;
      $('[data-config-leg]', root).href = r.body.pdf_url; $('[data-config-leg]', root).textContent = `PDF ${r.body.number}`;
      dl.hidden = false; sendForm.hidden = false; track('estimare_generata');
    } else if (r.status === 409) { render(r.body.quote); msg.textContent = r.body.message; } else msg.textContent = firstError(r);
  });
  sendForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const m = $('[data-mesaj]', sendForm);
    m.classList.remove('e-ok');
    if (!sendForm.checkValidity()) { m.textContent = T.required; $(':invalid', sendForm).focus(); return; }
    const r = await post(cfg.routes.send.replace('__ID__', uuid), Object.fromEntries(new FormData(sendForm))).catch(() => null);
    if (r?.ok) { m.classList.add('e-ok'); m.textContent = r.body.message; $$('input, button', sendForm).forEach((x) => { x.disabled = true; }); track('generate_lead', { form: 'configurator' }); }
    else m.textContent = r ? firstError(r) : T.generic;
  });
  add(false); calc();
})();

/* ---------- Asistentul: codul se descarcă abia la prima deschidere ---------- */
(function assistant() {
  if (!cfg.assistant?.enabled) return;
  const ui = T.assistant || {};
  const btn = Object.assign(document.createElement('button'), { type: 'button', className: 'edors-buton' });
  btn.append(cfg.assistant.name, Object.assign(document.createElement('span'), { textContent: ui.badge || '' }));
  btn.setAttribute('aria-label', ui.open || cfg.assistant.name);
  btn.setAttribute('aria-haspopup', 'dialog');
  document.body.append(btn);
  let mod = null;
  btn.addEventListener('click', async () => {
    mod ??= await import('./edors.js');
    mod.open({ cfg, ui, post, track, button: btn });
  });
})();
