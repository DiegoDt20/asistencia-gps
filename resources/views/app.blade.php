<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="theme-color" content="#0B1120">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="/manifest.json">
<title>Mi Asistencia</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://unpkg.com/lucide@0.454.0/dist/umd/lucide.min.js"></script>

<style>
:root {
  --bg:#0B1120; --bg2:#131C31; --card:#182240; --card2:#1E2A4A;
  --line:#2A3757; --txt:#E8EDF7; --txt2:#94A3C4; --txt3:#5B6B92;
  --azul:#3B82F6; --azul2:#60A5FA;
  --verde:#10B981; --verde2:#34D399;
  --ambar:#F59E0B; --ambar2:#FBBF24;
  --rojo:#EF4444; --rojo2:#F87171;
  --violeta:#8B5CF6;
}
* { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
body {
  font-family:'Inter',-apple-system,BlinkMacSystemFont,system-ui,sans-serif;
  background:var(--bg); color:var(--txt); min-height:100vh;
  background-image:
    radial-gradient(900px 500px at 15% -5%, rgba(59,130,246,.16), transparent 60%),
    radial-gradient(700px 400px at 100% 0%, rgba(139,92,246,.12), transparent 55%);
  background-attachment:fixed;
  padding-bottom:env(safe-area-inset-bottom);
  -webkit-font-smoothing:antialiased;
}
.pantalla { display:none; padding:22px 18px 34px; max-width:440px; margin:0 auto; }
.pantalla.activa { display:block; animation:entra .28s ease; }
@keyframes entra { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:none} }

/* ---------- Iconos ---------- */
.ic { width:20px; height:20px; stroke-width:2; flex-shrink:0; }
.ic-sm { width:16px; height:16px; stroke-width:2; }
.ic-lg { width:30px; height:30px; stroke-width:2; }
.ic-xl { width:38px; height:38px; stroke-width:1.5; }

/* ---------- Marca ---------- */
.marca { text-align:center; padding:22px 0 26px; }
.marca .logo {
  width:66px; height:66px; margin:0 auto 14px; border-radius:20px;
  background:linear-gradient(135deg,var(--azul),var(--violeta));
  display:flex; align-items:center; justify-content:center; color:#fff;
  box-shadow:0 12px 30px rgba(59,130,246,.35);
}
.marca h1 { font-size:1.35rem; font-weight:700; letter-spacing:-.4px; }
.marca p { color:var(--txt2); font-size:.86rem; margin-top:5px; font-weight:400; }

/* ---------- Cabecera app ---------- */
.top { display:flex; align-items:center; gap:13px; margin-bottom:20px; }
.avatar {
  width:48px; height:48px; border-radius:15px; flex-shrink:0;
  background:linear-gradient(135deg,var(--azul),var(--violeta));
  display:flex; align-items:center; justify-content:center;
  font-weight:600; font-size:1.02rem; letter-spacing:.5px;
}
.top .datos { flex:1; min-width:0; }
.top .hola { color:var(--txt2); font-size:.76rem; font-weight:400; }
.top .nombre { font-weight:600; font-size:1.02rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.reloj { text-align:right; }
.reloj .hora { font-size:1.3rem; font-weight:600; font-variant-numeric:tabular-nums; line-height:1.1; letter-spacing:-.5px; }
.reloj .dia { color:var(--txt2); font-size:.7rem; text-transform:capitalize; font-weight:400; }

/* ---------- Tarjetas ---------- */
.card {
  background:linear-gradient(160deg,var(--card),var(--card2));
  border:1px solid var(--line); border-radius:20px; padding:20px; margin-bottom:16px;
  box-shadow:0 4px 20px rgba(0,0,0,.22);
}
.card-tit {
  font-size:.72rem; text-transform:uppercase; letter-spacing:1.2px;
  color:var(--txt2); margin-bottom:14px; font-weight:600;
  display:flex; align-items:center; gap:7px;
}

/* ---------- GPS ---------- */
.gps {
  display:flex; align-items:center; gap:11px;
  padding:13px 16px; border-radius:15px; font-size:.86rem; margin-bottom:16px;
  border:1px solid transparent; font-weight:500; line-height:1.35;
}
.gps .punto { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
.gps.verde { background:rgba(16,185,129,.12); border-color:rgba(16,185,129,.35); color:var(--verde2); }
.gps.verde .punto { background:var(--verde); animation:latido 2s infinite; }
.gps.amarillo { background:rgba(245,158,11,.12); border-color:rgba(245,158,11,.35); color:var(--ambar2); }
.gps.amarillo .punto { background:var(--ambar); }
.gps.rojo { background:rgba(239,68,68,.12); border-color:rgba(239,68,68,.35); color:var(--rojo2); }
.gps.rojo .punto { background:var(--rojo); }
@keyframes latido {
  0%{box-shadow:0 0 0 0 rgba(16,185,129,.55)}
  70%{box-shadow:0 0 0 9px rgba(16,185,129,0)}
  100%{box-shadow:0 0 0 0 rgba(16,185,129,0)}
}

/* ---------- Progreso de jornada ---------- */
.ruta { display:flex; align-items:center; margin-bottom:20px; padding:0 4px; }
.ruta .paso { flex:1; text-align:center; }
.ruta .bola {
  width:36px; height:36px; border-radius:50%; margin:0 auto 7px;
  background:var(--bg2); border:2px solid var(--line); color:var(--txt3);
  display:flex; align-items:center; justify-content:center;
  transition:all .3s;
}
.ruta .paso.hecho .bola { background:linear-gradient(135deg,var(--verde),var(--verde2)); border-color:transparent; color:#04241A; }
.ruta .paso.activo .bola { border-color:var(--azul); color:var(--azul2); box-shadow:0 0 0 4px rgba(59,130,246,.16); }
.ruta .txt { font-size:.63rem; color:var(--txt3); text-transform:uppercase; letter-spacing:.6px; font-weight:600; }
.ruta .paso.hecho .txt { color:var(--verde2); }
.ruta .paso.activo .txt { color:var(--azul2); }
.ruta .linea { height:2px; flex:.55; background:var(--line); margin-bottom:24px; border-radius:2px; transition:background .3s; }
.ruta .linea.on { background:linear-gradient(90deg,var(--verde),var(--verde2)); }

/* ---------- Botones ---------- */
.btn {
  width:100%; padding:16px; border:none; border-radius:16px;
  font-size:.98rem; font-weight:600; cursor:pointer; color:#fff;
  margin-bottom:11px; display:flex; align-items:center; justify-content:center; gap:9px;
  transition:transform .12s, box-shadow .2s, opacity .2s;
  font-family:inherit; letter-spacing:-.1px;
}
.btn:active:not(:disabled) { transform:scale(.975); }
.btn:disabled { opacity:.28; cursor:not-allowed; box-shadow:none; }
.btn-hero { padding:21px; font-size:1.06rem; border-radius:19px; }
.btn-hero .ic { width:22px; height:22px; }
.btn-verde { background:linear-gradient(135deg,#059669,#10B981); box-shadow:0 8px 22px rgba(16,185,129,.3); }
.btn-azul { background:linear-gradient(135deg,#2563EB,#3B82F6); box-shadow:0 8px 22px rgba(59,130,246,.3); }
.btn-amarillo { background:linear-gradient(135deg,#D97706,#F59E0B); box-shadow:0 8px 22px rgba(245,158,11,.28); }
.btn-rojo { background:linear-gradient(135deg,#DC2626,#EF4444); box-shadow:0 8px 22px rgba(239,68,68,.28); }
.btn-gris { background:var(--card2); border:1px solid var(--line); box-shadow:none; color:var(--txt2); }

/* ---------- Formularios ---------- */
.campo { position:relative; margin-bottom:13px; }
.campo .ic-campo {
  position:absolute; left:16px; top:50%; transform:translateY(-50%);
  color:var(--txt3); pointer-events:none; transition:color .2s;
}
.campo input { padding-left:48px; margin-bottom:0; }
.campo:focus-within .ic-campo { color:var(--azul2); }
input, select, textarea {
  width:100%; padding:16px; border-radius:14px; border:1.5px solid var(--line);
  background:rgba(11,17,32,.75); color:var(--txt); font-size:1.02rem;
  margin-bottom:13px; font-family:inherit; font-weight:500;
  transition:border-color .2s, box-shadow .2s;
}
input:focus, select:focus, textarea:focus {
  outline:none; border-color:var(--azul); box-shadow:0 0 0 4px rgba(59,130,246,.13);
}
input::placeholder, textarea::placeholder { color:var(--txt3); font-weight:400; }
textarea { resize:none; }
select {
  appearance:none;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2394A3C4' stroke-width='2' stroke-linecap='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:right 16px center; padding-right:46px;
}

/* ---------- Mensajes ---------- */
.msg {
  padding:14px 16px; border-radius:14px; margin-bottom:15px; font-size:.89rem;
  display:none; line-height:1.45; border:1px solid transparent;
  align-items:flex-start; gap:10px; font-weight:500;
}
.msg.error { background:rgba(239,68,68,.12); border-color:rgba(239,68,68,.32); color:var(--rojo2); display:flex; animation:entra .25s; }
.msg.ok { background:rgba(16,185,129,.12); border-color:rgba(16,185,129,.32); color:var(--verde2); display:flex; animation:entra .25s; }
.msg .ic { margin-top:1px; }

/* ---------- Historial ---------- */
.hist-item {
  display:flex; justify-content:space-between; align-items:center; gap:10px;
  padding:12px 0; border-bottom:1px solid var(--line); font-size:.92rem;
}
.hist-item:last-child { border-bottom:none; padding-bottom:0; }
.hist-item .izq { display:flex; align-items:center; gap:10px; min-width:0; }
.hist-item .ic { color:var(--txt2); }
.hist-item .lbl { font-weight:500; }
.hist-item .hora-m { color:var(--txt2); font-size:.84rem; font-variant-numeric:tabular-nums; }
.etq {
  font-size:.65rem; padding:4px 10px; border-radius:8px; background:var(--line);
  color:var(--txt2); font-weight:600; letter-spacing:.4px; white-space:nowrap;
}
.etq.NORMAL { background:rgba(16,185,129,.16); color:var(--verde2); }
.etq.TARDANZA, .etq.SALIDA_TEMPRANA, .etq.BREAK_EXCEDIDO, .etq.BREAK_CORTO { background:rgba(239,68,68,.16); color:var(--rojo2); }
.vacio { text-align:center; color:var(--txt3); font-size:.88rem; padding:24px 0; }
.vacio .ic-xl { margin:0 auto 10px; display:block; opacity:.5; }

/* ---------- Cámara ---------- */
video { width:100%; border-radius:18px; background:#000; display:block; transform:scaleX(-1); }
.marco { position:relative; margin-bottom:15px; }
.guia { position:absolute; inset:0; border-radius:18px; pointer-events:none; box-shadow:inset 0 0 0 3px rgba(59,130,246,.45); }
.pista {
  display:flex; align-items:flex-start; gap:9px; justify-content:center;
  color:var(--txt2); font-size:.82rem; margin-bottom:15px; line-height:1.5; text-align:left;
}
.pista .ic-sm { margin-top:2px; color:var(--txt3); }

.link { color:var(--azul2); text-align:center; display:block; margin-top:14px; cursor:pointer; font-size:.9rem; font-weight:500; }
.pie {
  display:flex; align-items:center; justify-content:center; gap:8px;
  color:var(--txt3); font-size:.7rem; margin-top:22px; line-height:1.6; text-align:center;
}
</style>
</head>
<body>

<!-- ============ LOGIN ============ -->
<div class="pantalla activa" id="p-login">
  <div class="marca">
    <div class="logo"><i data-lucide="clock" class="ic-lg"></i></div>
    <h1>Control de Asistencia</h1>
    <p>Marca tu jornada de forma segura</p>
  </div>
  <div class="card">
    <div class="msg" id="login-msg"></div>
    <div class="campo">
      <i data-lucide="id-card" class="ic ic-campo"></i>
      <input type="tel" id="dni" placeholder="DNI (8 dígitos)" maxlength="8" inputmode="numeric" autocomplete="username">
    </div>
    <div class="campo">
      <i data-lucide="lock" class="ic ic-campo"></i>
      <input type="password" id="pin" placeholder="PIN (6 dígitos)" maxlength="6" inputmode="numeric" autocomplete="current-password">
    </div>
    <button class="btn btn-azul" onclick="login()"><i data-lucide="log-in" class="ic"></i> Ingresar</button>
    <span class="link" onclick="olvidePin()">Olvidé mi PIN</span>
  </div>
  <div class="pie">
    <i data-lucide="shield-check" class="ic-sm"></i>
    <span>Tus datos de ubicación y fotografías se tratan conforme a la Ley N.° 29733</span>
  </div>
</div>

<!-- ============ PRINCIPAL ============ -->
<div class="pantalla" id="p-main">
  <div class="top">
    <div class="avatar" id="avatar">··</div>
    <div class="datos">
      <div class="hola">Hola,</div>
      <div class="nombre" id="saludo"></div>
    </div>
    <div class="reloj">
      <div class="hora" id="reloj-hora">--:--</div>
      <div class="dia" id="reloj-dia"></div>
    </div>
  </div>

  <div class="gps rojo" id="gps-estado"><span class="punto"></span><span>Buscando señal GPS…</span></div>
  <div class="msg" id="main-msg"></div>

  <div class="ruta" id="ruta">
    <div class="paso"><div class="bola"><i data-lucide="log-in" class="ic-sm"></i></div><div class="txt">Ingreso</div></div>
    <div class="linea"></div>
    <div class="paso"><div class="bola"><i data-lucide="coffee" class="ic-sm"></i></div><div class="txt">Break</div></div>
    <div class="linea"></div>
    <div class="paso"><div class="bola"><i data-lucide="flag" class="ic-sm"></i></div><div class="txt">Salida</div></div>
  </div>

  <div class="card">
    <button class="btn btn-verde btn-hero" id="b-ingreso" onclick="iniciarMarcacion('INGRESO')" disabled><i data-lucide="circle-check-big" class="ic"></i> Marcar Ingreso</button>
    <button class="btn btn-amarillo" id="b-break-i" onclick="marcarSinFoto('BREAK_INICIO')" disabled><i data-lucide="coffee" class="ic"></i> Iniciar Break</button>
    <button class="btn btn-amarillo" id="b-break-f" onclick="marcarSinFoto('BREAK_FIN')" disabled><i data-lucide="undo-2" class="ic"></i> Terminar Break</button>
    <button class="btn btn-azul" id="b-salida" onclick="iniciarMarcacion('SALIDA')" disabled><i data-lucide="flag" class="ic"></i> Marcar Salida</button>
  </div>

  <div class="card">
    <div class="card-tit"><i data-lucide="list-checks" class="ic-sm"></i> Marcaciones de hoy</div>
    <div id="hoy-lista"></div>
  </div>

  <div class="card">
    <button class="btn btn-rojo" id="b-urgencia" onclick="mostrar('p-urgencia'); iniciarCamara()" disabled><i data-lucide="triangle-alert" class="ic"></i> Salida de Urgencia</button>
    <div class="pista" style="margin:2px 0 0">
      <i data-lucide="info" class="ic-sm"></i>
      <span>Úsalo solo ante imprevistos. Cerrará tu jornada.</span>
    </div>
  </div>

  <button class="btn btn-gris" onclick="logout()"><i data-lucide="log-out" class="ic"></i> Cerrar sesión</button>
</div>

<!-- ============ CÁMARA ============ -->
<div class="pantalla" id="p-camara">
  <div class="marca" style="padding:6px 0 18px">
    <h1 id="camara-titulo">Selfie de marcación</h1>
  </div>
  <div class="card">
    <div class="marco">
      <video id="video" autoplay playsinline></video>
      <div class="guia"></div>
    </div>
    <canvas id="canvas" style="display:none"></canvas>
    <div class="pista">
      <i data-lucide="scan-face" class="ic-sm"></i>
      <span>Encuadra tu rostro y parte del entorno donde te encuentras.</span>
    </div>
    <button class="btn btn-verde btn-hero" onclick="capturarYEnviar()"><i data-lucide="camera" class="ic"></i> Tomar foto y marcar</button>
    <button class="btn btn-gris" onclick="cancelarCamara()"><i data-lucide="x" class="ic"></i> Cancelar</button>
  </div>
</div>

<!-- ============ URGENCIA ============ -->
<div class="pantalla" id="p-urgencia">
  <div class="marca" style="padding:6px 0 18px">
    <h1>Salida de Urgencia</h1>
    <p>Registro inmediato — justificas después</p>
  </div>
  <div class="card">
    <div class="msg" id="urg-msg"></div>
    <select id="urg-motivo">
      <option value="salud">Salud</option>
      <option value="familiar">Familiar</option>
      <option value="personal">Personal</option>
      <option value="otro">Otro</option>
    </select>
    <textarea id="urg-desc" rows="3" placeholder="Describe brevemente la urgencia"></textarea>
    <div class="marco">
      <video id="urg-video" autoplay playsinline></video>
      <div class="guia"></div>
    </div>
    <button class="btn btn-rojo btn-hero" onclick="enviarUrgencia()"><i data-lucide="triangle-alert" class="ic"></i> Confirmar y cerrar jornada</button>
    <button class="btn btn-gris" onclick="cancelarUrgencia()"><i data-lucide="x" class="ic"></i> Cancelar</button>
  </div>
</div>

<script>
const API = '/api/trabajador';
let token = localStorage.getItem('token');
let gps = null;
let tipoPendiente = null;
let streamActivo = null;

/* Redibuja los iconos SVG tras cambios en el DOM */
function iconos() { if (window.lucide) lucide.createIcons(); }

/* Iconos por tipo de marcación */
const ICONO_TIPO = {
  INGRESO: 'log-in',
  BREAK_INICIO: 'coffee',
  BREAK_FIN: 'undo-2',
  SALIDA: 'flag',
  URGENCIA: 'triangle-alert',
};
const NOMBRE_TIPO = {
  INGRESO: 'Ingreso',
  BREAK_INICIO: 'Inicio de break',
  BREAK_FIN: 'Fin de break',
  SALIDA: 'Salida',
  URGENCIA: 'Urgencia',
};

/* ---------- Utilidades ---------- */
function mostrar(id) {
  document.querySelectorAll('.pantalla').forEach(p => p.classList.remove('activa'));
  document.getElementById(id).classList.add('activa');
  window.scrollTo(0, 0);
  iconos();
}

function msg(id, texto, tipo) {
  const el = document.getElementById(id);
  const ico = tipo === 'ok' ? 'circle-check' : 'circle-alert';
  el.innerHTML = '<i data-lucide="' + ico + '" class="ic"></i><span></span>';
  el.querySelector('span').textContent = texto;
  el.className = 'msg ' + tipo;
  iconos();
  setTimeout(() => { el.className = 'msg'; }, 6000);
}

function fingerprint() {
  const datos = navigator.userAgent + screen.width + 'x' + screen.height + navigator.language;
  let h = 0;
  for (let i = 0; i < datos.length; i++) { h = ((h << 5) - h + datos.charCodeAt(i)) | 0; }
  return 'fp_' + Math.abs(h);
}

async function api(ruta, opciones = {}) {
  opciones.headers = Object.assign({
    'Accept': 'application/json',
    'Authorization': 'Bearer ' + token,
    'X-Device-Fingerprint': fingerprint(),
  }, opciones.headers || {});
  const r = await fetch(API + ruta, opciones);
  const data = await r.json().catch(() => ({}));
  if (r.status === 401 && ruta !== '/login') { logout(); }
  return { ok: r.ok, status: r.status, data };
}

/* ---------- Reloj ---------- */
function ticTac() {
  const d = new Date();
  document.getElementById('reloj-hora').textContent =
    d.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', hour12: false });
  document.getElementById('reloj-dia').textContent =
    d.toLocaleDateString('es-PE', { weekday: 'short', day: 'numeric', month: 'short' });
}
setInterval(ticTac, 1000);
ticTac();

/* ---------- Login ---------- */
async function login() {
  const dni = document.getElementById('dni').value.trim();
  const pin = document.getElementById('pin').value.trim();
  const r = await api('/login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ dni, pin }),
  });
  if (!r.ok) { msg('login-msg', r.data.mensaje || 'Error al ingresar', 'error'); return; }
  token = r.data.token;
  localStorage.setItem('token', token);
  localStorage.setItem('nombre', r.data.trabajador.nombres);
  localStorage.setItem('apellido', r.data.trabajador.apellidos || '');
  if (r.data.requiere_consentimiento) {
    if (confirm('Para usar el sistema debes aceptar el tratamiento de tus datos personales (ubicación GPS y fotografías) según la Ley 29733 y la política de privacidad de la empresa. ¿Aceptas?')) {
      await api('/consentimiento', { method: 'POST' });
    } else { logout(); return; }
  }
  entrarApp();
}

async function olvidePin() {
  const dni = document.getElementById('dni').value.trim();
  if (dni.length !== 8) { msg('login-msg', 'Escribe tu DNI primero', 'error'); return; }
  const r = await fetch(API + '/olvide-pin', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ dni }),
  });
  const data = await r.json();
  msg('login-msg', data.mensaje, 'ok');
}

function logout() {
  if (token) api('/logout', { method: 'POST' });
  token = null;
  localStorage.removeItem('token');
  mostrar('p-login');
}

function entrarApp() {
  const nom = localStorage.getItem('nombre') || '';
  const ape = localStorage.getItem('apellido') || '';
  document.getElementById('saludo').textContent = (nom + ' ' + ape).trim();
  document.getElementById('avatar').textContent =
    ((nom[0] || '') + (ape[0] || '')).toUpperCase() || '··';
  mostrar('p-main');
  ticTac();
  iniciarGPS();
  cargarEstado();
}

/* ---------- GPS ---------- */
function pintarGps(clase, texto) {
  const el = document.getElementById('gps-estado');
  el.className = 'gps ' + clase;
  el.innerHTML = '<span class="punto"></span><span></span>';
  el.querySelector('span:last-child').textContent = texto;
}

function iniciarGPS() {
  if (!navigator.geolocation) {
    pintarGps('rojo', 'Tu navegador no soporta GPS');
    return;
  }
  navigator.geolocation.watchPosition(
    pos => {
      gps = {
        lat: pos.coords.latitude,
        lng: pos.coords.longitude,
        acc: Math.round(pos.coords.accuracy),
      };
      if (gps.acc <= 30) pintarGps('verde', 'GPS excelente · precisión ±' + gps.acc + ' m');
      else if (gps.acc <= 100) pintarGps('amarillo', 'GPS aceptable · precisión ±' + gps.acc + ' m');
      else pintarGps('rojo', 'Precisión insuficiente (±' + gps.acc + ' m). Muévete a un lugar abierto.');
      actualizarBotones();
    },
    err => {
      if (err.code === 1) pintarGps('rojo', 'Permiso de ubicación bloqueado. Actívalo en tu navegador.');
      else if (err.code === 2) pintarGps('rojo', 'Activa el GPS de tu teléfono.');
      else pintarGps('rojo', 'GPS lento. Muévete a un espacio abierto.');
      gps = null;
      actualizarBotones();
    },
    { enableHighAccuracy: true, maximumAge: 10000, timeout: 15000 }
  );
}

/* ---------- Estado del día ---------- */
let estadoHoy = null;

async function cargarEstado() {
  const r = await api('/estado-hoy');
  if (!r.ok) return;
  estadoHoy = r.data;

  const lista = document.getElementById('hoy-lista');
  if (r.data.marcaciones.length === 0) {
    lista.innerHTML = '<div class="vacio"><i data-lucide="calendar-clock" class="ic-xl"></i>Aún no has marcado hoy</div>';
  } else {
    lista.innerHTML = r.data.marcaciones.map(function(m) {
      const ico = ICONO_TIPO[m.tipo] || 'circle';
      const nom = NOMBRE_TIPO[m.tipo] || m.tipo;
      return '<div class="hist-item">' +
        '<span class="izq"><i data-lucide="' + ico + '" class="ic-sm ic"></i>' +
        '<span class="lbl">' + nom + '</span>' +
        '<span class="hora-m">' + m.hora + '</span></span>' +
        '<span class="etq ' + m.etiqueta + '">' + m.etiqueta.replace('_', ' ') + '</span></div>';
    }).join('');
  }
  iconos();

  if (r.data.jornada_pendiente) {
    msg('main-msg', 'Tu jornada anterior quedó sin salida. Contacta al administrador para justificarla.', 'error');
  }
  actualizarBotones();
  pintarRuta();
}

function pintarRuta() {
  if (!estadoHoy) return;
  const tipos = estadoHoy.marcaciones.map(m => m.tipo);
  const hayIngreso = tipos.includes('INGRESO');
  const hayBreak = tipos.includes('BREAK_FIN');
  const enBreak = tipos.includes('BREAK_INICIO') && !hayBreak;
  const haySalida = tipos.includes('SALIDA') || tipos.includes('URGENCIA');

  const pasos = document.querySelectorAll('#ruta .paso');
  const lineas = document.querySelectorAll('#ruta .linea');
  const bolas = ['log-in', 'coffee', 'flag'];

  pasos.forEach((p, i) => {
    p.className = 'paso';
    p.querySelector('.bola').innerHTML = '<i data-lucide="' + bolas[i] + '" class="ic-sm"></i>';
  });
  lineas.forEach(l => l.className = 'linea');

  const check = '<i data-lucide="check" class="ic-sm"></i>';

  if (hayIngreso) { pasos[0].className = 'paso hecho'; pasos[0].querySelector('.bola').innerHTML = check; }
  else { pasos[0].className = 'paso activo'; }

  if (hayBreak) { pasos[1].className = 'paso hecho'; pasos[1].querySelector('.bola').innerHTML = check; lineas[0].className = 'linea on'; }
  else if (enBreak) { pasos[1].className = 'paso activo'; lineas[0].className = 'linea on'; }
  else if (hayIngreso) { lineas[0].className = 'linea on'; }

  if (haySalida) { pasos[2].className = 'paso hecho'; pasos[2].querySelector('.bola').innerHTML = check; lineas[1].className = 'linea on'; }

  iconos();
}

function actualizarBotones() {
  if (!estadoHoy) return;
  const gpsOk = gps !== null && gps.acc <= 100;
  document.getElementById('b-ingreso').disabled = !(estadoHoy.puede.ingreso && gpsOk);
  document.getElementById('b-break-i').disabled = !(estadoHoy.puede.break_inicio && gpsOk);
  document.getElementById('b-break-f').disabled = !(estadoHoy.puede.break_fin && gpsOk);
  document.getElementById('b-salida').disabled = !(estadoHoy.puede.salida && gpsOk);
  document.getElementById('b-urgencia').disabled = !(estadoHoy.puede.salida && gpsOk);
}

/* ---------- Marcación sin foto (breaks) ---------- */
async function marcarSinFoto(tipo) {
  if (!gps) return;
  const fd = new FormData();
  fd.append('tipo', tipo);
  fd.append('latitud', gps.lat);
  fd.append('longitud', gps.lng);
  fd.append('precision_gps', gps.acc);
  fd.append('hora_telefono', new Date().toISOString());
  const r = await api('/marcar', { method: 'POST', body: fd });
  msg('main-msg', r.data.mensaje || 'Error', r.ok ? 'ok' : 'error');
  cargarEstado();
}

/* ---------- Marcación con foto ---------- */
async function iniciarMarcacion(tipo) {
  tipoPendiente = tipo;
  document.getElementById('camara-titulo').textContent =
    tipo === 'INGRESO' ? 'Selfie de ingreso' : 'Selfie de salida';
  mostrar('p-camara');
  await iniciarCamara('video');
}

async function iniciarCamara(videoId = 'urg-video') {
  try {
    streamActivo = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'user', width: { ideal: 800 }, height: { ideal: 600 } },
    });
    document.getElementById(videoId).srcObject = streamActivo;
  } catch (e) {
    alert('La cámara es obligatoria para marcar. Activa el permiso de cámara en tu navegador.');
    detenerCamara();
    mostrar('p-main');
  }
}

function detenerCamara() {
  if (streamActivo) { streamActivo.getTracks().forEach(function(t) { t.stop(); }); streamActivo = null; }
}

function cancelarCamara() { detenerCamara(); mostrar('p-main'); }
function cancelarUrgencia() { detenerCamara(); mostrar('p-main'); }

function fotoDesdeVideo(videoId) {
  return new Promise(function(resolve) {
    const video = document.getElementById(videoId);
    const canvas = document.getElementById('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    canvas.toBlob(function(blob) { resolve(blob); }, 'image/jpeg', 0.85);
  });
}

async function capturarYEnviar() {
  if (!gps || !tipoPendiente) return;
  const foto = await fotoDesdeVideo('video');
  detenerCamara();
  const fd = new FormData();
  fd.append('tipo', tipoPendiente);
  fd.append('latitud', gps.lat);
  fd.append('longitud', gps.lng);
  fd.append('precision_gps', gps.acc);
  fd.append('hora_telefono', new Date().toISOString());
  fd.append('foto', foto, 'selfie.jpg');
  const r = await api('/marcar', { method: 'POST', body: fd });
  mostrar('p-main');
  msg('main-msg', r.data.mensaje || 'Error', r.ok ? 'ok' : 'error');
  tipoPendiente = null;
  cargarEstado();
}

async function enviarUrgencia() {
  if (!gps) return;
  const desc = document.getElementById('urg-desc').value.trim();
  if (desc.length < 5) { msg('urg-msg', 'Describe la urgencia', 'error'); return; }
  const foto = await fotoDesdeVideo('urg-video');
  detenerCamara();
  const fd = new FormData();
  fd.append('motivo', document.getElementById('urg-motivo').value);
  fd.append('descripcion', desc);
  fd.append('latitud', gps.lat);
  fd.append('longitud', gps.lng);
  fd.append('precision_gps', gps.acc);
  fd.append('hora_telefono', new Date().toISOString());
  fd.append('foto', foto, 'selfie.jpg');
  const r = await api('/urgencia', { method: 'POST', body: fd });
  mostrar('p-main');
  msg('main-msg', r.data.mensaje || 'Error', r.ok ? 'ok' : 'error');
  cargarEstado();
}

/* ---------- Arranque ---------- */
iconos();
if (token) { entrarApp(); } else { mostrar('p-login'); }
</script>
</body>
</html>
