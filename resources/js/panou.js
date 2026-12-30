// Panoul eDoors: meniu mobil, confirmări, Kanban (tragere + alternativă din tastatură prin lista de stări).
const token = document.querySelector('meta[name="csrf-token"]')?.content;

const btn = document.querySelector('.p-meniu-btn');
btn?.addEventListener('click', () => {
  const open = document.getElementById('p-meniu').classList.toggle('e-deschis');
  btn.setAttribute('aria-expanded', String(open));
});

document.querySelectorAll('form[data-confirma]').forEach((f) => f.addEventListener('submit', (e) => {
  if (!window.confirm(f.dataset.confirma)) e.preventDefault();
}));

async function setStatus(url, status) {
  const r = await fetch(url, { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ status }) });
  if (!r.ok) throw new Error(String(r.status));
}

const board = document.querySelector('[data-kanban]');
if (board) {
  const recount = () => board.querySelectorAll('.p-kol').forEach((k) => { k.querySelector('h2 span').textContent = k.querySelectorAll('.p-kcard').length; });
  const move = async (card, status) => {
    const from = card.closest('.p-kol');
    const to = board.querySelector(`.p-kol[data-stare="${CSS.escape(status)}"]`);
    if (!to || to === from) return;
    to.querySelector('ul').prepend(card);
    const sel = card.querySelector('[data-kanban-stare]');
    if (sel) sel.value = status;
    recount();
    try { await setStatus(card.dataset.url, status); } catch (e) {
      from.querySelector('ul').prepend(card);
      if (sel) sel.value = from.dataset.stare;
      recount();
      window.alert('Starea nu a putut fi salvată. Reîncarcă pagina și încearcă din nou.');
    }
  };
  let dragged = null;
  board.addEventListener('dragstart', (e) => { dragged = e.target.closest('.p-kcard'); e.dataTransfer.effectAllowed = 'move'; });
  board.addEventListener('dragover', (e) => { const k = e.target.closest('.p-kol'); if (k && dragged) { e.preventDefault(); k.classList.add('p-kol--tinta'); } });
  board.addEventListener('dragleave', (e) => e.target.closest('.p-kol')?.classList.remove('p-kol--tinta'));
  board.addEventListener('drop', (e) => { const k = e.target.closest('.p-kol'); if (k && dragged) { e.preventDefault(); k.classList.remove('p-kol--tinta'); move(dragged, k.dataset.stare); dragged = null; } });
  board.addEventListener('change', (e) => { const s = e.target.closest('[data-kanban-stare]'); if (s) move(s.closest('.p-kcard'), s.value); });
}
