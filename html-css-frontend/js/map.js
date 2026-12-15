/* ==========================================================================
   الخريطة — مكتبة MapLibre GL مع خرائط OpenFreeMap (نفس خريطة الموقع المنشور)
   محتاجة إنترنت لتحميل البلاطات؛ من غير إنترنت باقي الصفحة بتشتغل عادي.
   ========================================================================== */
const MAP_STYLES = {
  light: 'https://tiles.openfreemap.org/styles/bright',
  dark: 'https://tiles.openfreemap.org/styles/dark',
};

let map = null;          // كائن الخريطة
let priceMarkers = [];   // علامات الأسعار الظاهرة حالياً
let routeData = null;    // خط الطريق (لو الصفحة فيها رحلة محددة)

// ملاحظة: MapLibre بيستخدم الترتيب [خط الطول, خط العرض]
function initMap(center, zoom) {
  if (typeof maplibregl === 'undefined' || !document.getElementById('map')) return;

  // إضافة دعم الكتابة العربية على الخريطة
  maplibregl.setRTLTextPlugin('https://unpkg.com/@mapbox/mapbox-gl-rtl-text@0.2.3/mapbox-gl-rtl-text.min.js', true);

  try {
    map = new maplibregl.Map({ container: 'map', style: MAP_STYLES.light, center, zoom });
  } catch (error) {
    console.warn('تعذر تشغيل الخريطة', error); // مثلاً لو المتصفح لا يدعم WebGL
    return;
  }
  map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-left');
  map.on('style.load', drawRoute); // إعادة رسم الطريق بعد تغيير المظهر
}

// علامة على شكل عنصر HTML في مكان محدد
function addMarker(element, lng, lat) {
  return new maplibregl.Marker({ element }).setLngLat([lng, lat]).addTo(map);
}

// رسم علامة السعر لكل رحلة ظاهرة في القائمة
function showPriceMarkers(cards) {
  if (!map) return;
  priceMarkers.forEach((marker) => marker.remove());

  priceMarkers = cards.map((card) => {
    const pill = document.createElement('a');
    pill.className = 'price-marker';
    pill.href = `ride-details.html?ride=${card.dataset.id}`;
    pill.innerHTML = '<i class="bi bi-car-front text-primary"></i>';
    pill.append(` ${card.dataset.price} ج.م`);
    return addMarker(pill, Number(card.dataset.lng), Number(card.dataset.lat));
  });
}

// رسم طريق الرحلة: من خدمة OSRM، ولو فشلت نرسم خطاً مستقيماً
async function showRoute(origin, destination) {
  if (!map) return;

  const start = document.createElement('div');
  start.className = 'origin-marker';
  addMarker(start, origin[0], origin[1]);

  const end = document.createElement('div');
  end.className = 'dest-marker';
  addMarker(end, destination[0], destination[1]);

  let coordinates = [origin, destination];
  try {
    const url = `https://router.project-osrm.org/route/v1/driving/${origin.join(',')};${destination.join(',')}?overview=full&geometries=geojson`;
    const response = await fetch(url);
    const data = await response.json();
    coordinates = data.routes[0].geometry.coordinates;
  } catch (error) {
    console.warn('تعذر تحميل الطريق، سيتم رسم خط مستقيم', error);
  }

  routeData = { type: 'Feature', geometry: { type: 'LineString', coordinates } };
  drawRoute();

  const bounds = new maplibregl.LngLatBounds(origin, origin);
  coordinates.forEach((point) => bounds.extend(point));
  const phone = window.innerWidth < 992;
  map.fitBounds(bounds, { padding: phone ? { top: 80, left: 30, right: 30, bottom: window.innerHeight * 0.66 } : 60 });
}

function drawRoute() {
  if (!map || !routeData || !map.isStyleLoaded() || map.getSource('route')) return;
  map.addSource('route', { type: 'geojson', data: routeData });
  map.addLayer({ id: 'route-border', type: 'line', source: 'route', paint: { 'line-color': '#FFFFFF', 'line-width': 8 } });
  map.addLayer({ id: 'route-line', type: 'line', source: 'route', paint: { 'line-color': '#1E90FF', 'line-width': 4.5 } });
}

function moveMap(lng, lat, zoom = 11) {
  if (map) map.flyTo({ center: [lng, lat], zoom });
}
