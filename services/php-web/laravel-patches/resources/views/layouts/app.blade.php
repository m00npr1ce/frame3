<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://unpkg.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com; img-src 'self' data: https: blob:; font-src 'self' data: https://cdn.jsdelivr.net; connect-src 'self' http://localhost:* https:; frame-src 'self' https:;">
  <title>Space Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
  <style>
    :root {
      --space-bg: radial-gradient(circle at 20% 20%, rgba(88,120,255,.14), transparent 40%),
                  radial-gradient(circle at 80% 0%, rgba(255,190,92,.12), transparent 35%),
                  #0f1117;
      --card-glow: 0 10px 30px rgba(0,0,0,.25);
    }
    body {
      background: var(--space-bg);
      min-height: 100vh;
      color: #e9eefc;
    }
    a, .navbar-brand { color: #e9f4ff; }
    a:hover { color: #7bd7ff; }
    .navbar { background: rgba(0,0,0,.6)!important; backdrop-filter: blur(6px); }
    .nav-link { color: #d8e1ff!important; }
    .nav-link.active { color: #7bd7ff!important; font-weight: 700; }
    .card { background: #161c2a; border: 1px solid rgba(255,255,255,.08); box-shadow: var(--card-glow); color: #e9eefc; }
    .card-header { background: rgba(255,255,255,.04); border-bottom: 1px solid rgba(255,255,255,.08); color: #d9e4ff; }
    .text-muted { color: #b4c0e0 !important; }
    .table { color: #e9edf5; }
    .table thead th { border-color: rgba(255,255,255,.12); color: #9fc1ff; text-transform: uppercase; letter-spacing: .04em; font-size: .75rem; background: rgba(255,255,255,.03); }
    .table-striped>tbody>tr:nth-of-type(odd)>* { background-color: rgba(255,255,255,.03); }
    .table-striped>tbody>tr:nth-of-type(even)>* { background-color: rgba(255,255,255,.015); }
    .table tbody tr:hover { background-color: rgba(123,215,255,.05) !important; transition: background-color 0.2s; }
    .table tbody td { border-color: rgba(255,255,255,.08); }
    code { background: rgba(123,215,255,.1); color: #7bd7ff; padding: 0.15rem 0.35rem; border-radius: 3px; font-size: 0.9em; }
    pre { background: #0f1117; border: 1px solid rgba(123,215,255,.2); border-radius: 4px; padding: 1rem; color: #b4c0e0; }
    .btn-outline-primary { border-color: rgba(123,215,255,.4); color: #7bd7ff; }
    .btn-outline-primary:hover { background: rgba(123,215,255,.2); border-color: #7bd7ff; color: #e9f4ff; }
    .btn-outline-secondary { border-color: rgba(255,255,255,.2); color: #d9e4ff; background: rgba(255,255,255,.05); }
    .btn-outline-secondary:hover { background: rgba(255,255,255,.1); border-color: rgba(255,255,255,.3); color: #e9f4ff; }
    .badge-soft { background: rgba(107,220,255,.18); color: #7bd7ff; border: 1px solid rgba(107,220,255,.4); }
    .form-control, .form-select {
      background-color: #1c2233;
      border-color: rgba(255,255,255,.15);
      color: #e9eefc;
    }
    .form-control:focus, .form-select:focus {
      border-color: #7bd7ff;
      box-shadow: 0 0 0 .15rem rgba(123,215,255,.25);
    }
    .pulse {
      position: relative;
      overflow: hidden;
    }
    .pulse::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(120deg, transparent 0%, rgba(255,255,255,.08) 50%, transparent 100%);
      transform: translateX(-120%);
      animation: shimmer 3s infinite;
      pointer-events: none;
    }
    @keyframes shimmer { 100% { transform: translateX(120%); } }
    @keyframes fadeSlide { from { opacity:0; transform: translateY(8px); } to { opacity:1; transform: translateY(0);} }
    .fadein { animation: fadeSlide .5s ease; }
    #map{height:340px}
  </style>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg mb-3">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="/dashboard">SpaceBoard</a>
    <button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <div class="navbar-nav gap-2">
        <a class="nav-link" href="/dashboard">Обзор</a>
        <a class="nav-link" href="/dashboard/iss">МКС</a>
        <a class="nav-link" href="/dashboard/jwst">JWST</a>
        <a class="nav-link" href="/dashboard/astro">Астро</a>
    <a class="nav-link" href="/osdr">OSDR</a>
        <a class="nav-link" href="/telemetry">Telemetry CSV/XLSX</a>
      </div>
    </div>
  </div>
</nav>
@yield('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // highlight active link
  (function(){
    const path = location.pathname.replace(/\/$/, '');
    document.querySelectorAll('.nav-link').forEach(el=>{
      if(path && el.getAttribute('href') && path.startsWith(el.getAttribute('href'))) {
        el.classList.add('active');
      }
    });
  })();
</script>
</body>
</html>
