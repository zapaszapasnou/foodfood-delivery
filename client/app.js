'use strict';

const API_URL = 'http://food-delivery.test/api/v1';
const ORDER_STATUSES = ['pending', 'preparing', 'delivering', 'delivered', 'cancelled'];

/* ---------- i18n ---------- */
const I18N = {
  ru: { tab_menu:'Меню', tab_cart:'Корзина и заказ', tab_orders:'Мои заказы', tab_admin:'Админ-панель', login:'Вход', register:'Регистрация', logout:'Выход',
    search:'Поиск по названию', all_cats:'Все категории', min:'Мин', max:'Макс', sort_none:'Без сортировки', sort_price_asc:'Цена ↑', sort_price_desc:'Цена ↓',
    sort_name_asc:'Название А–Я', sort_name_desc:'Название Я–А', apply:'Применить', prev:'Назад', next:'Вперёд', cart:'Корзина', checkout:'Оформление заказа',
    address:'Адрес доставки', phone:'Телефон', comment:'Комментарий', total:'Итого', place_order:'Оформить заказ', add_dish:'Добавить блюдо', edit_dish:'Редактировать блюдо',
    name:'Название', description:'Описание', price:'Цена', category:'Категория', save:'Сохранить', cancel:'Отмена', dishes:'Блюда', all_orders:'Все заказы', client:'Клиент',
    status:'Статус', password:'Пароль', password2:'Повтор пароля', add:'В корзину', edit:'Изменить', del:'Удалить', empty_cart:'Корзина пуста', empty:'Ничего не найдено',
    page:'Страница', of:'из', found:'всего', confirm_del:'Удалить блюдо?', ordered:'Заказ оформлен', need_login:'Войдите, чтобы продолжить', order:'Заказ', saved:'Сохранено', deleted:'Удалено', role:'роль' },
  kk: { tab_menu:'Мәзір', tab_cart:'Себет және тапсырыс', tab_orders:'Менің тапсырыстарым', tab_admin:'Әкімші панелі', login:'Кіру', register:'Тіркелу', logout:'Шығу',
    search:'Атауы бойынша іздеу', all_cats:'Барлық санаттар', min:'Мин', max:'Макс', sort_none:'Сұрыптаусыз', sort_price_asc:'Баға ↑', sort_price_desc:'Баға ↓',
    sort_name_asc:'Атауы А–Я', sort_name_desc:'Атауы Я–А', apply:'Қолдану', prev:'Артқа', next:'Алға', cart:'Себет', checkout:'Тапсырысты рәсімдеу',
    address:'Жеткізу мекенжайы', phone:'Телефон', comment:'Пікір', total:'Барлығы', place_order:'Тапсырыс беру', add_dish:'Тағам қосу', edit_dish:'Тағамды өзгерту',
    name:'Атауы', description:'Сипаттамасы', price:'Бағасы', category:'Санат', save:'Сақтау', cancel:'Болдырмау', dishes:'Тағамдар', all_orders:'Барлық тапсырыстар', client:'Клиент',
    status:'Күйі', password:'Құпиясөз', password2:'Құпиясөзді қайталаңыз', add:'Себетке', edit:'Өзгерту', del:'Жою', empty_cart:'Себет бос', empty:'Ештеңе табылмады',
    page:'Бет', of:'/', found:'барлығы', confirm_del:'Тағамды жою керек пе?', ordered:'Тапсырыс рәсімделді', need_login:'Жалғастыру үшін кіріңіз', order:'Тапсырыс', saved:'Сақталды', deleted:'Жойылды', role:'рөлі' }
};
let lang = localStorage.getItem('lang') || 'ru';
const t = k => (I18N[lang] && I18N[lang][k]) || I18N.ru[k] || k;

/* ---------- state ---------- */
const state = {
  token: localStorage.getItem('token'),
  user: JSON.parse(localStorage.getItem('user') || 'null'),
  cart: JSON.parse(localStorage.getItem('cart') || '[]'),
  page: 1, meta: { current_page: 1, last_page: 1, total: 0 },
  dishes: [], tab: 'menu'
};

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
const money = n => Number(n).toLocaleString(lang === 'kk' ? 'kk-KZ' : 'ru-RU') + ' ₸';
const isAdmin = () => state.user && state.user.role === 'admin';

/* ---------- уведомления ---------- */
function notify(message, type = 'danger') {
  const el = document.createElement('div');
  el.className = `alert alert-${type} alert-dismissible fade show`;
  el.innerHTML = `${esc(message)}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
  $('#alerts').prepend(el);
  setTimeout(() => el.remove(), 6000);
}

/* ---------- ошибки валидации под полями ---------- */
function clearErrors(form) {
  $$('.is-invalid', form).forEach(i => i.classList.remove('is-invalid'));
  $$('[data-error]', form).forEach(d => (d.textContent = ''));
}
function showErrors(form, errors) {
  if (!form) return;
  Object.entries(errors || {}).forEach(([field, msgs]) => {
    const box = $(`[data-error="${field}"]`, form);
    const input = form.elements[field];
    if (input) input.classList.add('is-invalid');
    if (box) box.textContent = [].concat(msgs).join(' ');
  });
}

/* ---------- единая функция запросов ---------- */
async function apiRequest(endpoint, options = {}) {
  const { form, ...fetchOpts } = options;           // form — форма для вывода ошибок 422
  const headers = {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    'Accept-Language': lang === 'kk' ? 'kk' : 'ru',
    ...(fetchOpts.headers || {})
  };
  if (state.token) headers['Authorization'] = `Bearer ${state.token}`;
  if (fetchOpts.body && typeof fetchOpts.body !== 'string') fetchOpts.body = JSON.stringify(fetchOpts.body);

  let res;
  try {
    res = await fetch(API_URL + endpoint, { ...fetchOpts, headers });
  } catch (e) {
    notify('Сервер недоступен / Сервер қолжетімсіз');
    throw e;
  }
  const data = res.status === 204 ? null : await res.json().catch(() => null);

  if (res.ok) return data;

  if (res.status === 401) {
    clearSession();
    notify(data?.message || t('need_login'));
    renderAuth(); switchTab('menu');
    bootstrap.Modal.getOrCreateInstance($('#loginModal')).show();
  } else if (res.status === 422) {
    showErrors(form, data?.errors);
    if (!form) notify(data?.message || 'Validation error');
  } else if (res.status === 409) {
    notify(data?.message || 'Conflict');
  } else {
    notify(data?.message || `Error ${res.status}`);
  }
  const err = new Error(data?.message || `HTTP ${res.status}`);
  err.status = res.status; err.data = data;
  throw err;
}

/* ---------- сессия ---------- */
function clearSession() {
  localStorage.removeItem('token'); localStorage.removeItem('user'); localStorage.removeItem('cart');
  state.token = null; state.user = null; state.cart = [];
}
function saveSession(token, user) {
  state.token = token; state.user = user;
  localStorage.setItem('token', token); localStorage.setItem('user', JSON.stringify(user));
}
const formData = form => Object.fromEntries(new FormData(form).entries());

async function register(e) {
  e.preventDefault(); const f = e.target; clearErrors(f);
  try {
    const d = await apiRequest('/register', { method: 'POST', body: formData(f), form: f });
    saveSession(d.token ?? d.access_token, d.user);
    bootstrap.Modal.getInstance($('#registerModal')).hide(); f.reset(); afterAuth();
  } catch {}
}
async function login(e) {
  e.preventDefault(); const f = e.target; clearErrors(f);
  try {
    const d = await apiRequest('/login', { method: 'POST', body: formData(f), form: f });
    saveSession(d.token ?? d.access_token, d.user);
    bootstrap.Modal.getInstance($('#loginModal')).hide(); f.reset(); afterAuth();
  } catch {}
}
async function logout() {
  try { await apiRequest('/logout', { method: 'POST' }); } catch {}
  clearSession(); renderAuth(); renderCart(); switchTab('menu');
}
function afterAuth() { renderAuth(); renderCart(); switchTab('menu'); }

function renderAuth() {
  const logged = !!state.token;
  $$('.guest-only').forEach(el => el.classList.toggle('d-none', logged));
  $$('.auth-only').forEach(el => el.classList.toggle('d-none', !logged));
  $$('.admin-only').forEach(el => el.classList.toggle('d-none', !isAdmin()));
  const info = $('#userInfo');
  info.classList.toggle('d-none', !logged);
  if (logged && state.user) info.textContent = `${state.user.name} (${t('role')}: ${state.user.role})`;
}

/* ---------- вкладки ---------- */
function switchTab(tab) {
  if (['orders', 'admin'].includes(tab) && !state.token) return notify(t('need_login'), 'warning');
  if (tab === 'admin' && !isAdmin()) return;
  state.tab = tab;
  $$('#tabs .nav-link').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
  ['menu', 'cart', 'orders', 'admin'].forEach(n => $(`#tab-${n}`).classList.toggle('d-none', n !== tab));
  if (tab === 'menu') loadDishes();
  if (tab === 'cart') renderCart();
  if (tab === 'orders') loadMyOrders();
  if (tab === 'admin') loadAdmin();
}

/* ---------- меню ---------- */
async function loadCategories() {
  try {
    const d = await apiRequest('/categories');
    const list = d.data ?? d;
    $('#categoryFilter').innerHTML = `<option value="">${t('all_cats')}</option>` + list.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
    $('#dishCategory').innerHTML = list.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
  } catch {}
}

async function loadDishes() {
  const p = new URLSearchParams();
  Object.entries(formData($('#filterForm'))).forEach(([k, v]) => v !== '' && p.set(k, v));
  p.set('page', state.page);
  try {
    const d = await apiRequest('/dishes?' + p);
    const m = d.meta ?? d;
    state.dishes = d.data ?? d;
    state.meta = { current_page: m.current_page ?? 1, last_page: m.last_page ?? 1, total: m.total ?? state.dishes.length };
    renderDishes();
  } catch {}
}

function renderDishes() {
  $('#dishGrid').innerHTML = state.dishes.length ? state.dishes.map(d => `
    <div class="col-6 col-md-4 col-lg-3"><div class="card h-100 dish-card">
      ${d.image_url ? `<img class="dish-img card-img-top" src="${esc(d.image_url)}" alt="">` : '<div class="dish-img card-img-top"></div>'}
      <div class="card-body d-flex flex-column">
        <h6 class="card-title">${esc(d.name)}</h6>
        <p class="small text-muted flex-grow-1">${esc(d.description)}</p>
        <div class="d-flex justify-content-between align-items-center">
          <span class="price">${money(d.price)}</span>
          <button class="btn btn-sm btn-primary" data-add="${d.id}">${t('add')}</button>
        </div>
      </div></div></div>`).join('') : `<p class="text-muted">${t('empty')}</p>`;
  const { current_page, last_page, total } = state.meta;
  $('#pageInfo').textContent = `${t('page')} ${current_page} ${t('of')} ${last_page} · ${t('found')}: ${total}`;
  $('#prevPage').disabled = current_page <= 1;
  $('#nextPage').disabled = current_page >= last_page;
}

/* ---------- корзина (localStorage) ---------- */
const saveCart = () => localStorage.setItem('cart', JSON.stringify(state.cart));
function addToCart(id) {
  const dish = state.dishes.find(d => d.id == id); if (!dish) return;
  const item = state.cart.find(i => i.id == id);
  item ? item.qty++ : state.cart.push({ id: dish.id, name: dish.name, price: dish.price, qty: 1 });
  saveCart(); renderCart(); notify(`${dish.name} +1`, 'success');
}
function renderCart() {
  const box = $('#cartList');
  box.innerHTML = state.cart.length ? state.cart.map(i => `
    <div class="d-flex align-items-center gap-2 bg-white border rounded p-2 mb-2">
      <div class="flex-grow-1">${esc(i.name)}<div class="small text-muted">${money(i.price)}</div></div>
      <button class="btn btn-sm btn-outline-secondary" data-dec="${i.id}">−</button>
      <span>${i.qty}</span>
      <button class="btn btn-sm btn-outline-secondary" data-inc="${i.id}">+</button>
      <button class="btn btn-sm btn-outline-danger" data-rm="${i.id}">×</button>
    </div>`).join('') : `<p class="text-muted">${t('empty_cart')}</p>`;
  $('#cartTotal').textContent = money(state.cart.reduce((s, i) => s + i.price * i.qty, 0));
}
function cartAction(attr, id) {
  const i = state.cart.find(x => x.id == id); if (!i) return;
  if (attr === 'inc') i.qty++;
  if (attr === 'dec') i.qty--;
  if (attr === 'rm' || i.qty < 1) state.cart = state.cart.filter(x => x.id != id);
  saveCart(); renderCart();
}

async function placeOrder(e) {
  e.preventDefault(); const f = e.target; clearErrors(f);
  if (!state.token) return notify(t('need_login'), 'warning');
  if (!state.cart.length) return notify(t('empty_cart'), 'warning');
  try {
    await apiRequest('/orders', { method: 'POST', form: f, body: {
      ...formData(f), items: state.cart.map(i => ({ dish_id: i.id, quantity: i.qty }))
    }});
    state.cart = []; saveCart(); f.reset(); renderCart();
    notify(t('ordered'), 'success'); switchTab('orders');
  } catch {}
}

/* ---------- мои заказы ---------- */
async function loadMyOrders() {
  try {
    const d = await apiRequest('/orders');
    const orders = d.data ?? d;
    $('#myOrders').innerHTML = orders.length ? orders.map(o => `
      <div class="card mb-2"><div class="card-body">
        <div class="d-flex justify-content-between"><strong>${t('order')} #${o.id}</strong><span class="badge text-bg-secondary">${esc(o.status)}</span></div>
        <div class="small text-muted">${esc(o.created_at ?? '')} · ${esc(o.address ?? '')}</div>
        <ul class="mb-1 mt-2">${(o.items ?? []).map(i => `<li>${esc(i.dish?.name ?? i.name ?? i.dish_id)} × ${i.quantity}</li>`).join('')}</ul>
        <div class="fw-bold">${t('total')}: ${money(o.total ?? o.total_price ?? 0)}</div>
      </div></div>`).join('') : `<p class="text-muted">${t('empty')}</p>`;
  } catch {}
}

/* ---------- админка ---------- */
async function loadAdmin() { await Promise.all([loadAdminDishes(), loadAdminOrders()]); }

async function loadAdminDishes() {
  try {
    const d = await apiRequest('/dishes?per_page=100');
    state.adminDishes = d.data ?? d;
    $('#adminDishes').innerHTML = state.adminDishes.map(x => `
      <tr><td>${x.id}</td><td>${esc(x.name)}</td><td>${money(x.price)}</td>
      <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-edit="${x.id}">${t('edit')}</button>
      <button class="btn btn-sm btn-outline-danger" data-del="${x.id}">${t('del')}</button></td></tr>`).join('');
  } catch {}
}

async function loadAdminOrders() {
  try {
    const d = await apiRequest('/admin/orders');
    $('#adminOrders').innerHTML = (d.data ?? d).map(o => `
      <tr><td>${o.id}</td><td>${esc(o.user?.name ?? o.user_id)}</td><td>${money(o.total ?? o.total_price ?? 0)}</td>
      <td><select class="form-select form-select-sm" data-status="${o.id}">
        ${ORDER_STATUSES.map(s => `<option value="${s}" ${s === o.status ? 'selected' : ''}>${s}</option>`).join('')}
      </select></td></tr>`).join('');
  } catch {}
}

async function saveDish(e) {
  e.preventDefault(); const f = e.target; clearErrors(f);
  const body = formData(f); const id = body.id; delete body.id;
  try {
    await apiRequest(id ? `/dishes/${id}` : '/dishes', { method: id ? 'PUT' : 'POST', body, form: f });
    notify(t('saved'), 'success'); resetDishForm(); loadAdminDishes();
  } catch {}
}
function editDish(id) {
  const d = state.adminDishes.find(x => x.id == id); if (!d) return;
  const f = $('#dishForm');
  ['id', 'name', 'description', 'price', 'category_id', 'image_url'].forEach(k => f.elements[k] && (f.elements[k].value = d[k] ?? ''));
  $('#dishFormTitle').textContent = t('edit_dish');
}
function resetDishForm() { const f = $('#dishForm'); f.reset(); f.elements.id.value = ''; clearErrors(f); $('#dishFormTitle').textContent = t('add_dish'); }
async function deleteDish(id) {
  if (!confirm(t('confirm_del'))) return;
  try { await apiRequest(`/dishes/${id}`, { method: 'DELETE' }); notify(t('deleted'), 'success'); loadAdminDishes(); } catch {}
}
async function changeStatus(id, status) {
  try { await apiRequest(`/admin/orders/${id}/status`, { method: 'PATCH', body: { status } }); notify(t('saved'), 'success'); }
  catch { loadAdminOrders(); }
}

/* ---------- язык ---------- */
function applyLang() {
  document.documentElement.lang = lang === 'kk' ? 'kk' : 'ru';
  $$('[data-i18n]').forEach(el => (el.textContent = t(el.dataset.i18n)));
  $$('[data-i18n-ph]').forEach(el => (el.placeholder = t(el.dataset.i18nPh)));
  $('#lang').value = lang;
  renderAuth(); renderCart();
  if (state.dishes.length) renderDishes();
}

/* ---------- события ---------- */
document.addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  if (b.dataset.tab) switchTab(b.dataset.tab);
  if (b.dataset.add) addToCart(b.dataset.add);
  ['inc', 'dec', 'rm'].forEach(a => b.dataset[a] && cartAction(a, b.dataset[a]));
  if (b.dataset.edit) editDish(b.dataset.edit);
  if (b.dataset.del) deleteDish(b.dataset.del);
});
document.addEventListener('change', e => {
  if (e.target.dataset.status) changeStatus(e.target.dataset.status, e.target.value);
});
$('#filterForm').addEventListener('submit', e => { e.preventDefault(); state.page = 1; loadDishes(); });
$('#prevPage').addEventListener('click', () => { state.page--; loadDishes(); });
$('#nextPage').addEventListener('click', () => { state.page++; loadDishes(); });
$('#loginForm').addEventListener('submit', login);
$('#registerForm').addEventListener('submit', register);
$('#logoutBtn').addEventListener('click', logout);
$('#orderForm').addEventListener('submit', placeOrder);
$('#dishForm').addEventListener('submit', saveDish);
$('#resetDish').addEventListener('click', resetDishForm);
$('#lang').addEventListener('change', e => {
  lang = e.target.value; localStorage.setItem('lang', lang); applyLang(); loadCategories(); switchTab(state.tab);
});

/* ---------- старт ---------- */
(async function init() {
  applyLang();
  await loadCategories();
  if (state.token) {                      // обновить профиль и роль с сервера
    try { const u = await apiRequest('/user'); state.user = u.data ?? u; localStorage.setItem('user', JSON.stringify(state.user)); } catch {}
  }
  renderAuth(); switchTab('menu');
})();
