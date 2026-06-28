// ============================================================
// Cars E-Commerce — Main JavaScript (Axios-powered)
// ============================================================

const API = {
  cars:    'api/cars.php',
  auth:    'api/auth.php',
  orders:  'api/orders.php',
};

const http = axios.create({ baseURL: '', withCredentials: true });

// ─── STATE ───────────────────────────────────────────────────
const state = {
  cars: [], total: 0, page: 1, pages: 1, limit: 9,
  search: '', brand: '', fuel: '', trans: '',
  minPrice: 0, maxPrice: 999999999,
  sort: 'created_at', order: 'DESC',
  customer: null, cartCount: 0, wishCount: 0,
  settings: {},
};

// ─── TOAST ───────────────────────────────────────────────────
function toast(msg, type = 'info', dur = 3500) {
  const c = document.getElementById('toastContainer');
  if (!c) return;
  const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `<span class="toast-icon">${icons[type]||'ℹ️'}</span><span class="toast-msg">${msg}</span>`;
  c.appendChild(el);
  setTimeout(() => { el.style.opacity='0'; el.style.transform='translateX(-20px)'; el.style.transition='.3s'; setTimeout(()=>el.remove(),300); }, dur);
}

function loading(show) {
  const el = document.getElementById('loadingOverlay');
  if (el) el.style.display = show ? 'flex' : 'none';
}

// ─── FORMAT ──────────────────────────────────────────────────
function fPrice(n) {
  return new Intl.NumberFormat('ar-SA').format(n||0) + ' ج.س';
}
function fNum(n) {
  return new Intl.NumberFormat('ar-SA').format(n||0);
}
function fDate(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('ar-SA', { year:'numeric', month:'short', day:'numeric' });
}
function stars(r) {
  const full = Math.floor(r), half = r % 1 >= 0.5;
  let s = '';
  for (let i=0;i<5;i++) {
    if (i<full) s += '⭐';
    else if (i===full && half) s += '🌟';
    else s += '☆';
  }
  return s;
}
function statusBadge(st) {
  const map = { 'متاح':'available','محجوز':'reserved','مباع':'sold' };
  const lbl = { 'متاح':'متاح','محجوز':'محجوز','مباع':'مباع' };
  return `<span class="car-badge badge-${map[st]||'available'}">${lbl[st]||st}</span>`;
}

// ─── AUTH ─────────────────────────────────────────────────────
async function checkAuth() {
  try {
    const r = await http.get(API.auth, { params: { action: 'check' } });
    if (r.data.authenticated) {
      state.customer = r.data.customer;
      updateAuthUI(true);
      loadCartCount();
    } else {
      updateAuthUI(false);
    }
  } catch(e) { updateAuthUI(false); }
}

function updateAuthUI(loggedIn) {
  const loginBtn = document.getElementById('loginBtn');
  const userMenu = document.getElementById('userMenu');
  const userName = document.getElementById('userName');
  if (loggedIn && state.customer) {
    if (loginBtn) loginBtn.style.display = 'none';
    if (userMenu) { userMenu.style.display = 'flex'; }
    if (userName) userName.textContent = state.customer.full_name.split(' ')[0];
  } else {
    if (loginBtn) loginBtn.style.display = 'flex';
    if (userMenu) userMenu.style.display = 'none';
  }
}

async function logout() {
  try { await http.get(API.auth, { params: { action: 'logout' } }); } catch(e) {}
  state.customer = null;
  updateAuthUI(false);
  toast('تم تسجيل الخروج بنجاح', 'info');
  setTimeout(() => window.location.href = 'index.html', 800);
}

// ─── SETTINGS ────────────────────────────────────────────────
async function loadSettings() {
  try {
    const r = await http.get(API.cars, { params: { action: 'settings' } });
    if (r.data.success) {
      state.settings = r.data.data;
      document.querySelectorAll('.site-name').forEach(el => el.textContent = r.data.data.site_name || '');
      document.querySelectorAll('.site-phone').forEach(el => el.textContent = r.data.data.contact_phone || '');
      document.querySelectorAll('.site-email').forEach(el => el.textContent = r.data.data.contact_email || '');
    }
  } catch(e) {}
}

// ─── STATS ───────────────────────────────────────────────────
async function loadStats() {
  try {
    const r = await http.get(API.cars, { params: { action: 'stats' } });
    if (r.data.success) {
      const d = r.data.data;
      const setEl = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = fNum(v); };
      setEl('statCars', d.cars);
      setEl('statBrands', d.brands);
      setEl('statOrders', d.orders);
      setEl('statCustomers', d.customers);
    }
  } catch(e) {}
}

// ─── FEATURED CARS ───────────────────────────────────────────
async function loadFeatured() {
  try {
    const r = await http.get(API.cars, { params: { action: 'featured' } });
    const el = document.getElementById('featuredGrid');
    if (!el || !r.data.success) return;
    if (!r.data.data.length) { el.innerHTML = '<div class="empty"><div class="ei">🚗</div><h3>لا توجد سيارات مميزة</h3></div>'; return; }
    el.innerHTML = r.data.data.map(car => carCardHTML(car)).join('');
  } catch(e) {}
}

// ─── CARS LIST ────────────────────────────────────────────────
async function loadCars() {
  loading(true);
  try {
    const r = await http.get(API.cars, { params: {
      action: 'list', page: state.page, limit: state.limit,
      search: state.search, brand: state.brand, fuel: state.fuel,
      trans: state.trans, min_price: state.minPrice, max_price: state.maxPrice,
      sort: state.sort, order: state.order,
    }});
    if (r.data.success) {
      state.cars  = r.data.data;
      state.total = r.data.total;
      state.pages = r.data.pages;
      renderCarsGrid();
      renderPagination();
      const tc = document.getElementById('totalCount');
      if (tc) tc.textContent = `${fNum(state.total)} سيارة`;
    }
  } catch(e) { toast('فشل تحميل السيارات', 'error'); }
  finally { loading(false); }
}

// ─── CAR CARD HTML ────────────────────────────────────────────
function carCardHTML(car) {
  const img = car.image_url
    ? `<img src="${car.image_url}" alt="${car.brand} ${car.model}" loading="lazy" onerror="this.parentElement.innerHTML='<div class=car-img-placeholder>🚗</div>'">`
    : `<div class="car-img-placeholder">🚗</div>`;
  const rat = car.avg_rating > 0 ? `<span class="car-stars">${'⭐'.repeat(Math.round(car.avg_rating))}</span> <small>(${car.review_count})</small>` : '';
  return `
  <div class="car-card" data-id="${car.id}">
    <div class="car-img">
      ${img}
      ${statusBadge(car.status)}
      ${car.is_featured ? '<span class="car-badge badge-featured" style="top:12px;left:50px">⭐ مميزة</span>' : ''}
      <button class="car-wish-btn" onclick="toggleWish(${car.id},this)" title="إضافة للمفضلة">♥</button>
    </div>
    <div class="car-info">
      <div class="car-brand">${car.brand}</div>
      <div class="car-name">${car.model} ${car.year}</div>
      <div class="car-specs">
        <span class="spec">⛽ ${car.fuel_type}</span>
        <span class="spec">⚙️ ${car.transmission}</span>
        <span class="spec">📍 ${fNum(car.mileage)} كم</span>
        ${car.engine_size ? `<span class="spec">🔧 ${car.engine_size}</span>` : ''}
      </div>
      <div class="car-price-row">
        <div>
          <div class="car-price">${fPrice(car.price)}</div>
          ${rat}
        </div>
      </div>
      <div class="car-actions">
        <a href="car-detail.html?id=${car.id}" class="btn btn-outline btn-sm" style="flex:1;justify-content:center">التفاصيل</a>
        ${car.status === 'متاح' ? `<button class="btn btn-primary btn-sm" onclick="quickOrder(${car.id},'${car.brand} ${car.model}',${car.price})">احجز الآن</button>` : ''}
        <button class="btn btn-sm" style="background:var(--bg-light);border:1px solid var(--border)" onclick="addToCart(${car.id})" title="أضف للسلة">🛒</button>
      </div>
    </div>
  </div>`;
}

function renderCarsGrid() {
  const el = document.getElementById('carsGrid');
  if (!el) return;
  if (!state.cars.length) {
    el.innerHTML = '<div class="empty" style="grid-column:1/-1"><div class="ei">🚗</div><h3>لا توجد سيارات مطابقة</h3><p>حاول تغيير معايير البحث</p></div>';
    return;
  }
  el.innerHTML = state.cars.map(car => carCardHTML(car)).join('');
}

// ─── PAGINATION ──────────────────────────────────────────────
function renderPagination() {
  const el = document.getElementById('pagination');
  if (!el) return;
  let btns = `<button class="page-btn" onclick="goPage(${state.page-1})" ${state.page<=1?'disabled':''}>›</button>`;
  const s = Math.max(1, state.page-2), e = Math.min(state.pages, s+4);
  for (let i=s;i<=e;i++) btns += `<button class="page-btn ${i===state.page?'active':''}" onclick="goPage(${i})">${i}</button>`;
  btns += `<button class="page-btn" onclick="goPage(${state.page+1})" ${state.page>=state.pages?'disabled':''}>‹</button>`;
  el.innerHTML = btns;
}
function goPage(p) { if (p<1||p>state.pages) return; state.page=p; loadCars(); window.scrollTo({top:0,behavior:'smooth'}); }

// ─── FILTERS ─────────────────────────────────────────────────
let searchTimer;
function onSearch(v) { clearTimeout(searchTimer); searchTimer=setTimeout(()=>{ state.search=v; state.page=1; loadCars(); },400); }
function onBrand(v)  { state.brand=v; state.page=1; loadCars(); }
function onFuel(v)   { state.fuel=v;  state.page=1; loadCars(); }
function onTrans(v)  { state.trans=v; state.page=1; loadCars(); }
function onSort(v)   { const [s,o]=v.split(':'); state.sort=s; state.order=o||'DESC'; state.page=1; loadCars(); }

// ─── WISHLIST ────────────────────────────────────────────────
async function toggleWish(carId, btn) {
  if (!state.customer) { openLoginModal(); return; }
  const active = btn.classList.contains('active');
  try {
    if (active) {
      await http.post(`${API.orders}?action=wish_remove`, { car_id: carId });
      btn.classList.remove('active');
      toast('حُذف من المفضلة', 'info');
    } else {
      await http.post(`${API.orders}?action=wish_add`, { car_id: carId });
      btn.classList.add('active');
      toast('أُضيف إلى المفضلة ❤️', 'success');
    }
  } catch(e) { toast('حدث خطأ', 'error'); }
}

// ─── CART ────────────────────────────────────────────────────
async function addToCart(carId) {
  if (!state.customer) { openLoginModal(); return; }
  try {
    const r = await http.post(`${API.orders}?action=cart_add`, { car_id: carId });
    if (r.data.success) { toast('أُضيف إلى السلة 🛒', 'success'); loadCartCount(); }
    else toast(r.data.message, 'error');
  } catch(e) { toast('حدث خطأ', 'error'); }
}

async function loadCartCount() {
  if (!state.customer) return;
  try {
    const r = await http.get(`${API.orders}?action=cart_list`);
    if (r.data.success) {
      state.cartCount = r.data.count;
      document.querySelectorAll('.cart-count').forEach(el => { el.textContent = r.data.count; el.style.display = r.data.count > 0 ? 'flex' : 'none'; });
    }
  } catch(e) {}
}

// ─── QUICK ORDER MODAL ────────────────────────────────────────
function quickOrder(carId, carName, price) {
  if (!state.customer) { openLoginModal(); return; }
  const modal = document.getElementById('orderModal');
  if (!modal) return;
  document.getElementById('orderCarId').value    = carId;
  document.getElementById('orderCarName').textContent = carName;
  document.getElementById('orderCarPrice').textContent = fPrice(price);
  document.getElementById('orderPhone').value    = '';
  document.getElementById('orderNotes').value    = '';
  modal.style.display = 'flex';
}

async function submitOrder() {
  const carId = document.getElementById('orderCarId').value;
  const type  = document.getElementById('orderType').value;
  const phone = document.getElementById('orderPhone').value.trim();
  const notes = document.getElementById('orderNotes').value.trim();
  if (!phone) { toast('رقم الهاتف مطلوب', 'warning'); return; }
  const btn = document.getElementById('submitOrderBtn');
  if (btn) { btn.disabled=true; btn.textContent='جارٍ الإرسال...'; }
  try {
    const r = await http.post(`${API.orders}?action=place`, { car_id: carId, order_type: type, phone, notes });
    if (r.data.success) {
      toast(`✅ ${r.data.message} — رقم طلبك: ${r.data.order_number}`, 'success', 6000);
      closeModal('orderModal');
      setTimeout(() => loadCars(), 1000);
    } else { toast(r.data.message, 'error'); }
  } catch(e) { toast('فشل الإرسال — تحقق من الاتصال', 'error'); }
  finally { if (btn) { btn.disabled=false; btn.textContent='تأكيد الطلب'; } }
}

// ─── LOGIN MODAL ─────────────────────────────────────────────
function openLoginModal() {
  const m = document.getElementById('loginModal');
  if (m) m.style.display = 'flex';
}

async function handleLogin(e) {
  e.preventDefault();
  const f = e.target;
  const action = f.getAttribute('data-action') || 'login';
  const data = {
    email: f.email ? f.email.value : f.querySelector('[name=email]')?.value,
    password: f.password ? f.password.value : f.querySelector('[name=password]')?.value,
    full_name: f.full_name ? f.full_name.value : '',
    phone: f.phone ? f.phone.value : '',
  };
  const btn = f.querySelector('button[type=submit]');
  if (btn) { btn.disabled=true; btn.textContent='...'; }
  try {
    const r = await http.post(`${API.auth}?action=${action}`, data);
    if (r.data.success) {
      toast(r.data.message, 'success');
      state.customer = r.data.customer;
      updateAuthUI(true);
      closeModal('loginModal'); closeModal('registerModal');
      loadCartCount();
    } else { toast(r.data.message, 'error'); }
  } catch(e) { toast('فشل الاتصال', 'error'); }
  finally { if (btn) { btn.disabled=false; btn.textContent=action==='login'?'تسجيل الدخول':'إنشاء حساب'; } }
}

// ─── SEARCH SUGGESTIONS ──────────────────────────────────────
let suggestTimer;
async function onHeaderSearch(val) {
  clearTimeout(suggestTimer);
  const dd = document.getElementById('searchDropdown');
  if (!dd) return;
  if (val.length < 2) { dd.classList.remove('show'); return; }
  suggestTimer = setTimeout(async () => {
    try {
      const r = await http.get(API.cars, { params: { action: 'search', q: val } });
      if (!r.data.data.length) { dd.classList.remove('show'); return; }
      dd.innerHTML = r.data.data.map(c => `
        <a href="car-detail.html?id=${c.id}" class="search-item">
          ${c.image_url ? `<img src="${c.image_url}" alt="${c.brand}">` : '<div style="width:48px;text-align:center;font-size:24px">🚗</div>'}
          <div>
            <div style="font-weight:600;font-size:13px">${c.brand} ${c.model} ${c.year}</div>
            <div style="color:var(--primary);font-size:12px;font-weight:700">${fPrice(c.price)}</div>
          </div>
        </a>`).join('');
      dd.classList.add('show');
    } catch(e) {}
  }, 300);
}

// ─── BRANDS LOAD ─────────────────────────────────────────────
async function loadBrands() {
  try {
    const r = await http.get(API.cars, { params: { action: 'brands' } });
    const el = document.getElementById('brandsSelect');
    if (!el || !r.data.success) return;
    el.innerHTML = '<option value="">جميع الماركات</option>' +
      r.data.data.map(b => `<option value="${b.brand}">${b.brand} (${b.cnt})</option>`).join('');
  } catch(e) {}
}

// ─── UTILITIES ───────────────────────────────────────────────
function closeModal(id) { const m=document.getElementById(id); if(m) m.style.display='none'; }

document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) e.target.style.display='none';
  const dd = document.getElementById('searchDropdown');
  if (dd && !dd.contains(e.target) && !e.target.closest('.header-search')) dd.classList.remove('show');
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-overlay').forEach(m => m.style.display='none');
});
