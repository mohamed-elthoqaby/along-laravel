/* ==========================================================================
   Along — JavaScript صفحات الواجهة (بدون Backend)
   كل دالة مسؤولة عن وظيفة واحدة، ولو عنصرها مش في الصفحة بتخرج على طول.
   ========================================================================== */

// وحدات كل حجم شنطة (نفس قاعدة النظام)
const LUGGAGE_UNITS = { NONE: 0, SMALL: 1, MEDIUM: 2, LARGE: 3 };

document.addEventListener('DOMContentLoaded', () => {
  fillDates();
  setupSheets();
  setupSearch();
  setupRidesMode();
  setupDetails();
  setupPublish();
  setupChat();
  setupVehicle();
  setupAuth();
  setupMapTools();
});

/* ---------- أدوات مشتركة ---------- */

// التحقق من الفورم بطريقة Bootstrap: class "was-validated" يظهر رسائل الخطأ
function isValid(form) {
  const valid = form.checkValidity();
  form.classList.add('was-validated');
  return valid;
}

// تاريخ الرحلات التجريبية = بكرة
function fillDates() {
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  const text = tomorrow.toLocaleDateString('ar-EG', { day: 'numeric', month: 'long' });
  document.querySelectorAll('.js-date').forEach((el) => { el.textContent = text; });
}

// المسافة بالكيلومتر بين نقطتين (معادلة Haversine، نفس المستخدمة في النظام)
function distanceKm(lat1, lng1, lat2, lng2) {
  const toRad = (deg) => (deg * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLng = toRad(lng2 - lng1);
  const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
  return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

// في الموبايل: الضغط على المقبض يكبّر اللوحة أو يصغّرها
function setupSheets() {
  document.querySelectorAll('.sheet-handle').forEach((handle) => {
    handle.addEventListener('click', () => handle.parentElement.classList.toggle('expanded'));
  });
}

/* ---------- الرئيسية: البحث والفلترة ---------- */
function setupSearch() {
  const form = document.getElementById('search-form');
  if (!form) return;

  const list = document.getElementById('rides-list');
  const cards = [...list.querySelectorAll('.ride-card')];
  const chips = document.querySelectorAll('[data-city]');
  const sort = document.getElementById('sort');
  const includeFull = document.getElementById('include-full');
  let city = { lat: 30.5877, lng: 31.502 }; // الزقازيق

  if (!document.getElementById('detail-panel')) initMap([city.lng, city.lat], 9.5);

  function render() {
    const from = form.from.value.trim();
    const to = form.to.value.trim();
    const radius = Number(form.radius.value);

    const visible = cards.filter((card) => {
      // لو المستخدم كتب "من" نبحث بالاسم، وإلا نبحث حول المدينة المختارة
      const near = from !== '' || distanceKm(city.lat, city.lng, card.dataset.lat, card.dataset.lng) <= radius;
      const matches = card.dataset.from.includes(from) && card.dataset.to.includes(to) &&
        (includeFull.checked || Number(card.dataset.seats) > 0);
      card.classList.toggle('d-none', !(near && matches));
      return near && matches;
    });

    visible.sort((a, b) => (sort.value === 'price' ? a.dataset.price - b.dataset.price : a.dataset.id - b.dataset.id));
    visible.forEach((card) => list.append(card)); // إعادة الترتيب

    document.getElementById('rides-count').textContent = visible.length;
    document.getElementById('no-rides').classList.toggle('d-none', visible.length > 0);
    if (!document.getElementById('detail-panel')) showPriceMarkers(visible);
  }

  function chooseCity(chip) {
    chips.forEach((c) => c.classList.toggle('active', c === chip));
    city = { lat: Number(chip.dataset.lat), lng: Number(chip.dataset.lng) };
    document.getElementById('origin-city').textContent = chip.dataset.city;
    form.from.value = '';
    form.to.value = '';
    moveMap(city.lng, city.lat, 10);
    render();
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault(); // منع إعادة تحميل الصفحة
    render();
  });
  chips.forEach((chip) => chip.addEventListener('click', () => chooseCity(chip)));
  document.getElementById('apply-filters').addEventListener('click', render);

  document.querySelectorAll('.quick-route').forEach((button) => {
    button.addEventListener('click', () => {
      form.from.value = button.dataset.from;
      form.to.value = button.dataset.to;
      render();
    });
  });

  document.getElementById('swap-btn').addEventListener('click', () => {
    [form.from.value, form.to.value] = [form.to.value, form.from.value];
    render();
  });

  cards.forEach((card) => {
    card.addEventListener('click', () => { window.location.href = `ride-details.html?ride=${card.dataset.id}`; });
  });

  render();
}

/* ---------- index.html?mode=rides يعرض لوحة "رحلاتي" ---------- */
function setupRidesMode() {
  const panel = document.getElementById('rides-panel');
  if (!panel || new URLSearchParams(location.search).get('mode') !== 'rides') return;

  document.getElementById('search-panel').classList.add('d-none');
  panel.classList.remove('d-none');
  panel.classList.add('expanded');
  document.querySelectorAll('[data-nav]').forEach((link) => {
    link.classList.toggle('active', link.dataset.nav === 'rides');
  });
}

/* ---------- تفاصيل الرحلة: المقاعد والسعر وفحص الشنطة ---------- */
function setupDetails() {
  const form = document.getElementById('booking-form');
  if (!form) return;

  // بيانات الرحلة المختارة من بطاقتها (ride-details.html?ride=3)
  const id = new URLSearchParams(location.search).get('ride') || '1';
  const card = document.querySelector(`.ride-card[data-id="${id}"]`) || document.querySelector('.ride-card');
  card.classList.add('selected');

  const basePrice = Number(card.dataset.price);
  const available = Number(card.dataset.seats);
  const instant = card.querySelector('.chip-info') !== null;
  const usedUnits = card.dataset.id === '4' ? 2 : 5; // وحدات مشغولة من سعة 7
  const capacity = 7;
  let seats = 1;
  let price = basePrice;

  // ملء لوحة التفاصيل
  const [fromText, toText] = [card.dataset.from, card.dataset.to];
  document.getElementById('d-title').textContent = `${fromText} ← ${toText}`;
  document.getElementById('d-driver').textContent = card.querySelector('.fw-bold').textContent;
  document.getElementById('d-time').textContent = card.querySelector('.ride-time').textContent;
  document.getElementById('d-seats').textContent = available > 0 ? `${available} من 3 مقاعد متاحة` : 'مكتملة • قائمة الانتظار';
  document.getElementById('d-instant').classList.toggle('d-none', !instant);
  document.getElementById('d-used').textContent = usedUnits;
  document.getElementById('d-tags').replaceChildren(
    ...[...card.querySelectorAll('.chip-muted')].map((chip) => chip.cloneNode(true)),
  );

  function update() {
    const size = form.querySelector('input[name="luggage"]:checked').value;
    const total = usedUnits + LUGGAGE_UNITS[size];
    const percent = Math.round((total / capacity) * 100);

    // حتى 80% مريحة، حتى 100% ضيقة، أكثر من ذلك مرفوضة
    let state = { color: 'success', text: 'تتسع بسهولة' };
    if (percent > 100) state = { color: 'danger', text: 'تتجاوز سعة الشنطة' };
    else if (percent > 80) state = { color: 'warning', text: 'المساحة ضيقة' };

    document.getElementById('fit-box').className = `fit-box fit-${state.color} mt-3`;
    document.getElementById('fit-text').textContent = `${state.text} (${percent}%) — ${total} من ${capacity} وحدات.`;
    const bar = document.getElementById('fit-bar');
    bar.className = `progress-bar bg-${state.color}`;
    bar.style.width = `${Math.min(percent, 100)}%`;

    document.getElementById('seats').textContent = seats;
    document.getElementById('price').textContent = price;
    document.getElementById('total').textContent = seats * price;

    const button = document.getElementById('book-btn');
    button.disabled = percent > 100;
    if (percent > 100) button.textContent = 'تتجاوز سعة الشنطة — اختر حقيبة أصغر';
    else if (available === 0) button.textContent = 'انضم لقائمة الانتظار';
    else if (instant && price === basePrice) button.textContent = `حجز فوري • ${seats * price} ج.م`;
    else button.textContent = `طلب حجز مقعد • ${seats * price} ج.م`;
  }

  // أزرار + و − للمقاعد والسعر
  form.querySelectorAll('[data-step]').forEach((button) => {
    button.addEventListener('click', () => {
      const delta = Number(button.dataset.delta);
      if (button.dataset.step === 'seats') seats = Math.min(Math.max(seats + delta, 1), available || 3);
      else price = Math.max(price + delta, 0);
      update();
    });
  });
  form.addEventListener('change', update);

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    let message = `تم إرسال طلبك بسعر ${price} ج.م للمقعد. حالة الطلب: PENDING في انتظار موافقة السائق.`;
    if (available === 0) message = 'تم الانضمام لقائمة الانتظار. حالة الطلب: WAITING.';
    else if (instant && price === basePrice) message = 'تم تأكيد الحجز الفوري. حالة الطلب: CONFIRMED.';
    document.getElementById('modal-message').textContent = message;
    bootstrap.Modal.getOrCreateInstance('#booking-modal').show();
  });

  update();

  const origin = [Number(card.dataset.lng), Number(card.dataset.lat)];
  const destinations = { 1: [31.2469, 30.0626], 2: [31.0169, 30.0709], 3: [31.4712, 30.2055], 4: [31.2569, 29.9602] };
  initMap(origin, 9);
  if (map) map.on('load', () => showRoute(origin, destinations[card.dataset.id]));
}

/* ---------- نشر رحلة ---------- */
function setupPublish() {
  const form = document.getElementById('publish-form');
  if (!form) return;

  initMap([31.35, 30.35], 8.5);

  // أقل موعد مسموح = الآن
  const now = new Date();
  now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
  form.departure.min = now.toISOString().slice(0, 16);

  function update() {
    // الوجهة لازم تكون مختلفة عن نقطة الانطلاق
    const same = form.destination.value.trim() !== '' && form.destination.value.trim() === form.origin.value.trim();
    form.destination.setCustomValidity(same ? 'same' : '');

    const seats = Number(form.seats.value);
    const price = Number(form.price.value);
    document.getElementById('summary').textContent =
      `${seats} مقاعد × ${price} ج.م = ${seats * price} ج.م عند امتلاء الرحلة`;
  }

  // "تحديد على الخريطة": أول ضغطة على الخريطة تملأ الحقل
  form.querySelectorAll('[data-pick]').forEach((button) => {
    button.addEventListener('click', () => {
      if (!map) return;
      const hint = document.getElementById('map-hint');
      hint.textContent = 'اضغط على الخريطة لتحديد المكان';
      hint.classList.remove('d-none');
      document.getElementById('publish-panel').classList.remove('expanded');

      map.once('click', (event) => {
        const { lat, lng } = event.lngLat;
        form[button.dataset.pick].value = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
        hint.classList.add('d-none');
        update();
      });
    });
  });

  form.addEventListener('input', update);
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    update();
    if (!isValid(form)) {
      form.querySelector(':invalid:not(fieldset)').scrollIntoView({ block: 'center' });
      return;
    }
    bootstrap.Toast.getOrCreateInstance('#publish-toast').show();
  });
  update();
}

/* ---------- المحادثات ---------- */
function setupChat() {
  const form = document.getElementById('chat-form');
  if (!form) return;

  const app = document.querySelector('.app-chat');
  const messages = document.querySelector('.chat-messages');
  const input = document.getElementById('chat-input');
  const rooms = document.querySelectorAll('.chat-room');

  // textContent بيعرض النص كما هو ولا ينفّذ أي HTML يكتبه المستخدم (حماية من XSS)
  function addMessage(text, mine) {
    const bubble = document.createElement('div');
    bubble.className = `msg ${mine ? 'msg-mine' : 'msg-other'}`;
    bubble.textContent = text;
    const time = document.createElement('time');
    time.textContent = new Date().toLocaleTimeString('ar-EG', { hour: 'numeric', minute: '2-digit' });
    bubble.append(time);
    messages.append(bubble);
    messages.scrollTop = messages.scrollHeight;
  }

  function updateBadge() {
    let unread = 0;
    document.querySelectorAll('.room-unread').forEach((b) => { unread += Number(b.textContent); });
    document.querySelectorAll('.unread').forEach((badge) => {
      badge.textContent = unread;
      badge.classList.toggle('d-none', unread === 0);
    });
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const text = input.value.trim();
    if (text === '') return;
    addMessage(text, true);
    form.reset();
  });

  rooms.forEach((room) => {
    room.addEventListener('click', () => {
      app.classList.add('show-thread'); // في الموبايل: الانتقال لشاشة المحادثة
      if (room.classList.contains('active')) return;

      rooms.forEach((r) => r.classList.toggle('active', r === room));
      room.querySelector('.room-unread')?.remove();
      document.getElementById('thread-name').textContent = room.dataset.name;
      document.getElementById('thread-route').textContent = room.dataset.route;
      document.getElementById('thread-avatar').textContent = room.querySelector('.avatar').textContent;
      messages.replaceChildren();
      addMessage(room.querySelector('.preview').textContent, false);
      updateBadge();
    });
  });

  document.querySelector('.chat-back').addEventListener('click', () => app.classList.remove('show-thread'));
}

/* ---------- البروفايل: إضافة سيارة ---------- */
function setupVehicle() {
  const form = document.getElementById('vehicle-form');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!isValid(form)) return;

    const column = document.querySelector('#cars > div').cloneNode(true);
    const [name, details] = column.querySelectorAll('p');
    name.textContent = `${form.make.value} ${form.model.value}`;
    details.textContent = `لوحة: ${form.plate.value} • الشنطة: ${form.units.value} وحدات`;
    document.getElementById('cars').append(column);
    document.getElementById('cars-count').textContent = document.querySelectorAll('#cars > div').length;

    form.reset();
    form.classList.remove('was-validated');
    bootstrap.Collapse.getOrCreateInstance('#vehicle-box').hide();
  });
}

/* ---------- تسجيل الدخول وإنشاء الحساب ---------- */
function setupAuth() {
  const form = document.getElementById('auth-form');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!isValid(form)) return;
    document.getElementById('auth-success').classList.remove('d-none');
    setTimeout(() => { window.location.href = 'profile.html'; }, 1200);
  });
}

/* ---------- أزرار الخريطة: المظهر الليلي وموقعي ---------- */
function setupMapTools() {
  const themeButton = document.getElementById('theme-btn');
  if (!themeButton) return;
  let theme = 'light';

  themeButton.addEventListener('click', () => {
    if (!map) return;
    theme = theme === 'light' ? 'dark' : 'light';
    map.setStyle(MAP_STYLES[theme]);
    themeButton.innerHTML = theme === 'light' ? '<i class="bi bi-moon"></i>' : '<i class="bi bi-sun"></i>';
  });

  document.getElementById('locate-btn').addEventListener('click', () => {
    navigator.geolocation?.getCurrentPosition((position) => {
      moveMap(position.coords.longitude, position.coords.latitude, 13);
    });
  });
}
