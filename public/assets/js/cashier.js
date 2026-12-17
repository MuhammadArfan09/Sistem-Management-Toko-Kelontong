(function () {
  'use strict';

  const root = document.getElementById('pos');
  if (!root) return;

  const isOwner = root.dataset.owner === '1';
  const csrf = root.dataset.csrf || '';
  const $ = function (id) { return document.getElementById(id); };

  // ------------------------------------------------------------------ util
  function rp(n) { return (n < 0 ? '-' : '') + 'Rp' + Math.abs(Math.round(n)).toLocaleString('id-ID'); }
  function fmtQty(n) { return (Math.round(n * 1000) / 1000).toLocaleString('id-ID', { maximumFractionDigits: 3 }); }
  function parseQty(text) {
    const n = Number(String(text).trim().replace(',', '.'));
    return isFinite(n) && n > 0 ? n : 0;
  }
  function parseMoney(text) {
    const s = String(text || '').replace(/^\s*Rp\.?\s*/i, '').replace(/[.\s]/g, '');
    if (s === '') return 0;
    return /^\d{1,12}$/.test(s) ? parseInt(s, 10) : NaN;
  }
  // sama dengan backend: pembulatan ke Rupiah terdekat, bebas error float
  function lineTotal(qty, price) { return Math.floor((Math.round(qty * 1000) * price + 500) / 1000); }
  function newKey() {
    const a = new Uint8Array(16);
    (window.crypto || window.msCrypto).getRandomValues(a);
    return Array.from(a, function (b) { return b.toString(16).padStart(2, '0'); }).join('');
  }
  function el(tag, cls, text) {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
  }
  function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

  // ----------------------------------------------------------------- state
  let products = [];
  let byId = new Map();
  let state = { cart: [], discount: '', method: 'cash', received: '', key: newKey(), attempted: false,
                credit: false, customerId: '', customerName: '', due: '', down: '' };
  let customers = [];
  let busy = false;

  function save() {
    try { sessionStorage.setItem('pos_state', JSON.stringify(state)); } catch (e) { /* abaikan */ }
  }
  function restore() {
    try {
      const raw = sessionStorage.getItem('pos_state');
      if (!raw) return;
      const s = JSON.parse(raw);
      if (s && Array.isArray(s.cart) && typeof s.key === 'string') {
        state = {
          cart: s.cart.filter(function (l) { return l && typeof l.id === 'string'; })
                      .map(function (l) { return { id: l.id, qty: String(l.qty) }; }),
          discount: isOwner ? String(s.discount || '') : '',
          method: ['cash', 'transfer', 'qris'].indexOf(s.method) >= 0 ? s.method : 'cash',
          received: String(s.received || ''),
          key: s.key,
          attempted: !!s.attempted,
          credit: !!s.credit,
          customerId: String(s.customerId || ''),
          customerName: String(s.customerName || ''),
          due: String(s.due || ''),
          down: String(s.down || '')
        };
      }
    } catch (e) { /* abaikan */ }
  }

  // --------------------------------------------------------------- produk
  const searchEl = $('pos-search');
  const catEl = $('pos-category');
  const listEl = $('pos-products');
  const statusEl = $('pos-status');

  async function loadProducts() {
    try {
      const res = await fetch('/api/pos/products', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
      if (res.status === 401) { window.location.href = '/login'; return; }
      const json = await res.json();
      if (!json.ok) throw new Error(json.message || 'gagal');
      products = json.items;
      byId = new Map(products.map(function (p) { return [p.id, p]; }));
      fillCategories(json.categories);
      statusEl.textContent = '';
      renderProducts();
      renderCart();
    } catch (e) {
      statusEl.textContent = 'Tidak dapat memuat produk. Periksa koneksi internet lalu muat ulang halaman.';
    }
  }

  function filtered() {
    const q = searchEl.value.trim().toLowerCase();
    const cat = catEl.value;
    return products.filter(function (p) {
      if (cat && p.cat !== cat) return false;
      if (!q) return true;
      return (p.name + ' ' + p.sku + ' ' + p.barcode).toLowerCase().indexOf(q) >= 0;
    });
  }

  function renderProducts() {
    const rows = filtered();
    const LIMIT = 60;
    listEl.replaceChildren();
    rows.slice(0, LIMIT).forEach(function (p) {
      const out = p.stock <= 0;
      const b = el('button', 'rounded-xl border bg-white p-3 text-left hover:border-brand-600 disabled:cursor-not-allowed disabled:opacity-50 ' +
        (out ? 'border-slate-200' : 'border-slate-300'));
      b.type = 'button';
      b.disabled = out;
      b.appendChild(el('div', 'line-clamp-2 text-sm font-medium leading-snug', p.name));
      b.appendChild(el('div', 'mt-1 text-sm font-semibold text-brand-700', rp(p.price)));
      b.appendChild(el('div', 'mt-0.5 text-xs ' + (out ? 'text-red-700' : 'text-slate-500'),
        out ? 'Habis' : 'Stok ' + fmtQty(p.stock) + ' ' + p.unit));
      b.addEventListener('click', function () { addToCart(p.id); });
      listEl.appendChild(b);
    });
    if (!statusEl.textContent || /^Menampilkan|^Tidak ada/.test(statusEl.textContent)) {
      statusEl.textContent = rows.length === 0 ? 'Tidak ada produk yang cocok.'
        : (rows.length > LIMIT ? 'Menampilkan ' + LIMIT + ' dari ' + rows.length + ' produk. Persempit pencarian.' : '');
    }
  }

  function fillCategories(cats) {
    const keep = catEl.value;
    catEl.replaceChildren();
    const all = document.createElement('option');
    all.value = ''; all.textContent = 'Semua kategori';
    catEl.appendChild(all);
    (cats || []).forEach(function (c) {
      const o = document.createElement('option');
      o.value = c.id; o.textContent = c.name;
      catEl.appendChild(o);
    });
    catEl.value = keep;
  }

  searchEl.addEventListener('input', renderProducts);
  catEl.addEventListener('change', renderProducts);
  searchEl.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const q = searchEl.value.trim().toLowerCase();
    if (!q) return;
    let hit = products.filter(function (p) { return p.barcode.toLowerCase() === q || p.sku.toLowerCase() === q; });
    if (hit.length !== 1) {
      const f = filtered();
      if (f.length === 1) hit = f;
    }
    if (hit.length === 1) {
      addToCart(hit[0].id);
      searchEl.value = '';
      renderProducts();
    }
  });

  // -------------------------------------------------------------- keranjang
  function addToCart(id) {
    const p = byId.get(id);
    if (!p || p.stock <= 0) return;
    hideMessage();
    const line = state.cart.find(function (l) { return l.id === id; });
    if (line) {
      line.qty = fmtPlain(parseQty(line.qty) + 1);
    } else {
      state.cart.push({ id: id, qty: '1' });
    }
    renderCart();
    save();
  }
  function fmtPlain(n) { return String(Math.round(n * 1000) / 1000); }

  const cartEl = $('cart-items');
  const emptyEl = $('cart-empty');

  function renderCart() {
    // buang produk yang sudah tidak ada/nonaktif
    state.cart = state.cart.filter(function (l) { return byId.has(l.id); });

    cartEl.replaceChildren();
    state.cart.forEach(function (l) {
      const p = byId.get(l.id);
      const li = el('li', 'px-4 py-3');
      const top = el('div', 'flex items-start justify-between gap-2');
      const name = el('div', 'min-w-0');
      name.appendChild(el('div', 'text-sm font-medium leading-snug', p.name));
      name.appendChild(el('div', 'text-xs text-slate-500', rp(p.price) + ' / ' + p.unit));
      const del = el('button', 'rounded-lg px-2 py-1 text-sm text-red-700 hover:bg-red-50', 'Hapus');
      del.type = 'button';
      del.setAttribute('aria-label', 'Hapus ' + p.name);
      del.addEventListener('click', function () {
        state.cart = state.cart.filter(function (x) { return x.id !== l.id; });
        renderCart(); save();
      });
      top.appendChild(name);
      top.appendChild(del);

      const bottom = el('div', 'mt-2 flex items-center justify-between gap-2');
      const ctl = el('div', 'flex items-center gap-1');
      const minus = el('button', 'h-10 w-10 rounded-lg border border-slate-300 text-lg hover:bg-slate-50', '−');
      const plus = el('button', 'h-10 w-10 rounded-lg border border-slate-300 text-lg hover:bg-slate-50', '+');
      minus.type = plus.type = 'button';
      minus.setAttribute('aria-label', 'Kurangi'); plus.setAttribute('aria-label', 'Tambah');
      const input = el('input', 'h-10 w-16 rounded-lg border border-slate-300 text-center focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100');
      input.type = 'text';
      input.inputMode = p.decimal ? 'decimal' : 'numeric';
      input.value = l.qty.replace('.', ',');
      input.setAttribute('aria-label', 'Jumlah ' + p.name);
      ctl.appendChild(minus); ctl.appendChild(input); ctl.appendChild(plus);
      ctl.appendChild(el('span', 'ml-1 text-xs text-slate-500', p.unit));

      const sub = el('div', 'text-sm font-semibold');
      bottom.appendChild(ctl);
      bottom.appendChild(sub);

      const warn = el('div', 'mt-1 hidden text-xs text-red-700');

      function refreshLine() {
        const q = parseQty(l.qty);
        sub.textContent = rp(lineTotal(q, p.price));
        let msg = '';
        if (q <= 0) msg = 'Jumlah harus lebih dari 0.';
        else if (!p.decimal && Math.abs(q - Math.round(q)) > 1e-9) msg = 'Produk ini hanya bilangan bulat.';
        else if (q > p.stock + 1e-9) msg = 'Melebihi stok (' + fmtQty(p.stock) + ' ' + p.unit + ').';
        warn.textContent = msg;
        warn.classList.toggle('hidden', msg === '');
        input.classList.toggle('border-red-400', msg !== '');
      }

      input.addEventListener('input', function () {
        l.qty = input.value.trim().replace(',', '.');
        refreshLine(); updateTotals(); save();
      });
      minus.addEventListener('click', function () {
        const q = parseQty(l.qty) - 1;
        if (q <= 0) { state.cart = state.cart.filter(function (x) { return x.id !== l.id; }); }
        else { l.qty = fmtPlain(q); }
        renderCart(); save();
      });
      plus.addEventListener('click', function () {
        l.qty = fmtPlain(parseQty(l.qty) + 1);
        renderCart(); save();
      });

      li.appendChild(top); li.appendChild(bottom); li.appendChild(warn);
      cartEl.appendChild(li);
      refreshLine();
    });

    emptyEl.classList.toggle('hidden', state.cart.length > 0);
    cartEl.classList.toggle('hidden', state.cart.length === 0);
    updateTotals();
  }

  // ------------------------------------------------------------------ total
  const subEl = $('cart-subtotal');
  const totalEl = $('cart-total');
  const discEl = $('discount-input');
  const recvEl = $('received-input');
  const cashBox = $('cash-box');
  const changeLabel = $('change-label');
  const changeValue = $('change-value');
  const payBtn = $('pay-btn');
  const quickEl = $('quick-amounts');

  function computeTotals() {
    let subtotal = 0;
    let linesOk = state.cart.length > 0;
    state.cart.forEach(function (l) {
      const p = byId.get(l.id);
      const q = parseQty(l.qty);
      if (!p || q <= 0 || q > p.stock + 1e-9 || (!p.decimal && Math.abs(q - Math.round(q)) > 1e-9)) linesOk = false;
      if (p) subtotal += lineTotal(q, p.price);
    });
    let discount = isOwner ? parseMoney(state.discount) : 0;
    let discountOk = !isNaN(discount) && discount <= subtotal;
    if (!discountOk) discount = 0;
    const total = subtotal - discount;
    return { subtotal: subtotal, discount: discount, total: total, ok: linesOk && discountOk && total > 0 };
  }

  function updateTotals() {
    const t = computeTotals();
    subEl.textContent = rp(t.subtotal);
    totalEl.textContent = rp(t.total);
    if (discEl) discEl.classList.toggle('border-red-400', !(!isNaN(parseMoney(state.discount)) && parseMoney(state.discount) <= t.subtotal));

    const isCash = state.method === 'cash' && !state.credit;
    cashBox.classList.toggle('hidden', !isCash);
    $('credit-box').classList.toggle('hidden', !state.credit);
    $('method-legend').textContent = state.credit ? 'Metode uang muka (jika ada)' : 'Metode pembayaran';
    $('pay-label').textContent = state.credit ? 'Simpan sebagai bon' : 'Bayar';
    $('credit-toggle').checked = state.credit;

    let payable = t.ok;
    if (state.credit) {
      const down = state.down.trim() === '' ? 0 : parseMoney(state.down);
      const downOk = !isNaN(down) && down >= 0 && down < t.total;
      $('down-input').classList.toggle('border-red-400', !downOk);
      $('credit-left').textContent = rp(t.total - (downOk ? down : 0));
      $('cust-chosen').textContent = state.customerId ? 'Dipilih: ' + state.customerName : 'Belum memilih pelanggan.';
      $('cust-chosen').className = 'mt-1 text-sm font-medium ' + (state.customerId ? 'text-green-800' : 'text-red-700');
      payable = payable && downOk && state.customerId !== '';
    }
    if (isCash) {
      const received = parseMoney(state.received);
      const have = !isNaN(received) ? received : 0;
      const diff = have - t.total;
      changeLabel.textContent = diff < 0 ? 'Kurang' : 'Kembalian';
      changeValue.textContent = rp(Math.abs(diff));
      changeValue.className = 'font-semibold ' + (diff < 0 ? 'text-red-700' : 'text-green-700');
      payable = payable && !isNaN(received) && received >= t.total;
      renderQuick(t.total);
    }
    payBtn.disabled = busy || !payable;
  }

  function renderQuick(total) {
    quickEl.replaceChildren();
    if (total <= 0) return;
    const opts = [total];
    [20000, 50000, 100000, 200000].forEach(function (n) { if (n >= total && opts.indexOf(n) < 0) opts.push(n); });
    opts.slice(0, 4).forEach(function (n) {
      const b = el('button', 'rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50', n === total ? 'Uang pas' : rp(n));
      b.type = 'button';
      b.addEventListener('click', function () {
        state.received = String(n);
        recvEl.value = String(n);
        updateTotals(); save();
      });
      quickEl.appendChild(b);
    });
  }

  if (discEl) discEl.addEventListener('input', function () { state.discount = discEl.value; updateTotals(); save(); });
  recvEl.addEventListener('input', function () { state.received = recvEl.value; updateTotals(); save(); });
  document.querySelectorAll('input[name="method"]').forEach(function (r) {
    r.addEventListener('change', function () { state.method = r.value; updateTotals(); save(); });
  });
  // ------------------------------------------------------------------ bon
  const custSearch = $('cust-search');
  const custSelect = $('cust-select');

  function renderCustomers() {
    const q = custSearch.value.trim().toLowerCase();
    custSelect.replaceChildren();
    customers.filter(function (c) { return !q || (c.name + ' ' + c.phone).toLowerCase().indexOf(q) >= 0; })
      .slice(0, 50).forEach(function (c) {
        const o = el('option', '', c.name + (c.phone ? ' · ' + c.phone : ''));
        o.value = c.id;
        if (c.id === state.customerId) o.selected = true;
        custSelect.appendChild(o);
      });
  }
  async function loadCustomers() {
    try {
      const res = await fetch('/api/pos/customers', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
      const json = await res.json();
      if (json.ok) { customers = json.items; renderCustomers(); }
    } catch (e) { /* daftar kosong; kasir bisa mencoba lagi dengan mencentang ulang */ }
  }
  function chooseCustomer(id, name) { state.customerId = id; state.customerName = name; updateTotals(); save(); }

  $('credit-toggle').addEventListener('change', function () {
    state.credit = this.checked;
    if (state.credit && customers.length === 0) loadCustomers();
    updateTotals(); save();
  });
  custSearch.addEventListener('input', renderCustomers);
  custSelect.addEventListener('change', function () {
    const c = customers.filter(function (x) { return x.id === custSelect.value; })[0];
    if (c) chooseCustomer(c.id, c.name);
  });
  $('due-input').addEventListener('input', function () { state.due = this.value; save(); });
  $('down-input').addEventListener('input', function () { state.down = this.value; updateTotals(); save(); });
  $('cust-new-toggle').addEventListener('click', function () { $('cust-new').classList.toggle('hidden'); });
  $('cust-new-save').addEventListener('click', async function () {
    const btn = this, errEl = $('cust-new-error');
    errEl.className = 'hidden';
    btn.disabled = true;
    try {
      const res = await fetch('/api/customers', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ customer_name: $('cust-new-name').value, phone: $('cust-new-phone').value })
      });
      const json = await res.json().catch(function () { return null; });
      if (res.status === 401) { window.location.href = '/login'; return; }
      if (json && json.ok) {
        customers.push(json.customer);
        customers.sort(function (a, b) { return a.name.toLowerCase() < b.name.toLowerCase() ? -1 : 1; });
        chooseCustomer(json.customer.id, json.customer.name);
        custSearch.value = '';
        renderCustomers();
        $('cust-new-name').value = ''; $('cust-new-phone').value = '';
        $('cust-new').classList.add('hidden');
      } else {
        const msgs = json && json.errors ? Object.keys(json.errors).map(function (k) { return json.errors[k]; }) : [(json && json.message) || 'Gagal menyimpan pelanggan.'];
        errEl.textContent = msgs.join(' ');
        errEl.className = 'text-sm text-red-700';
      }
    } catch (e) {
      errEl.textContent = 'Koneksi terputus. Coba lagi.';
      errEl.className = 'text-sm text-red-700';
    } finally { btn.disabled = false; }
  });

  $('clear-btn').addEventListener('click', function () {
    if (state.cart.length && !window.confirm('Kosongkan keranjang?')) return;
    resetTransaction(); searchEl.focus();
  });

  function resetTransaction() {
    state = { cart: [], discount: '', method: state.method, received: '', key: newKey(), attempted: false,
              credit: false, customerId: '', customerName: '', due: '', down: '' };
    if (discEl) discEl.value = '';
    recvEl.value = '';
    $('due-input').value = ''; $('down-input').value = '';
    hideMessage();
    renderCart(); save();
  }

  // ------------------------------------------------------------- pesan/status
  const msgEl = $('pos-message');
  function showMessage(kind, lines) {
    msgEl.className = 'rounded-lg border px-3 py-2 text-sm ' + (kind === 'error'
      ? 'border-red-200 bg-red-50 text-red-800'
      : 'border-amber-200 bg-amber-50 text-amber-800');
    msgEl.replaceChildren();
    (Array.isArray(lines) ? lines : [lines]).forEach(function (t) { msgEl.appendChild(el('div', '', t)); });
  }
  function hideMessage() { msgEl.className = 'hidden'; msgEl.replaceChildren(); }

  // ------------------------------------------------------------------ bayar
  function goReceipt(saleId) {
    try { sessionStorage.removeItem('pos_state'); } catch (e) { /* abaikan */ }
    window.location.href = '/sales/receipt?id=' + encodeURIComponent(saleId) + '&new=1';
  }

  // true/false = jawaban pasti dari server; null = server tidak terjangkau
  async function checkSaved(key) {
    for (let i = 0; i < 3; i++) {
      try {
        const res = await fetch('/api/sales/status?key=' + encodeURIComponent(key), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        if (res.status === 401) { window.location.href = '/login'; return null; }
        const json = await res.json();
        if (json.ok) return json.found ? json.sale_id : false;
      } catch (e) { /* coba lagi */ }
      await sleep(1500);
    }
    return null;
  }

  async function pay() {
    if (busy) return;
    const t = computeTotals();
    if (!t.ok) return;
    busy = true;
    payBtn.disabled = true;
    $('pay-label').textContent = 'Menyimpan...';
    hideMessage();

    try {
      // Percobaan sebelumnya tidak jelas hasilnya? Pastikan dulu agar tidak ganda.
      if (state.attempted) {
        const saved = await checkSaved(state.key);
        if (typeof saved === 'string') { goReceipt(saved); return; }
        if (saved === null) {
          showMessage('warn', ['Belum bisa memastikan transaksi sebelumnya tersimpan atau belum.',
            'Periksa koneksi internet, lalu tekan Bayar lagi. Jika ragu, cek menu Riwayat Transaksi.']);
          return;
        }
        state.key = newKey(); state.attempted = false; save(); // pasti belum tersimpan
      }

      const payload = {
        idempotency_key: state.key,
        items: state.cart.map(function (l) { return { product_id: l.id, quantity: l.qty }; }),
        discount_amount: isOwner ? state.discount : '',
        payment_method: state.method,
        amount_received: state.method === 'cash' && !state.credit ? state.received : ''
      };
      if (state.credit) {
        payload.credit = true;
        payload.customer_id = state.customerId;
        payload.due_date = state.due;
        payload.down_payment = state.down;
      }
      state.attempted = true; save();

      let res, json = null;
      try {
        res = await fetch('/api/sales', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
          body: JSON.stringify(payload)
        });
        json = await res.json().catch(function () { return null; });
      } catch (netErr) {
        showMessage('warn', ['Koneksi terputus saat menyimpan. Transaksi mungkin sudah tersimpan.',
          'Tekan Bayar lagi untuk memeriksa; aman, tidak akan tercatat dua kali.']);
        return;
      }

      if (res.status === 401) { window.location.href = '/login'; return; }
      if (json && json.ok) { goReceipt(json.sale_id); return; }

      if (res.status === 422 && json) {
        // ditolak sebelum ada yang tersimpan: aman memakai kunci baru
        state.attempted = false; state.key = newKey(); save();
        const lines = Object.keys(json.errors || {}).map(function (k) { return json.errors[k]; });
        showMessage('error', lines.length ? lines : (json.message || 'Transaksi ditolak.'));
        loadProducts();
        return;
      }
      if (res.status === 419) {
        state.attempted = false; save();
        showMessage('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman (keranjang tetap tersimpan).');
        return;
      }
      showMessage('warn', [(json && json.message) || 'Transaksi gagal disimpan.',
        'Tekan Bayar lagi untuk memeriksa status; aman, tidak akan tercatat dua kali.']);
    } finally {
      busy = false;
      payBtn.replaceChildren(el('span', '', ''));
      payBtn.firstChild.id = 'pay-label';
      updateTotals();
    }
  }
  payBtn.addEventListener('click', pay);

  // ------------------------------------------------------------------ mulai
  restore();
  if (discEl) discEl.value = state.discount;
  recvEl.value = state.received;
  document.querySelectorAll('input[name="method"]').forEach(function (r) { r.checked = (r.value === state.method); });
  $('due-input').value = state.due;
  $('down-input').value = state.down;
  $('due-input').min = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  if (state.credit) loadCustomers();
  loadProducts();
})();
