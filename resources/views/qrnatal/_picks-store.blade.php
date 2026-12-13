<script>
/* Penyimpanan pilihan di browser (hanya ID file). Dipakai galeri dan halaman Pilihan saya. */
window.QNPicks = (function () {
  const KEY = 'qn_picks_v1', MAX = 3000;
  let mem = []; const subs = [];
  function load() {
    try {
      const a = JSON.parse(localStorage.getItem(KEY) || '[]');
      return Array.isArray(a) ? a.map(Number).filter(n => n > 0) : [];
    } catch (e) { return mem; } // penyimpanan diblokir: pakai memori halaman
  }
  function save(a) {
    mem = a;
    try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {}
    subs.forEach(f => f());
  }
  window.addEventListener('storage', e => { if (e.key === KEY) subs.forEach(f => f()); });
  const api = {
    all: () => load(),
    count: () => load().length,
    has: id => load().includes(+id),
    add(ids) {
      const cur = load(), set = new Set(cur); let n = 0;
      (Array.isArray(ids) ? ids : [ids]).forEach(i => { i = +i; if (i > 0 && !set.has(i) && cur.length < MAX) { cur.push(i); set.add(i); n++; } });
      if (n) save(cur);
      return n;
    },
    remove(ids) {
      const rm = new Set((Array.isArray(ids) ? ids : [ids]).map(Number));
      const cur = load(), next = cur.filter(i => !rm.has(i));
      if (next.length !== cur.length) save(next);
    },
    toggle(id) { id = +id; if (api.has(id)) api.remove(id); else api.add(id); },
    clear() { save([]); },
    onChange(f) { subs.push(f); }
  };
  return api;
})();
</script>
