@extends('layouts.app')

@section('content')
<div class="container pb-5">
  {{-- hero cards --}}
  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
      <div class="card p-3 fadein">
        <div class="small text-uppercase text-muted">Скорость МКС</div>
        <div class="fs-4 fw-semibold">{{ isset(($iss['payload'] ?? [])['velocity']) ? number_format($iss['payload']['velocity'],0,'',' ') : '—' }}</div>
        <div class="small text-muted">км/ч</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card p-3 fadein">
        <div class="small text-uppercase text-muted">Высота МКС</div>
        <div class="fs-4 fw-semibold">{{ isset(($iss['payload'] ?? [])['altitude']) ? number_format($iss['payload']['altitude'],0,'',' ') : '—' }}</div>
        <div class="small text-muted">км</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card p-3 fadein">
        <div class="small text-uppercase text-muted">NEO total</div>
        <div class="fs-4 fw-semibold">{{ $metrics['neo_total'] ?? '—' }}</div>
        <div class="small text-muted">астероидов</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card p-3 fadein">
        <div class="small text-uppercase text-muted">JWST feed</div>
        <div class="fs-4 fw-semibold" id="jwstCount">—</div>
        <div class="small text-muted">картинок</div>
      </div>
    </div>
  </div>

  <div class="row g-3 align-items-stretch" id="iss" data-iss-payload="{{ json_encode($iss['payload'] ?? []) }}">
    <div class="col-lg-7">
      <div class="card h-100 shadow-sm fadein">
        <div class="card-body">
          <h5 class="card-title d-flex justify-content-between">
            <span>МКС — положение и движение</span>
            <span class="badge badge-soft">Real-time</span>
          </h5>
          <div id="map" class="rounded mb-3 border" style="height:320px"></div>
          <div class="row g-2">
            <div class="col-6"><canvas id="issSpeedChart" height="120"></canvas></div>
            <div class="col-6"><canvas id="issAltChart"   height="120"></canvas></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card h-100 shadow-sm fadein">
        <div class="card-body">
          <h5 class="card-title">Гибкий дашборд (МКС тренд)</h5>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <select class="form-select form-select-sm" id="trendColumn">
                <option value="velocity">Скорость</option>
                <option value="altitude">Высота</option>
              </select>
            </div>
            <div class="col-6">
              <select class="form-select form-select-sm" id="trendOrder">
                <option value="desc">По убыванию</option>
                <option value="asc">По возрастанию</option>
              </select>
            </div>
            <div class="col-12">
              <input type="search" class="form-control form-control-sm" id="trendSearch" placeholder="Поиск по координатам / ключевым словам">
            </div>
          </div>
          <div class="table-responsive" style="max-height:260px">
            <table class="table table-sm align-middle mb-0" id="trendTable">
              <thead>
                <tr><th>Когда</th><th>Скорость</th><th>Высота</th><th>Координаты</th></tr>
              </thead>
              <tbody><tr><td colspan="4" class="text-muted">нет данных</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-2" id="jwst">
    <div class="col-lg-12">
      <div class="card shadow-sm fadein">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <h5 class="card-title m-0">JWST — последние изображения</h5>
              <div class="small text-muted">фильтры + поиск по ключевым словам</div>
            </div>
            <form id="jwstFilter" class="row g-2 align-items-center">
              <div class="col-auto">
                <select class="form-select form-select-sm" name="source" id="srcSel">
                  <option value="jpg" selected>Все JPG</option>
                  <option value="suffix">По суффиксу</option>
                  <option value="program">По программе</option>
                </select>
              </div>
              <div class="col-auto">
                <input type="text" class="form-control form-control-sm" name="suffix" id="suffixInp" placeholder="_cal / _thumb" style="width:140px;display:none">
                <input type="text" class="form-control form-control-sm" name="program" id="progInp" placeholder="2734" style="width:110px;display:none">
              </div>
              <div class="col-auto">
                <select class="form-select form-select-sm" name="instrument" style="width:130px">
                  <option value="">Любой инструмент</option>
                  <option>NIRCam</option><option>MIRI</option><option>NIRISS</option><option>NIRSpec</option><option>FGS</option>
                </select>
              </div>
              <div class="col-auto">
                <select class="form-select form-select-sm" name="perPage" style="width:90px">
                  <option>12</option><option selected>24</option><option>36</option><option>48</option>
                </select>
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit">Показать</button>
              </div>
            </form>
          </div>

          <style>
            .jwst-slider{position:relative}
            .jwst-track{
              display:flex; gap:.75rem; overflow:auto; scroll-snap-type:x mandatory; padding:.25rem;
            }
            .jwst-item{flex:0 0 180px; scroll-snap-align:start; transition: transform .2s ease;}
            .jwst-item:hover{transform: translateY(-4px);}
            .jwst-item img{width:100%; height:180px; object-fit:cover; border-radius:.5rem}
            .jwst-cap{font-size:.85rem; margin-top:.25rem; color:#cfd7ff;}
            .jwst-nav{position:absolute; top:40%; transform:translateY(-50%); z-index:2}
            .jwst-prev{left:-.25rem} .jwst-next{right:-.25rem}
          </style>

          <div class="jwst-slider">
            <button class="btn btn-light border jwst-nav jwst-prev" type="button" aria-label="Prev">‹</button>
            <div id="jwstTrack" class="jwst-track border rounded"></div>
            <button class="btn btn-light border jwst-nav jwst-next" type="button" aria-label="Next">›</button>
          </div>

          <div class="mt-3">
            <input class="form-control form-control-sm" id="jwstSearch" placeholder="Поиск по подписи / программе / инструменту">
          </div>
          <div class="table-responsive mt-2" style="max-height:260px">
            <table class="table table-sm align-middle mb-0" id="jwstTable">
              <thead><tr><th>Подпись</th><th>Программа</th><th>Суффикс</th><th>Инструменты</th></tr></thead>
              <tbody><tr><td colspan="4" class="text-muted">нет данных</td></tr></tbody>
            </table>
          </div>

          <div id="jwstInfo" class="small text-muted mt-2"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-2" id="astro">
    <div class="col-12">
      <div class="card shadow-sm fadein">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
              <h5 class="card-title m-0">Астрономические события (AstronomyAPI)</h5>
              <div class="small text-muted">отдельный контекст со своими фильтрами</div>
            </div>
            <form id="astroForm" class="row g-2 align-items-center">
              <div class="col-auto">
                <input type="number" step="0.0001" class="form-control form-control-sm" name="lat" value="55.7558" placeholder="lat">
              </div>
              <div class="col-auto">
                <input type="number" step="0.0001" class="form-control form-control-sm" name="lon" value="37.6176" placeholder="lon">
              </div>
              <div class="col-auto">
                <input type="number" min="1" max="30" class="form-control form-control-sm" name="days" value="7" style="width:90px" title="дней">
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit">Показать</button>
              </div>
            </form>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-md-3">
              <select id="astroColumn" class="form-select form-select-sm">
                <option value="when">Дата</option>
                <option value="name">Тело</option>
                <option value="type">Событие</option>
              </select>
            </div>
            <div class="col-md-3">
              <select id="astroOrder" class="form-select form-select-sm">
                <option value="desc">По убыванию</option>
                <option value="asc">По возрастанию</option>
              </select>
            </div>
            <div class="col-md-6">
              <input id="astroSearch" class="form-control form-control-sm" placeholder="Поиск + фильтр по ключевым словам">
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr><th>#</th><th>Тело</th><th>Событие</th><th>Когда (UTC)</th><th>Дополнительно</th></tr>
              </thead>
              <tbody id="astroBody">
                <tr><td colspan="5" class="text-muted">нет данных</td></tr>
              </tbody>
            </table>
          </div>

          <details class="mt-2">
            <summary>Полный JSON</summary>
            <pre id="astroRaw" class="bg-light rounded p-2 small m-0" style="white-space:pre-wrap"></pre>
          </details>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-2" id="telemetry">
    <div class="col-12">
      <div class="card shadow-sm fadein">
        <div class="card-header fw-semibold">Telemetry CSV/XLSX</div>
        <div class="card-body">
          <div class="text-muted mb-3">источник Pascal-legacy; файл копируется в Postgres и генерирует xlsx рядом</div>
          
          <div class="row g-2 mb-3">
            <div class="col-md-3">
              <select class="form-select form-select-sm" id="telemetryColumn">
                <option value="recorded_at">Дата/Время</option>
                <option value="recorded_at_unix">Unix Timestamp</option>
                <option value="logical_block">Логический блок</option>
                <option value="sample_no">Номер образца</option>
                <option value="voltage">Напряжение</option>
                <option value="temp">Температура</option>
                <option value="source_file">Файл</option>
              </select>
            </div>
            <div class="col-md-3">
              <select class="form-select form-select-sm" id="telemetryOrder">
                <option value="desc">По убыванию</option>
                <option value="asc">По возрастанию</option>
              </select>
            </div>
            <div class="col-md-6">
              <input type="search" class="form-control form-control-sm" id="telemetrySearch" placeholder="Поиск по ключевым словам">
            </div>
          </div>

          <div class="table-responsive" style="max-height:500px">
            <table class="table table-sm table-striped align-middle mb-0" id="telemetryTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Дата/Время</th>
                  <th>Unix</th>
                  <th>Логический блок</th>
                  <th>Образец</th>
                  <th>Напряжение</th>
                  <th>Температура</th>
                  <th>Файл</th>
                  <th>Комментарий</th>
                </tr>
              </thead>
              <tbody id="telemetryBody">
                @if(isset($telemetry) && is_array($telemetry) && count($telemetry) > 0)
                  @foreach($telemetry as $row)
                    <tr>
                      <td><strong style="color: #7bd7ff;">{{ $row['id'] ?? '—' }}</strong></td>
                      <td><small>{{ $row['recorded_at'] ?? '—' }}</small></td>
                      <td><code style="color: #b4c0e0;">{{ $row['recorded_at_unix'] ?? '—' }}</code></td>
                      <td><span class="badge badge-soft">{{ $row['logical_block'] ?? '—' }}</span></td>
                      <td>{{ $row['sample_no'] ?? '—' }}</td>
                      <td>{{ $row['voltage'] ?? '—' }}</td>
                      <td>{{ $row['temp'] ?? '—' }}</td>
                      <td><small style="color: #b4c0e0;">{{ $row['source_file'] ?? '—' }}</small></td>
                      <td><small style="color: #b4c0e0;">{{ $row['comment'] ?? '—' }}</small></td>
                    </tr>
                  @endforeach
                @else
                  <tr><td colspan="9" class="text-center text-muted">нет данных</td></tr>
                @endif
              </tbody>
            </table>
          </div>

          <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-outline-light btn-sm" href="/data/csv" target="_blank" rel="noreferrer">Папка CSV/XLSX</a>
            <a class="btn btn-outline-primary btn-sm" href="/osdr">К контексту OSDR</a>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', async function () {
  // автоскролл по контекстам
  const path = location.pathname;
  const anchorMap = {
    '/dashboard/iss': '#iss',
    '/dashboard/jwst': '#jwst',
    '/dashboard/astro': '#astro',
    '/telemetry': '#telemetry'
  };
  if (anchorMap[path]) {
    const el = document.querySelector(anchorMap[path]);
    if (el) el.scrollIntoView({behavior:'smooth', block:'start'});
  }
  // ====== карта и графики МКС (как раньше) ======
  if (typeof L !== 'undefined' && typeof Chart !== 'undefined') {
    const issEl = document.getElementById('iss');
    const last = issEl ? JSON.parse(issEl.getAttribute('data-iss-payload') || '{}') : {};
    let lat0 = Number(last.latitude || 0), lon0 = Number(last.longitude || 0);
    const map = L.map('map', { attributionControl:false }).setView([lat0||0, lon0||0], lat0?3:2);
    L.tileLayer('https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png', { noWrap:true }).addTo(map);
    const trail  = L.polyline([], {weight:3}).addTo(map);
    const marker = L.marker([lat0||0, lon0||0]).addTo(map).bindPopup('МКС');

    const speedChart = new Chart(document.getElementById('issSpeedChart'), {
      type: 'line', data: { labels: [], datasets: [{ label: 'Скорость', data: [] }] },
      options: { responsive: true, scales: { x: { display: false } } }
    });
    const altChart = new Chart(document.getElementById('issAltChart'), {
      type: 'line', data: { labels: [], datasets: [{ label: 'Высота', data: [] }] },
      options: { responsive: true, scales: { x: { display: false } } }
    });

    async function loadTrend() {
      try {
        const r = await fetch('/api/iss/trend?limit=240');
        const js = await r.json();
        const points = Array.isArray(js.points) ? js.points : [];
        const pts = points.map(p => [p.lat, p.lon]).filter(p => p[0] != null && p[1] != null);
        if (pts.length) {
          trail.setLatLngs(pts);
          marker.setLatLng(pts[pts.length-1]);
        }
        const t = points.map(p => new Date(p.at).toLocaleTimeString());
        speedChart.data.labels = t;
        speedChart.data.datasets[0].data = points.map(p => p.velocity);
        speedChart.update();
        altChart.data.labels = t;
        altChart.data.datasets[0].data = points.map(p => p.altitude);
        altChart.update();

        if (points.length > 0) {
          renderTrendTable(points);
        } else if (trendBody) {
          trendBody.innerHTML = '<tr><td colspan="4" class="text-muted">Загрузка данных...</td></tr>';
        }
      } catch(e) {
        console.error('ISS trend error:', e);
        if (trendBody) {
          trendBody.innerHTML = '<tr><td colspan="4" class="text-danger">Ошибка загрузки данных</td></tr>';
        }
      }
    }
    loadTrend();
    setInterval(loadTrend, 15000);
  }

  // ====== JWST ГАЛЕРЕЯ ======
  const track = document.getElementById('jwstTrack');
  const info  = document.getElementById('jwstInfo');
  const form  = document.getElementById('jwstFilter');
  const srcSel = document.getElementById('srcSel');
  const sfxInp = document.getElementById('suffixInp');
  const progInp= document.getElementById('progInp');
  const jwstCount = document.getElementById('jwstCount');
  const jwstTableBody = document.querySelector('#jwstTable tbody');
  const jwstSearch = document.getElementById('jwstSearch');
  let jwstItems = [];

  function toggleInputs(){
    sfxInp.style.display  = (srcSel.value==='suffix')  ? '' : 'none';
    progInp.style.display = (srcSel.value==='program') ? '' : 'none';
  }
  srcSel.addEventListener('change', toggleInputs); toggleInputs();

  async function loadFeed(qs){
    track.innerHTML = '<div class="p-3 text-muted">Загрузка…</div>';
    info.textContent= '';
    try{
      const url = '/api/jwst/feed?'+new URLSearchParams(qs).toString();
      const r = await fetch(url);
      const js = await r.json();
      track.innerHTML = '';
      jwstItems = js.items || [];
      jwstCount.textContent = jwstItems.length || '0';
      jwstItems.forEach(it=>{
        const fig = document.createElement('figure');
        fig.className = 'jwst-item m-0';
        fig.innerHTML = `
          <a href="${it.link||it.url}" target="_blank" rel="noreferrer">
            <img loading="lazy" src="${it.url}" alt="JWST">
          </a>
          <figcaption class="jwst-cap">${(it.caption||'').replaceAll('<','&lt;')}</figcaption>`;
        track.appendChild(fig);
      });
      renderJwstTable();
      info.textContent = `Источник: ${js.source} · Показано ${js.count||0}`;
    }catch(e){
      track.innerHTML = '<div class="p-3 text-danger">Ошибка загрузки</div>';
    }
  }

  form.addEventListener('submit', function(ev){
    ev.preventDefault();
    const fd = new FormData(form);
    const q = Object.fromEntries(fd.entries());
    loadFeed(q);
  });

  // навигация
  document.querySelector('.jwst-prev').addEventListener('click', ()=> track.scrollBy({left:-600, behavior:'smooth'}));
  document.querySelector('.jwst-next').addEventListener('click', ()=> track.scrollBy({left: 600, behavior:'smooth'}));
  jwstSearch.addEventListener('input', renderJwstTable);

  // стартовые данные
  loadFeed({source:'jpg', perPage:24});

  function renderJwstTable(){
    const term = jwstSearch.value.toLowerCase();
    const filtered = jwstItems.filter(it=>{
      const hay = [it.caption, it.program, it.suffix, (it.inst||[]).join(' ')].join(' ').toLowerCase();
      return hay.includes(term);
    });
    jwstTableBody.innerHTML = filtered.length ? filtered.map(it=>`
      <tr>
        <td>${it.caption||'—'}</td>
        <td>${it.program||'—'}</td>
        <td>${it.suffix||'—'}</td>
        <td>${(it.inst||[]).join('/')}</td>
      </tr>
    `).join('') : '<tr><td colspan="4" class="text-muted">Нет данных</td></tr>';
  }

  // ====== ISS TREND TABLE ======
  const trendBody = document.querySelector('#trendTable tbody');
  const trendColumn = document.getElementById('trendColumn');
  const trendOrder  = document.getElementById('trendOrder');
  const trendSearch = document.getElementById('trendSearch');
  let trendPoints = [];

  function renderTrendTable(list){
    trendPoints = list || trendPoints;
    const term = trendSearch.value.toLowerCase();
    const col  = trendColumn.value;
    const ord  = trendOrder.value;
    const filtered = trendPoints
      .filter(p=>{
        const hay = `${p.lat||''} ${p.lon||''} ${p.velocity||''} ${p.altitude||''} ${p.at||''}`.toLowerCase();
        return !term || hay.includes(term);
      })
      .sort((a,b)=>{
        const aV = Number(a[col]||0);
        const bV = Number(b[col]||0);
        return ord === 'asc' ? aV - bV : bV - aV;
      });
    trendBody.innerHTML = filtered.length ? filtered.map(p=>`
      <tr>
        <td><code>${new Date(p.at).toLocaleString()}</code></td>
        <td>${p.velocity?.toFixed ? p.velocity.toFixed(1) : p.velocity||'—'}</td>
        <td>${p.altitude?.toFixed ? p.altitude.toFixed(1) : p.altitude||'—'}</td>
        <td>${p.lat?.toFixed ? p.lat.toFixed(3) : p.lat}, ${p.lon?.toFixed ? p.lon.toFixed(3) : p.lon}</td>
      </tr>
    `).join('') : '<tr><td colspan="4" class="text-muted">нет данных</td></tr>';
  }
  trendColumn.addEventListener('change', ()=>renderTrendTable());
  trendOrder.addEventListener('change', ()=>renderTrendTable());
  trendSearch.addEventListener('input', ()=>renderTrendTable());

  // ====== ASTRO FILTERING ======
  const astroBody = document.getElementById('astroBody');
  const astroRaw  = document.getElementById('astroRaw');
  const astroForm = document.getElementById('astroForm');
  const astroColumn = document.getElementById('astroColumn');
  const astroOrder  = document.getElementById('astroOrder');
  const astroSearch = document.getElementById('astroSearch');
  let astroRows = [];
  if (astroForm && astroBody && astroRaw) {
    function normalize(node){
      const name = node.name || node.body || node.object || node.target || '';
      const type = node.type || node.event_type || node.category || node.kind || '';
      const when = node.when || node.time || node.date || node.occursAt || node.peak || node.instant || '';
      const extra = node.extra || node.magnitude || node.mag || node.altitude || node.note || '';
      // Если это уже нормализованный объект из демо-данных, возвращаем как есть
      if (name && type && when) {
        return {name, type, when, extra};
      }
      return null;
    }

    function collect(root){
      const rows = [];
      // Если root уже массив событий (демо-данные), обрабатываем напрямую
      if (Array.isArray(root) && root.length > 0 && root[0].name && root[0].type) {
        return root.map(n => normalize(n)).filter(n => n !== null);
      }
      (function dfs(x){
        if (!x || typeof x !== 'object') return;
        if (Array.isArray(x)) { 
          // Проверяем, не массив ли это событий напрямую
          if (x.length > 0 && x[0].name && x[0].type) {
            x.forEach(item => {
              const n = normalize(item);
              if (n) rows.push(n);
            });
            return;
          }
          x.forEach(dfs); 
          return; 
        }
        if ((x.type || x.event_type || x.category) && (x.name || x.body || x.object || x.target)) {
          const n = normalize(x);
          if (n) rows.push(n);
        }
        Object.values(x).forEach(dfs);
      })(root);
      return rows;
    }

    async function loadAstro(q){
      astroBody.innerHTML = '<tr><td colspan="5" class="text-muted">Загрузка…</td></tr>';
      const url = '/api/astro/events?' + new URLSearchParams(q).toString();
      try{
        const r  = await fetch(url);
        const js = await r.json();
        astroRaw.textContent = JSON.stringify(js, null, 2);

        if (js.error) {
          astroBody.innerHTML = `<tr><td colspan="5" class="text-warning">API недоступен: ${js.message || js.error}${js.details ? '<br><small>' + js.details + '</small>' : ''}</td></tr>`;
          return;
        }

        // Прямо используем data.rows, если они есть
        if (js.data && Array.isArray(js.data.rows) && js.data.rows.length > 0) {
          astroRows = js.data.rows.map(n => normalize(n)).filter(n => n !== null);
        } else {
          // Иначе используем collect для рекурсивного поиска
          astroRows = collect(js);
        }
        if (astroRows.length === 0 && !js.error) {
          astroBody.innerHTML = '<tr><td colspan="5" class="text-muted">События не найдены в ответе API</td></tr>';
        } else {
          renderAstro();
        }
      }catch(e){
        console.error('Astro load error:', e);
        astroBody.innerHTML = '<tr><td colspan="5" class="text-danger">Ошибка загрузки: ' + e.message + '</td></tr>';
      }
    }

    function renderAstro(){
      const term = (astroSearch?.value || '').toLowerCase();
      const col  = astroColumn?.value || 'when';
      const ord  = astroOrder?.value || 'desc';
      const filtered = astroRows
        .filter(r=>{
          const hay = `${r.name} ${r.type} ${r.when} ${r.extra}`.toLowerCase();
          return !term || hay.includes(term);
        })
        .sort((a,b)=>{
          const aV = (col==='when') ? Date.parse(a.when||'') : (a[col]||'');
          const bV = (col==='when') ? Date.parse(b.when||'') : (b[col]||'');
          if (aV==bV) return 0;
          return ord==='asc' ? (aV>bV?1:-1) : (aV<bV?1:-1);
        });
      astroBody.innerHTML = filtered.length ? filtered.slice(0,200).map((r,i)=>`
        <tr>
          <td>${i+1}</td>
          <td>${r.name || '—'}</td>
          <td>${r.type || '—'}</td>
          <td><code>${r.when || '—'}</code></td>
          <td>${r.extra || ''}</td>
        </tr>
      `).join('') : '<tr><td colspan="5" class="text-muted">события не найдены</td></tr>';
    }

    astroForm.addEventListener('submit', ev=>{
      ev.preventDefault();
      const q = Object.fromEntries(new FormData(astroForm).entries());
      loadAstro(q);
    });
    astroColumn?.addEventListener('change', renderAstro);
    astroOrder?.addEventListener('change', renderAstro);
    astroSearch?.addEventListener('input', renderAstro);

    // автозагрузка
    loadAstro({lat: astroForm.lat.value, lon: astroForm.lon.value, days: astroForm.days.value});
  }

  // ====== TELEMETRY FILTERING ======
  const telemetryBody = document.getElementById('telemetryBody');
  const telemetryColumn = document.getElementById('telemetryColumn');
  const telemetryOrder = document.getElementById('telemetryOrder');
  const telemetrySearch = document.getElementById('telemetrySearch');
  let telemetryRows = [];
  
  if (telemetryBody && telemetryColumn && telemetryOrder && telemetrySearch) {
    // Сохраняем исходные данные из таблицы (пропускаем строку "нет данных")
    const allRows = telemetryBody.querySelectorAll('tr');
    const initialRows = Array.from(allRows)
      .filter(tr => {
        const cells = tr.querySelectorAll('td');
        // Пропускаем строки с colspan (сообщения об отсутствии данных)
        return cells.length >= 9 && !tr.querySelector('td[colspan]');
      })
      .map(tr => {
        const cells = tr.querySelectorAll('td');
        return {
          id: cells[0].textContent.trim(),
          recorded_at: cells[1].textContent.trim(),
          recorded_at_unix: cells[2].textContent.trim(),
          logical_block: cells[3].textContent.trim(),
          sample_no: cells[4].textContent.trim(),
          voltage: cells[5].textContent.trim(),
          temp: cells[6].textContent.trim(),
          source_file: cells[7].textContent.trim(),
          comment: cells[8].textContent.trim(),
          html: tr.outerHTML
        };
      });
    
    telemetryRows = initialRows;

    function renderTelemetry() {
      const term = (telemetrySearch?.value || '').toLowerCase();
      const col = telemetryColumn?.value || 'recorded_at';
      const ord = telemetryOrder?.value || 'desc';
      
      const filtered = telemetryRows
        .filter(r => {
          if (!term) return true;
          const hay = `${r.id} ${r.recorded_at} ${r.recorded_at_unix} ${r.logical_block} ${r.sample_no} ${r.voltage} ${r.temp} ${r.source_file} ${r.comment}`.toLowerCase();
          return hay.includes(term);
        })
        .sort((a, b) => {
          let aV, bV;
          if (col === 'recorded_at') {
            aV = Date.parse(a.recorded_at) || 0;
            bV = Date.parse(b.recorded_at) || 0;
          } else if (col === 'recorded_at_unix') {
            aV = parseInt(a.recorded_at_unix) || 0;
            bV = parseInt(b.recorded_at_unix) || 0;
          } else if (col === 'sample_no') {
            aV = parseInt(a.sample_no) || 0;
            bV = parseInt(b.sample_no) || 0;
          } else if (col === 'voltage') {
            aV = parseFloat(a.voltage) || 0;
            bV = parseFloat(b.voltage) || 0;
          } else if (col === 'temp') {
            aV = parseFloat(a.temp) || 0;
            bV = parseFloat(b.temp) || 0;
          } else {
            aV = (a[col] || '').toString();
            bV = (b[col] || '').toString();
          }
          
          if (aV === bV) return 0;
          return ord === 'asc' ? (aV > bV ? 1 : -1) : (aV < bV ? 1 : -1);
        });
      
      if (filtered.length === 0) {
        telemetryBody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">нет данных</td></tr>';
      } else {
        telemetryBody.innerHTML = filtered.map(r => {
          const cells = r.html.match(/<td[^>]*>([\s\S]*?)<\/td>/g) || [];
          if (cells.length >= 9) {
            return '<tr>' + cells.join('') + '</tr>';
          }
          return r.html;
        }).join('');
      }
    }

    telemetryColumn?.addEventListener('change', renderTelemetry);
    telemetryOrder?.addEventListener('change', renderTelemetry);
    telemetrySearch?.addEventListener('input', renderTelemetry);
  }
});
</script>
@endsection
