<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel Administrativo — Control de Asistencia</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/lucide@0.454.0/dist/umd/lucide.min.js"></script>
<style>
:root {
  --bg:#F6F8FB; --panel:#FFFFFF; --linea:#E5EAF2; --linea2:#F1F4F9;
  --txt:#111827; --txt2:#6B7280; --txt3:#9CA3AF;
  --azul:#2563EB; --azul-l:#EFF4FF;
  --violeta:#7C3AED; --violeta-l:#F3EFFF;
  --verde:#059669; --verde-l:#ECFDF5;
  --ambar:#D97706; --ambar-l:#FFFBEB;
  --rojo:#DC2626; --rojo-l:#FEF2F2;
  --sidebar:#0F1729;
  --sombra:0 1px 2px rgba(16,24,40,.05);
  --sombra-md:0 4px 16px rgba(16,24,40,.07);
}
* { margin:0; padding:0; box-sizing:border-box; }
body {
  font-family:'Inter',-apple-system,BlinkMacSystemFont,system-ui,sans-serif;
  background:var(--bg); color:var(--txt); font-size:14px;
  -webkit-font-smoothing:antialiased;
}
.oculto { display:none !important; }
.ic { width:18px; height:18px; stroke-width:2; flex-shrink:0; }
.ic-sm { width:15px; height:15px; stroke-width:2; }
.ic-lg { width:22px; height:22px; stroke-width:2; }
.ic-xl { width:34px; height:34px; stroke-width:1.5; }

/* ================= LOGIN ================= */
#login-wrap {
  min-height:100vh; display:flex; align-items:center; justify-content:center;
  background:var(--sidebar);
  background-image:
    radial-gradient(700px 400px at 20% 0%, rgba(37,99,235,.22), transparent 60%),
    radial-gradient(600px 400px at 100% 100%, rgba(124,58,237,.18), transparent 55%);
}
#login-box { background:#fff; padding:38px; border-radius:18px; width:390px; box-shadow:0 24px 60px rgba(0,0,0,.35); }
.login-logo {
  width:54px; height:54px; border-radius:15px; margin-bottom:18px; color:#fff;
  background:linear-gradient(135deg,var(--azul),var(--violeta));
  display:flex; align-items:center; justify-content:center;
}
#login-box h1 { font-size:1.24rem; margin-bottom:5px; letter-spacing:-.4px; }
#login-box p { color:var(--txt2); font-size:.88rem; margin-bottom:24px; }

/* ================= LAYOUT ================= */
#app { display:flex; min-height:100vh; }

aside {
  width:236px; background:var(--sidebar); color:#CBD5E1; flex-shrink:0;
  display:flex; flex-direction:column; position:sticky; top:0; height:100vh;
}
.marca { padding:20px 18px; display:flex; align-items:center; gap:11px; border-bottom:1px solid rgba(255,255,255,.07); }
.marca .cuadro {
  width:36px; height:36px; border-radius:10px; color:#fff; flex-shrink:0;
  background:linear-gradient(135deg,var(--azul),var(--violeta));
  display:flex; align-items:center; justify-content:center;
}
.marca .txt strong { color:#fff; font-size:.88rem; display:block; line-height:1.25; }
.marca .txt span { font-size:.72rem; color:#7C8BA5; }

.menu { padding:14px 12px; flex:1; overflow-y:auto; }
.menu-lbl { font-size:.66rem; text-transform:uppercase; letter-spacing:1px; color:#5D6B85; padding:12px 10px 7px; font-weight:600; }
.menu button {
  width:100%; background:none; border:none; color:#A8B5CC; cursor:pointer;
  padding:10px 11px; border-radius:9px; display:flex; align-items:center; gap:11px;
  font-size:.87rem; font-family:inherit; font-weight:500; margin-bottom:2px;
  transition:background .15s, color .15s; text-align:left;
}
.menu button:hover { background:rgba(255,255,255,.06); color:#E2E8F0; }
.menu button.activo { background:var(--azul); color:#fff; box-shadow:0 4px 12px rgba(37,99,235,.35); }
.menu .badge {
  margin-left:auto; background:var(--rojo); color:#fff; font-size:.68rem;
  padding:2px 7px; border-radius:20px; font-weight:600; min-width:20px; text-align:center;
}
.menu button.activo .badge { background:rgba(255,255,255,.28); }

.usuario { padding:14px; border-top:1px solid rgba(255,255,255,.07); display:flex; align-items:center; gap:10px; }
.usuario .av {
  width:34px; height:34px; border-radius:9px; flex-shrink:0; color:#fff; font-size:.78rem; font-weight:600;
  background:linear-gradient(135deg,var(--azul),var(--violeta));
  display:flex; align-items:center; justify-content:center;
}
.usuario .info { flex:1; min-width:0; }
.usuario .info strong { color:#fff; font-size:.82rem; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.usuario .info span { font-size:.7rem; color:#7C8BA5; }
.usuario button { background:none; border:none; color:#7C8BA5; cursor:pointer; padding:6px; border-radius:7px; display:flex; }
.usuario button:hover { background:rgba(255,255,255,.08); color:#E2E8F0; }

.contenido { flex:1; min-width:0; }
.barra {
  background:var(--panel); border-bottom:1px solid var(--linea);
  padding:16px 28px; display:flex; align-items:center; justify-content:space-between;
  position:sticky; top:0; z-index:100;
}
.barra h1 { font-size:1.06rem; letter-spacing:-.3px; }
.barra .fecha { color:var(--txt2); font-size:.82rem; display:flex; align-items:center; gap:7px; }
main { padding:24px 28px 40px; max-width:1500px; }
.tab { display:none; }
.tab.activo { display:block; animation:fade .25s ease; }
@keyframes fade { from{opacity:0;transform:translateY(6px)} to{opacity:1;transform:none} }

/* ================= COMPONENTES ================= */
.cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:14px; margin-bottom:22px; }
.card {
  background:var(--panel); padding:18px; border-radius:14px; border:1px solid var(--linea);
  box-shadow:var(--sombra); display:flex; align-items:flex-start; gap:14px;
}
.card .cubo { width:42px; height:42px; border-radius:11px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.card .num { font-size:1.72rem; font-weight:700; line-height:1.1; font-variant-numeric:tabular-nums; letter-spacing:-1px; }
.card .lbl { color:var(--txt2); font-size:.79rem; margin-top:3px; line-height:1.35; }
.c-azul .cubo { background:var(--azul-l); color:var(--azul); }
.c-verde .cubo { background:var(--verde-l); color:var(--verde); }
.c-ambar .cubo { background:var(--ambar-l); color:var(--ambar); }
.c-rojo .cubo { background:var(--rojo-l); color:var(--rojo); }
.c-violeta .cubo { background:var(--violeta-l); color:var(--violeta); }
.c-verde .num { color:var(--verde); }
.c-rojo .num { color:var(--rojo); }
.c-ambar .num { color:var(--ambar); }

.panel { background:var(--panel); border-radius:14px; border:1px solid var(--linea); box-shadow:var(--sombra); margin-bottom:20px; overflow:hidden; }
.panel-head { padding:16px 20px; border-bottom:1px solid var(--linea2); display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; }
.panel-head h2 { font-size:.95rem; display:flex; align-items:center; gap:9px; letter-spacing:-.2px; }
.panel-head h2 .ic { color:var(--txt2); }
.panel-body { padding:20px; }
.panel-body.limpio { padding:0; }

table { width:100%; border-collapse:collapse; font-size:.85rem; }
th {
  background:#FAFBFD; padding:11px 16px; text-align:left; border-bottom:1px solid var(--linea);
  font-size:.71rem; text-transform:uppercase; letter-spacing:.7px; color:var(--txt2); font-weight:600; white-space:nowrap;
}
td { padding:12px 16px; border-bottom:1px solid var(--linea2); vertical-align:middle; }
td.num { font-variant-numeric:tabular-nums; text-align:right; }
th.num { text-align:right; }
tbody tr:hover td { background:#FAFBFD; }
tbody tr:last-child td { border-bottom:none; }
.tabla-wrap { overflow-x:auto; }
.sub { color:var(--txt3); font-size:.76rem; }
.fila-total td { background:#F6F8FB !important; font-weight:700; border-top:2px solid var(--linea); }

input, select, textarea {
  padding:9px 12px; border:1px solid #D5DBE7; border-radius:9px; font-size:.86rem;
  width:100%; font-family:inherit; background:#fff; color:var(--txt); transition:border-color .15s, box-shadow .15s;
}
input:focus, select:focus, textarea:focus { outline:none; border-color:var(--azul); box-shadow:0 0 0 3px rgba(37,99,235,.11); }
label { display:block; font-size:.75rem; color:var(--txt2); margin-bottom:5px; font-weight:500; }
select {
  appearance:none; padding-right:32px;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236B7280' stroke-width='2' stroke-linecap='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:right 10px center;
}
.fila { display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
.fila + .fila { margin-top:12px; }
.fila > div { flex:1; min-width:145px; }
.fila > div.fijo { flex:0 0 auto; min-width:0; }
.buscador { position:relative; }
.buscador .ic { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--txt3); }
.buscador input { padding-left:34px; }

.btn {
  padding:9px 15px; border:none; border-radius:9px; cursor:pointer; font-size:.84rem;
  font-weight:600; color:#fff; font-family:inherit; display:inline-flex;
  align-items:center; gap:7px; transition:filter .15s, transform .1s; white-space:nowrap;
}
.btn:hover { filter:brightness(1.08); }
.btn:active { transform:scale(.98); }
.btn-azul { background:var(--azul); }
.btn-verde { background:var(--verde); }
.btn-rojo { background:var(--rojo); }
.btn-gris { background:#fff; color:var(--txt2); border:1px solid #D5DBE7; }
.btn-gris:hover { background:#F6F8FB; }
.btn-sm { padding:6px 10px; font-size:.78rem; border-radius:7px; }
.btn-sm .ic-sm { width:14px; height:14px; }
.acciones { display:flex; gap:6px; flex-wrap:wrap; }

.tag { padding:3px 9px; border-radius:20px; font-size:.72rem; font-weight:600; display:inline-flex; align-items:center; gap:5px; white-space:nowrap; }
.tag::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; }
.tag.pendiente { background:var(--ambar-l); color:#92400E; }
.tag.aprobado, .tag.justificada, .tag.activo { background:var(--verde-l); color:#065F46; }
.tag.rechazado, .tag.no_justificada, .tag.archivado { background:var(--rojo-l); color:#991B1B; }
.tag.suspendido { background:#FFF7ED; color:#9A3412; }
.mini { padding:2px 7px; border-radius:6px; font-size:.68rem; font-weight:600; }
.mini.excep { background:var(--ambar-l); color:#92400E; }
.mini.retro { background:var(--violeta-l); color:#5B21B6; }

.msg { padding:12px 15px; border-radius:10px; margin-bottom:18px; font-size:.86rem; display:none; align-items:center; gap:10px; font-weight:500; }
.msg.ok { background:var(--verde-l); color:#065F46; border:1px solid #A7F3D0; display:flex; }
.msg.error { background:var(--rojo-l); color:#991B1B; border:1px solid #FECACA; display:flex; }

.vacio { text-align:center; padding:40px 20px; color:var(--txt3); }
.vacio .ic-xl { margin:0 auto 10px; display:block; opacity:.45; }

.modal { position:fixed; inset:0; background:rgba(15,23,41,.55); backdrop-filter:blur(3px); display:flex; align-items:center; justify-content:center; z-index:9999; animation:fade .18s; }
.modal-box { background:#fff; padding:28px; border-radius:16px; width:430px; max-width:92vw; box-shadow:0 24px 60px rgba(0,0,0,.28); }
.modal-box .cubo-top { width:46px; height:46px; border-radius:12px; background:var(--azul-l); color:var(--azul); display:flex; align-items:center; justify-content:center; margin-bottom:15px; }
.modal-box h3 { font-size:1.05rem; margin-bottom:6px; }
.modal-box p { color:var(--txt2); font-size:.85rem; line-height:1.55; }
.pin-grande {
  font-size:2.1rem; font-weight:700; letter-spacing:9px; text-align:center;
  background:#F6F8FB; border:1px dashed #C7D2E4; padding:20px; border-radius:12px;
  margin:18px 0; font-variant-numeric:tabular-nums; color:var(--azul);
}

#mapa, #mapa-hist { height:520px; }
.leaflet-pin { display:flex; align-items:center; justify-content:center; border-radius:50%; color:#fff; font-weight:700; font-size:.72rem; border:3px solid #fff; box-shadow:0 2px 10px rgba(0,0,0,.28); }
.leyenda { display:flex; gap:18px; flex-wrap:wrap; padding:12px 20px; border-top:1px solid var(--linea2); font-size:.78rem; color:var(--txt2); }
.leyenda span { display:flex; align-items:center; gap:6px; }
.leyenda i.pt { width:10px; height:10px; border-radius:50%; display:block; }
.aviso { padding:12px 20px; background:#FAFBFD; border-top:1px solid var(--linea2); font-size:.78rem; color:var(--txt2); display:flex; gap:9px; line-height:1.5; }
.aviso .ic-sm { margin-top:2px; flex-shrink:0; color:var(--txt3); }

@media (max-width:900px) {
  aside { position:fixed; left:-236px; z-index:200; transition:left .25s; }
  aside.abierta { left:0; }
  main { padding:18px; }
  .barra { padding:14px 18px; }
}
</style>
</head>
<body>

<!-- ================= LOGIN ================= -->
<div id="login-wrap">
  <div id="login-box">
    <div class="login-logo"><i data-lucide="shield-check" class="ic-lg"></i></div>
    <h1>Panel Administrativo</h1>
    <p>Sistema de Control de Asistencia</p>
    <div class="msg" id="login-msg"></div>
    <label>Correo electrónico</label>
    <input type="email" id="l-email" value="admin@empresa.com" style="margin-bottom:14px">
    <label>Contraseña</label>
    <input type="password" id="l-pass" style="margin-bottom:20px" onkeydown="if(event.key==='Enter')loginAdmin()">
    <button class="btn btn-azul" style="width:100%;justify-content:center" onclick="loginAdmin()">
      <i data-lucide="log-in" class="ic"></i> Ingresar
    </button>
  </div>
</div>

<!-- ================= APP ================= -->
<div id="app" class="oculto">

  <aside id="sidebar">
    <div class="marca">
      <div class="cuadro"><i data-lucide="clock" class="ic-lg"></i></div>
      <div class="txt"><strong>Control de Asistencia</strong><span>Panel administrativo</span></div>
    </div>
    <div class="menu">
      <div class="menu-lbl">General</div>
      <button class="activo" onclick="tab('dashboard',this)"><i data-lucide="layout-dashboard" class="ic"></i> Dashboard</button>
      <button onclick="tab('trabajadores',this)"><i data-lucide="users" class="ic"></i> Trabajadores</button>
      <div class="menu-lbl">Gestión</div>
      <button onclick="tab('permisos',this)"><i data-lucide="calendar-check" class="ic"></i> Permisos <span class="badge oculto" id="badge-permisos"></span></button>
      <button onclick="tab('urgencias',this)"><i data-lucide="triangle-alert" class="ic"></i> Urgencias <span class="badge oculto" id="badge-urgencias"></span></button>
      <div class="menu-lbl">Análisis</div>
      <button onclick="tab('reportes',this)"><i data-lucide="file-bar-chart" class="ic"></i> Reportes</button>
      <button onclick="tab('mapa',this)"><i data-lucide="map-pin" class="ic"></i> Mapa</button>
      <div class="menu-lbl">Sistema</div>
      <button onclick="tab('auditoria',this)"><i data-lucide="scroll-text" class="ic"></i> Auditoría</button>
      <button onclick="tab('config',this)"><i data-lucide="settings" class="ic"></i> Configuración</button>
    </div>
    <div class="usuario">
      <div class="av" id="admin-av">A</div>
      <div class="info"><strong id="admin-nombre"></strong><span>Administrador</span></div>
      <button onclick="logoutAdmin()" title="Cerrar sesión"><i data-lucide="log-out" class="ic"></i></button>
    </div>
  </aside>

  <div class="contenido">
    <div class="barra">
      <h1 id="titulo-seccion">Dashboard</h1>
      <div class="fecha"><i data-lucide="calendar" class="ic-sm"></i> <span id="fecha-hoy"></span></div>
    </div>

    <main>
      <div class="msg" id="msg-global"></div>

      <!-- ===== DASHBOARD ===== -->
      <div class="tab activo" id="t-dashboard">
        <div class="cards" id="dash-cards"></div>
        <div class="panel">
          <div class="panel-head">
            <h2><i data-lucide="map-pin" class="ic"></i> Ubicación de trabajadores — hoy</h2>
            <button class="btn btn-gris btn-sm" onclick="cargarDashboard()"><i data-lucide="refresh-cw" class="ic-sm"></i> Actualizar</button>
          </div>
          <div class="panel-body limpio"><div id="mapa"></div></div>
          <div class="leyenda">
            <span><i class="pt" style="background:#059669"></i> Trabajando</span>
            <span><i class="pt" style="background:#D97706"></i> En break</span>
            <span><i class="pt" style="background:#DC2626"></i> Urgencia</span>
            <span><i class="pt" style="background:#6B7280"></i> Jornada cerrada o sin señal reciente</span>
          </div>
        </div>
      </div>

      <!-- ===== TRABAJADORES ===== -->
      <div class="tab" id="t-trabajadores">
        <div class="panel">
          <div class="panel-head"><h2><i data-lucide="user-plus" class="ic"></i> Nuevo trabajador</h2></div>
          <div class="panel-body">
            <div class="fila">
              <div><label>DNI</label><input id="n-dni" maxlength="8" placeholder="8 dígitos"></div>
              <div><label>Nombres</label><input id="n-nombres"></div>
              <div><label>Apellidos</label><input id="n-apellidos"></div>
            </div>
            <div class="fila">
              <div><label>Teléfono</label><input id="n-telefono"></div>
              <div><label>Área o cargo</label><input id="n-area"></div>
              <div><label>Fecha de ingreso</label><input type="date" id="n-fecha"></div>
              <div class="fijo"><button class="btn btn-verde" onclick="crearTrabajador()"><i data-lucide="plus" class="ic-sm"></i> Crear</button></div>
            </div>
          </div>
        </div>
        <div class="panel">
          <div class="panel-head">
            <h2><i data-lucide="users" class="ic"></i> Trabajadores</h2>
            <div class="fila" style="flex:0 0 auto">
              <div class="buscador"><i data-lucide="search" class="ic-sm ic"></i>
                <input id="buscar-trab" placeholder="Buscar nombre o DNI" oninput="cargarTrabajadores()" style="width:220px"></div>
              <div class="fijo"><select id="filtro-estado" onchange="cargarTrabajadores()">
                <option value="">Todos los estados</option><option value="activo">Activos</option>
                <option value="suspendido">Suspendidos</option><option value="archivado">Archivados</option>
              </select></div>
            </div>
          </div>
          <div class="panel-body limpio tabla-wrap">
            <table><thead><tr>
              <th>DNI</th><th>Nombre</th><th>Área</th><th>Estado</th><th>Acciones</th>
            </tr></thead><tbody id="tb-trabajadores"></tbody></table>
          </div>
        </div>
      </div>

      <!-- ===== PERMISOS ===== -->
      <div class="tab" id="t-permisos">
        <div class="panel">
          <div class="panel-head"><h2><i data-lucide="calendar-plus" class="ic"></i> Crear permiso desde el panel</h2></div>
          <div class="panel-body">
            <div class="fila">
              <div><label>Trabajador</label><select id="p-trabajador"></select></div>
              <div><label>Tipo</label><select id="p-tipo">
                <option value="salud">Salud</option><option value="personal">Personal</option>
                <option value="familiar">Familiar</option><option value="comision">Comisión</option>
                <option value="vacaciones">Vacaciones</option><option value="otros">Otros</option>
              </select></div>
              <div><label>Desde</label><input type="date" id="p-desde"></div>
              <div><label>Hasta</label><input type="date" id="p-hasta"></div>
            </div>
            <div class="fila">
              <div><label>Descripción</label><input id="p-desc"></div>
              <div><label>Motivo para auditoría</label><input id="p-motivo"></div>
              <div class="fijo"><button class="btn btn-verde" onclick="crearPermisoAdmin()"><i data-lucide="check" class="ic-sm"></i> Crear y aprobar</button></div>
            </div>
            <div class="aviso" style="margin:16px -20px -20px">
              <i data-lucide="info" class="ic-sm"></i>
              <span>Los permisos creados aquí quedan aprobados automáticamente y se marcan como EXCEPCIONAL (menos de 10 días de anticipación) o RETROACTIVO (fecha pasada) en el registro de auditoría.</span>
            </div>
          </div>
        </div>
        <div class="panel">
          <div class="panel-head">
            <h2><i data-lucide="inbox" class="ic"></i> Bandeja de permisos</h2>
            <select id="f-permisos" onchange="cargarPermisos()" style="width:auto">
              <option value="pendiente">Pendientes</option><option value="">Todos</option>
              <option value="aprobado">Aprobados</option><option value="rechazado">Rechazados</option>
            </select>
          </div>
          <div class="panel-body limpio tabla-wrap">
            <table><thead><tr>
              <th>Trabajador</th><th>Tipo</th><th>Período</th><th>Horario</th>
              <th>Descripción</th><th>Doc.</th><th>Estado</th><th>Acciones</th>
            </tr></thead><tbody id="tb-permisos"></tbody></table>
          </div>
        </div>
      </div>

      <!-- ===== URGENCIAS ===== -->
      <div class="tab" id="t-urgencias">
        <div class="cards" id="urg-cards"></div>
        <div class="panel">
          <div class="panel-head">
            <h2><i data-lucide="siren" class="ic"></i> Salidas de urgencia</h2>
            <select id="f-urgencias" onchange="cargarUrgencias()" style="width:auto">
              <option value="">Todas</option><option value="pendiente">Pendientes</option>
              <option value="justificada">Justificadas</option><option value="no_justificada">Sin justificar</option>
            </select>
          </div>
          <div class="panel-body limpio tabla-wrap">
            <table><thead><tr>
              <th>Trabajador</th><th>Motivo</th><th>Descripción</th><th>Fecha</th>
              <th>Límite</th><th>Estado</th><th>Evidencia</th>
            </tr></thead><tbody id="tb-urgencias"></tbody></table>
          </div>
        </div>
        <div class="panel">
          <div class="panel-head"><h2><i data-lucide="bar-chart-3" class="ic"></i> Conteo por trabajador — año actual</h2></div>
          <div class="panel-body limpio tabla-wrap">
            <table><thead><tr>
              <th>Trabajador</th><th>DNI</th><th class="num">Total</th>
              <th class="num">Justificadas</th><th class="num">Sin justificar</th><th class="num">Pendientes</th>
            </tr></thead><tbody id="tb-conteo-urg"></tbody></table>
          </div>
        </div>
      </div>

      <!-- ===== REPORTES ===== -->
      <div class="tab" id="t-reportes">
        <div class="panel">
          <div class="panel-head"><h2><i data-lucide="sliders-horizontal" class="ic"></i> Parámetros del reporte</h2></div>
          <div class="panel-body">
            <div class="fila">
              <div><label>Desde</label><input type="date" id="r-desde"></div>
              <div><label>Hasta</label><input type="date" id="r-hasta"></div>
              <div><label>Buscar trabajador</label><input id="r-buscar" placeholder="Nombre o DNI"></div>
              <div class="fijo"><button class="btn btn-azul" onclick="generarReporte()"><i data-lucide="play" class="ic-sm"></i> Generar</button></div>
            </div>
            <div class="fila">
              <div class="fijo"><button class="btn btn-gris btn-sm" onclick="rangoRapido('hoy')">Hoy</button></div>
              <div class="fijo"><button class="btn btn-gris btn-sm" onclick="rangoRapido('semana')">Esta semana</button></div>
              <div class="fijo"><button class="btn btn-gris btn-sm" onclick="rangoRapido('mes')">Este mes</button></div>
              <div></div>
              <div class="fijo"><button class="btn btn-verde btn-sm" onclick="exportar('excel')"><i data-lucide="sheet" class="ic-sm"></i> Excel</button></div>
              <div class="fijo"><button class="btn btn-rojo btn-sm" onclick="exportar('pdf')"><i data-lucide="file-text" class="ic-sm"></i> PDF</button></div>
            </div>
          </div>
        </div>
        <div class="panel">
          <div class="panel-head">
            <h2><i data-lucide="table" class="ic"></i> Resultado</h2>
            <span class="sub" id="rep-periodo"></span>
          </div>
          <div class="panel-body limpio tabla-wrap">
            <table><thead><tr>
              <th>DNI</th><th>Trabajador</th><th>Área</th><th class="num">Días</th>
              <th class="num">H. ordinarias</th><th class="num">H. extra</th><th class="num">H. permiso</th>
              <th class="num">Tard.</th><th class="num">Min.</th><th class="num">S. tempranas</th>
              <th class="num">Ausencias</th><th class="num">Urg. just.</th><th class="num">Urg. sin just.</th>
            </tr></thead><tbody id="tb-reporte"></tbody></table>
          </div>
          <div class="aviso">
            <i data-lucide="info" class="ic-sm"></i>
            <span>El sistema no aplica descuentos ni sanciones automáticas. Las decisiones sobre descuentos o medidas disciplinarias corresponden a RRHH.</span>
          </div>
        </div>
      </div>

      <!-- ===== MAPA ===== -->
      <div class="tab" id="t-mapa">
        <div class="panel">
          <div class="panel-head">
            <h2><i data-lucide="route" class="ic"></i> Histórico de ubicaciones</h2>
            <div class="fila" style="flex:0 0 auto">
              <div class="fijo"><input type="date" id="m-desde"></div>
              <div class="fijo"><input type="date" id="m-hasta"></div>
              <div class="fijo"><select id="m-trabajador"><option value="">Todos</option></select></div>
              <div class="fijo"><button class="btn btn-azul btn-sm" onclick="cargarMapaHistorico()"><i data-lucide="search" class="ic-sm"></i> Ver recorrido</button></div>
            </div>
          </div>
          <div class="panel-body limpio"><div id="mapa-hist"></div></div>
          <div class="aviso">
            <i data-lucide="info" class="ic-sm"></i>
            <span>Los puntos corresponden a las marcaciones registradas. La línea une los puntos en orden cronológico y no representa la ruta real recorrida, ya que la Fase 1 no incluye rastreo continuo.</span>
          </div>
        </div>
      </div>

      <!-- ===== AUDITORÍA ===== -->
      <div class="tab" id="t-auditoria">
        <div class="panel">
          <div class="panel-head">
            <h2><i data-lucide="scroll-text" class="ic"></i> Registro de auditoría</h2>
            <div class="fila" style="flex:0 0 auto">
              <div class="fijo"><input type="date" id="a-desde"></div>
              <div class="fijo"><input type="date" id="a-hasta"></div>
              <div class="fijo"><input id="a-accion" placeholder="Acción" style="width:150px"></div>
              <div class="fijo"><button class="btn btn-azul btn-sm" onclick="cargarAuditoria()"><i data-lucide="filter" class="ic-sm"></i> Filtrar</button></div>
            </div>
          </div>
          <div class="panel-body limpio tabla-wrap">
            <table><thead><tr>
              <th>Fecha</th><th>Administrador</th><th>Acción</th><th>Entidad</th><th>Motivo</th><th>IP</th>
            </tr></thead><tbody id="tb-auditoria"></tbody></table>
          </div>
          <div class="aviso">
            <i data-lucide="lock" class="ic-sm"></i>
            <span>Los registros de auditoría son inmutables: no pueden modificarse ni eliminarse desde la interfaz.</span>
          </div>
        </div>
      </div>

      <!-- ===== CONFIGURACIÓN ===== -->
      <div class="tab" id="t-config">
        <div class="panel">
          <div class="panel-head"><h2><i data-lucide="settings" class="ic"></i> Parámetros del sistema</h2></div>
          <div class="panel-body limpio tabla-wrap">
            <table><thead><tr><th>Parámetro</th><th>Valor</th><th></th></tr></thead>
            <tbody id="tb-config"></tbody></table>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<script>
const API = '/api/admin';
let token = localStorage.getItem('admin_token');
let mapa = null, mapaHist = null, capaPins = null, capaHist = null;
let listaTrabajadores = [];

function iconos() { if (window.lucide) lucide.createIcons(); }

/* ---------- Núcleo ---------- */
async function api(ruta, opciones = {}) {
  opciones.headers = Object.assign({
    'Accept': 'application/json',
    'Authorization': 'Bearer ' + token,
  }, opciones.headers || {});
  const r = await fetch(API + ruta, opciones);
  if (r.status === 401 && ruta !== '/login') { logoutAdmin(); return { ok:false, data:{} }; }
  const data = await r.json().catch(() => ({}));
  return { ok: r.ok, data };
}

function msg(texto, tipo) {
  const el = document.getElementById('msg-global');
  const ico = tipo === 'ok' ? 'circle-check' : 'circle-alert';
  el.innerHTML = '<i data-lucide="' + ico + '" class="ic"></i><span></span>';
  el.querySelector('span').textContent = texto;
  el.className = 'msg ' + tipo;
  iconos();
  window.scrollTo({ top: 0, behavior: 'smooth' });
  setTimeout(() => { el.className = 'msg'; }, 6000);
}

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c =>
    ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function vacio(cols, texto, ico) {
  return '<tr><td colspan="' + cols + '"><div class="vacio"><i data-lucide="' + (ico||'inbox') + '" class="ic-xl"></i>' + texto + '</div></td></tr>';
}

/* ---------- Login ---------- */
async function loginAdmin() {
  const r = await fetch(API + '/login', {
    method: 'POST',
    headers: { 'Content-Type':'application/json', 'Accept':'application/json' },
    body: JSON.stringify({
      email: document.getElementById('l-email').value,
      password: document.getElementById('l-pass').value,
    }),
  });
  const data = await r.json();
  if (!r.ok) {
    const el = document.getElementById('login-msg');
    el.innerHTML = '<i data-lucide="circle-alert" class="ic"></i><span></span>';
    el.querySelector('span').textContent = data.mensaje || 'Error';
    el.className = 'msg error';
    iconos();
    return;
  }
  token = data.token;
  localStorage.setItem('admin_token', token);
  localStorage.setItem('admin_nombre', data.admin.name);
  entrar();
}

function logoutAdmin() {
  if (token) api('/logout', { method:'POST' });
  token = null;
  localStorage.removeItem('admin_token');
  document.getElementById('app').classList.add('oculto');
  document.getElementById('login-wrap').classList.remove('oculto');
}

function entrar() {
  document.getElementById('login-wrap').classList.add('oculto');
  document.getElementById('app').classList.remove('oculto');
  const nom = localStorage.getItem('admin_nombre') || '';
  document.getElementById('admin-nombre').textContent = nom;
  document.getElementById('admin-av').textContent = (nom[0] || 'A').toUpperCase();
  document.getElementById('fecha-hoy').textContent =
    new Date().toLocaleDateString('es-PE', { weekday:'long', day:'numeric', month:'long', year:'numeric' });

  const hoy = new Date().toISOString().slice(0,10);
  const mes = hoy.slice(0,8) + '01';
  ['r-desde','m-desde'].forEach(id => document.getElementById(id).value = mes);
  ['r-hasta','m-hasta'].forEach(id => document.getElementById(id).value = hoy);
  document.getElementById('n-fecha').value = hoy;

  iconos();
  cargarDashboard();
  cargarTrabajadores();
}

/* ---------- Navegación ---------- */
const TITULOS = {
  dashboard:'Dashboard', trabajadores:'Trabajadores', permisos:'Permisos',
  urgencias:'Salidas de urgencia', reportes:'Reportes', mapa:'Mapa de ubicaciones',
  auditoria:'Auditoría', config:'Configuración',
};

function tab(nombre, btn) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('activo'));
  document.querySelectorAll('.menu button').forEach(b => b.classList.remove('activo'));
  document.getElementById('t-' + nombre).classList.add('activo');
  btn.classList.add('activo');
  document.getElementById('titulo-seccion').textContent = TITULOS[nombre] || nombre;

  if (nombre === 'dashboard') cargarDashboard();
  if (nombre === 'trabajadores') cargarTrabajadores();
  if (nombre === 'permisos') { cargarPermisos(); llenarSelectTrabajadores('p-trabajador'); }
  if (nombre === 'urgencias') { cargarUrgencias(); cargarConteoUrgencias(); }
  if (nombre === 'mapa') { setTimeout(initMapaHist, 100); llenarSelectTrabajadores('m-trabajador', true); }
  if (nombre === 'auditoria') cargarAuditoria();
  if (nombre === 'config') cargarConfig();
  iconos();
}

/* ---------- Dashboard ---------- */
async function cargarDashboard() {
  const r = await api('/resumen');
  if (!r.ok) return;
  const d = r.data;

  const tarjeta = (clase, ico, num, lbl) =>
    `<div class="card ${clase}"><div class="cubo"><i data-lucide="${ico}" class="ic-lg"></i></div>
     <div><div class="num">${num}</div><div class="lbl">${lbl}</div></div></div>`;

  document.getElementById('dash-cards').innerHTML =
    tarjeta('c-azul','users', d.trabajadores_activos, 'Trabajadores activos') +
    tarjeta('c-verde','user-check', d.trabajando_ahora, 'Trabajando ahora') +
    tarjeta('c-azul','log-in', d.marcaron_ingreso, 'Marcaron ingreso hoy') +
    tarjeta(d.sin_marcar>0?'c-ambar':'c-azul','user-x', d.sin_marcar, 'Sin marcar hoy') +
    tarjeta(d.tardanzas_hoy>0?'c-rojo':'c-azul','clock-alert', d.tardanzas_hoy, 'Tardanzas hoy') +
    tarjeta(d.permisos_pendientes>0?'c-ambar':'c-azul','calendar-check', d.permisos_pendientes, 'Permisos por aprobar') +
    tarjeta(d.urgencias_pendientes>0?'c-rojo':'c-azul','triangle-alert', d.urgencias_pendientes, 'Urgencias por justificar') +
    tarjeta('c-violeta','siren', d.urgencias_mes, 'Urgencias este mes');

  const bp = document.getElementById('badge-permisos');
  bp.textContent = d.permisos_pendientes;
  bp.classList.toggle('oculto', d.permisos_pendientes === 0);
  const bu = document.getElementById('badge-urgencias');
  bu.textContent = d.urgencias_pendientes;
  bu.classList.toggle('oculto', d.urgencias_pendientes === 0);

  iconos();
  cargarMapaAhora();
}

/* ---------- Mapa "ahora" ---------- */
const COLORES = { verde:'#059669', amarillo:'#D97706', rojo:'#DC2626', gris:'#6B7280' };

async function cargarMapaAhora() {
  if (!mapa) {
    mapa = L.map('mapa').setView([-12.0464, -77.0428], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap', maxZoom: 19,
    }).addTo(mapa);
    capaPins = L.layerGroup().addTo(mapa);
  }
  setTimeout(() => mapa.invalidateSize(), 200);

  const r = await api('/mapa/ahora');
  if (!r.ok) return;
  capaPins.clearLayers();

  const puntos = r.data.puntos;
  if (puntos.length === 0) return;

  puntos.forEach(p => {
    const icono = L.divIcon({
      html: `<div class="leaflet-pin" style="background:${COLORES[p.color]};width:34px;height:34px">${p.iniciales}</div>`,
      className: '', iconSize: [34,34], iconAnchor: [17,17],
    });
    L.marker([p.lat, p.lng], { icon: icono })
      .bindPopup(`<b>${esc(p.nombre)}</b><br>DNI: ${esc(p.dni)}<br>
        ${esc(p.tipo)} — ${esc(p.hora)}<br>
        Precisión: ±${p.precision} m<br>Hace ${p.hace_minutos} min
        ${p.foto ? `<br><img src="${p.foto}" style="width:150px;margin-top:6px;border-radius:6px">` : ''}`)
      .addTo(capaPins);
  });

  mapa.fitBounds(L.latLngBounds(puntos.map(p => [p.lat, p.lng])).pad(0.3));
}

/* ---------- Mapa histórico ---------- */
function initMapaHist() {
  if (!mapaHist) {
    mapaHist = L.map('mapa-hist').setView([-12.0464, -77.0428], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap', maxZoom: 19,
    }).addTo(mapaHist);
    capaHist = L.layerGroup().addTo(mapaHist);
  }
  mapaHist.invalidateSize();
}

async function cargarMapaHistorico() {
  initMapaHist();
  const q = new URLSearchParams({
    desde: document.getElementById('m-desde').value,
    hasta: document.getElementById('m-hasta').value,
  });
  const t = document.getElementById('m-trabajador').value;
  if (t) q.append('trabajador_id', t);

  const r = await api('/mapa/historico?' + q);
  if (!r.ok) { msg(r.data.mensaje || 'Error', 'error'); return; }

  capaHist.clearLayers();
  const todos = [];
  const paleta = ['#2563EB','#DC2626','#059669','#D97706','#7C3AED','#0891B2'];

  r.data.recorridos.forEach((rec, i) => {
    const color = paleta[i % paleta.length];
    const coords = rec.puntos.map(p => [p.lat, p.lng]);
    todos.push(...coords);
    if (coords.length > 1) {
      L.polyline(coords, { color, weight: 2, opacity: .55, dashArray: '5,6' }).addTo(capaHist);
    }
    rec.puntos.forEach(p => {
      L.circleMarker([p.lat, p.lng], { radius: 6, color, fillColor: color, fillOpacity: .85, weight: 2 })
        .bindPopup(`<b>${esc(rec.trabajador)}</b><br>${esc(p.tipo)}<br>${esc(p.fecha)} ${esc(p.hora)}<br>±${p.precision} m`)
        .addTo(capaHist);
    });
  });

  if (todos.length) mapaHist.fitBounds(L.latLngBounds(todos).pad(0.2));
  msg(r.data.total_puntos + ' puntos cargados en el mapa.', 'ok');
}

/* ---------- Trabajadores ---------- */
async function cargarTrabajadores() {
  const q = new URLSearchParams();
  const b = document.getElementById('buscar-trab').value;
  const e = document.getElementById('filtro-estado').value;
  if (b) q.append('buscar', b);
  if (e) q.append('estado', e);

  const r = await api('/trabajadores?' + q);
  if (!r.ok) return;
  listaTrabajadores = r.data.data;

  document.getElementById('tb-trabajadores').innerHTML = listaTrabajadores.length ? listaTrabajadores.map(t => `
    <tr>
      <td style="font-variant-numeric:tabular-nums">${esc(t.dni)}</td>
      <td><strong>${esc(t.nombres)} ${esc(t.apellidos)}</strong>${t.telefono?`<div class="sub">${esc(t.telefono)}</div>`:''}</td>
      <td>${esc(t.area || '—')}</td>
      <td><span class="tag ${t.estado}">${t.estado}</span></td>
      <td><div class="acciones">
        <button class="btn btn-gris btn-sm" onclick="resetPin(${t.id})"><i data-lucide="key-round" class="ic-sm"></i> PIN</button>
        ${t.estado==='activo'
          ? `<button class="btn btn-gris btn-sm" onclick="cambiarEstado(${t.id},'suspendido')"><i data-lucide="pause" class="ic-sm"></i> Suspender</button>
             <button class="btn btn-gris btn-sm" onclick="cambiarEstado(${t.id},'archivado')"><i data-lucide="archive" class="ic-sm"></i> Archivar</button>`
          : `<button class="btn btn-verde btn-sm" onclick="cambiarEstado(${t.id},'activo')"><i data-lucide="rotate-ccw" class="ic-sm"></i> Reactivar</button>`}
      </div></td>
    </tr>`).join('') : vacio(5, 'Sin trabajadores registrados', 'users');
  iconos();
}

function llenarSelectTrabajadores(id, conTodos = false) {
  const sel = document.getElementById(id);
  sel.innerHTML = (conTodos ? '<option value="">Todos</option>' : '') +
    listaTrabajadores.map(t => `<option value="${t.id}">${esc(t.nombres)} ${esc(t.apellidos)}</option>`).join('');
}

async function crearTrabajador() {
  const r = await api('/trabajadores', {
    method: 'POST',
    headers: { 'Content-Type':'application/json' },
    body: JSON.stringify({
      dni: document.getElementById('n-dni').value,
      nombres: document.getElementById('n-nombres').value,
      apellidos: document.getElementById('n-apellidos').value,
      telefono: document.getElementById('n-telefono').value,
      area: document.getElementById('n-area').value,
      fecha_ingreso: document.getElementById('n-fecha').value,
    }),
  });
  if (!r.ok) { msg(r.data.message || 'Error al crear el trabajador', 'error'); return; }
  mostrarPin(r.data.pin_temporal, r.data.mensaje);
  ['n-dni','n-nombres','n-apellidos','n-telefono','n-area'].forEach(id => document.getElementById(id).value = '');
  cargarTrabajadores();
}

async function resetPin(id) {
  if (!confirm('¿Resetear el PIN de este trabajador? Se cerrará su sesión activa.')) return;
  const r = await api(`/trabajadores/${id}/resetear-pin`, { method:'POST' });
  if (!r.ok) { msg('Error al resetear el PIN', 'error'); return; }
  mostrarPin(r.data.pin_temporal, r.data.mensaje);
}

function mostrarPin(pin, mensaje) {
  const div = document.createElement('div');
  div.className = 'modal';
  div.innerHTML = `<div class="modal-box">
    <div class="cubo-top"><i data-lucide="key-round" class="ic-lg"></i></div>
    <h3>PIN temporal generado</h3>
    <p>${esc(mensaje)}</p>
    <div class="pin-grande">${esc(pin)}</div>
    <div class="acciones">
      <button class="btn btn-azul" onclick="navigator.clipboard.writeText('${esc(pin)}');this.innerHTML='Copiado';">
        <i data-lucide="copy" class="ic-sm"></i> Copiar PIN</button>
      <button class="btn btn-gris" onclick="this.closest('.modal').remove()">Cerrar</button>
    </div>
  </div>`;
  document.body.appendChild(div);
  iconos();
}

async function cambiarEstado(id, estado) {
  const motivo = prompt(`Motivo del cambio a "${estado}" (obligatorio):`);
  if (!motivo) return;
  const r = await api(`/trabajadores/${id}/estado`, {
    method: 'POST',
    headers: { 'Content-Type':'application/json' },
    body: JSON.stringify({ estado, motivo }),
  });
  msg(r.data.mensaje || 'Error', r.ok ? 'ok' : 'error');
  cargarTrabajadores();
}

/* ---------- Permisos ---------- */
async function cargarPermisos() {
  const estado = document.getElementById('f-permisos').value;
  const r = await api('/permisos' + (estado ? '?estado=' + estado : ''));
  if (!r.ok) return;

  const lista = r.data.permisos.data;
  document.getElementById('tb-permisos').innerHTML = lista.length ? lista.map(p => `
    <tr>
      <td><strong>${esc(p.trabajador)}</strong><div class="sub">${esc(p.dni)}</div></td>
      <td>${esc(p.tipo)}
        ${p.excepcional?'<span class="mini excep">EXCEPCIONAL</span>':''}
        ${p.retroactivo?'<span class="mini retro">RETROACTIVO</span>':''}</td>
      <td style="font-variant-numeric:tabular-nums">${esc(p.desde)}<div class="sub">${esc(p.hasta)}</div></td>
      <td>${esc(p.horario)}</td>
      <td>${esc(p.descripcion)}</td>
      <td>${p.documento?`<a href="${p.documento}" target="_blank" class="btn btn-gris btn-sm"><i data-lucide="paperclip" class="ic-sm"></i> Ver</a>`:'—'}</td>
      <td><span class="tag ${p.estado}">${p.estado}</span></td>
      <td>${p.estado==='pendiente'?`<div class="acciones">
        <button class="btn btn-verde btn-sm" onclick="resolverPermiso(${p.id},'aprobar')"><i data-lucide="check" class="ic-sm"></i> Aprobar</button>
        <button class="btn btn-rojo btn-sm" onclick="resolverPermiso(${p.id},'rechazar')"><i data-lucide="x" class="ic-sm"></i> Rechazar</button>
      </div>`:'—'}</td>
    </tr>`).join('') : vacio(8, 'No hay permisos en esta bandeja', 'calendar-check');
  iconos();
}

async function resolverPermiso(id, accion) {
  let body = {};
  if (accion === 'rechazar') {
    const motivo = prompt('Motivo del rechazo (obligatorio):');
    if (!motivo) return;
    body = { motivo };
  } else {
    body = { comentario: prompt('Comentario (opcional):') || null };
  }
  const r = await api(`/permisos/${id}/${accion}`, {
    method: 'POST',
    headers: { 'Content-Type':'application/json' },
    body: JSON.stringify(body),
  });
  msg(r.data.mensaje || 'Error', r.ok ? 'ok' : 'error');
  cargarPermisos();
  cargarDashboard();
}

async function crearPermisoAdmin() {
  const r = await api('/permisos', {
    method: 'POST',
    headers: { 'Content-Type':'application/json' },
    body: JSON.stringify({
      trabajador_id: document.getElementById('p-trabajador').value,
      tipo: document.getElementById('p-tipo').value,
      fecha_inicio: document.getElementById('p-desde').value,
      fecha_fin: document.getElementById('p-hasta').value,
      dia_completo: true,
      descripcion: document.getElementById('p-desc').value,
      motivo: document.getElementById('p-motivo').value,
    }),
  });
  msg(r.data.mensaje || r.data.message || 'Error', r.ok ? 'ok' : 'error');
  cargarPermisos();
}

/* ---------- Urgencias ---------- */
async function cargarUrgencias() {
  const estado = document.getElementById('f-urgencias').value;
  const r = await api('/urgencias' + (estado ? '?estado=' + estado : ''));
  if (!r.ok) return;

  const s = r.data.resumen;
  const tarjeta = (clase, ico, num, lbl) =>
    `<div class="card ${clase}"><div class="cubo"><i data-lucide="${ico}" class="ic-lg"></i></div>
     <div><div class="num">${num}</div><div class="lbl">${lbl}</div></div></div>`;

  document.getElementById('urg-cards').innerHTML =
    tarjeta(s.pendientes>0?'c-ambar':'c-azul','clock', s.pendientes, 'Pendientes de justificar') +
    tarjeta(s.no_justificadas>0?'c-rojo':'c-azul','file-x', s.no_justificadas, 'No justificadas') +
    tarjeta('c-violeta','calendar-days', s.mes_actual, 'Total este mes');

  const lista = r.data.urgencias.data;
  document.getElementById('tb-urgencias').innerHTML = lista.length ? lista.map(u => `
    <tr>
      <td><strong>${esc(u.trabajador)}</strong><div class="sub">${esc(u.dni)}</div></td>
      <td>${esc(u.motivo)}</td>
      <td>${esc(u.descripcion)}</td>
      <td style="font-variant-numeric:tabular-nums">${esc(u.fecha)}</td>
      <td style="font-variant-numeric:tabular-nums">${esc(u.fecha_limite)}</td>
      <td><span class="tag ${u.estado}">${u.estado.replace('_',' ')}</span></td>
      <td><div class="acciones">
        ${u.documento?`<a href="${u.documento}" target="_blank" class="btn btn-gris btn-sm"><i data-lucide="file-text" class="ic-sm"></i> Doc.</a>`:''}
        ${u.foto?`<a href="${u.foto}" target="_blank" class="btn btn-gris btn-sm"><i data-lucide="image" class="ic-sm"></i> Foto</a>`:''}
        ${!u.documento && !u.foto ? '—' : ''}
      </div></td>
    </tr>`).join('') : vacio(7, 'No hay urgencias registradas', 'siren');
  iconos();
}

async function cargarConteoUrgencias() {
  const r = await api('/urgencias/conteo');
  if (!r.ok) return;
  const c = r.data.conteo;
  document.getElementById('tb-conteo-urg').innerHTML = c.length ? c.map(x => `
    <tr><td><strong>${esc(x.trabajador)}</strong></td><td>${esc(x.dni)}</td>
    <td class="num"><strong>${x.total}</strong></td><td class="num">${x.justificadas}</td>
    <td class="num">${x.no_justificadas}</td><td class="num">${x.pendientes}</td></tr>`
  ).join('') : vacio(6, 'Sin datos en el período', 'bar-chart-3');
  iconos();
}

/* ---------- Reportes ---------- */
function rangoRapido(tipo) {
  const hoy = new Date();
  const f = d => d.toISOString().slice(0,10);
  let desde, hasta = f(hoy);
  if (tipo === 'hoy') desde = f(hoy);
  if (tipo === 'semana') { const d = new Date(hoy); d.setDate(d.getDate() - d.getDay() + 1); desde = f(d); }
  if (tipo === 'mes') desde = f(hoy).slice(0,8) + '01';
  document.getElementById('r-desde').value = desde;
  document.getElementById('r-hasta').value = hasta;
  generarReporte();
}

async function generarReporte() {
  const q = new URLSearchParams({
    desde: document.getElementById('r-desde').value,
    hasta: document.getElementById('r-hasta').value,
  });
  const b = document.getElementById('r-buscar').value;
  if (b) q.append('buscar', b);

  const r = await api('/reportes?' + q);
  if (!r.ok) { msg(r.data.mensaje || r.data.message || 'Error al generar el reporte', 'error'); return; }

  const d = r.data;
  document.getElementById('rep-periodo').textContent =
    `${d.periodo.desde} — ${d.periodo.hasta} · ${d.periodo.dias_laborables} días laborables · generado por ${d.generado_por}`;

  const filas = d.filas.map(f => `
    <tr>
      <td style="font-variant-numeric:tabular-nums">${esc(f.dni)}</td>
      <td><strong>${esc(f.trabajador)}</strong></td>
      <td>${esc(f.area||'—')}</td>
      <td class="num">${f.dias_laborados}</td>
      <td class="num">${esc(f.horas_ordinarias)}</td>
      <td class="num">${esc(f.horas_sobretiempo)}</td>
      <td class="num">${esc(f.horas_permiso)}</td>
      <td class="num">${f.tardanzas}</td>
      <td class="num">${f.minutos_tardanza}</td>
      <td class="num">${f.salidas_tempranas}</td>
      <td class="num">${f.ausencias}</td>
      <td class="num">${f.urgencias.justificadas}</td>
      <td class="num">${f.urgencias.no_justificadas}</td>
    </tr>`).join('');

  const t = d.totales;
  const total = `<tr class="fila-total">
    <td colspan="3">TOTALES · ${t.trabajadores} trabajadores</td>
    <td class="num">${t.dias_laborados}</td><td class="num">${t.horas_ordinarias} h</td>
    <td class="num">${t.horas_sobretiempo} h</td><td class="num">${t.horas_permiso} h</td>
    <td class="num">${t.tardanzas}</td><td class="num">${t.minutos_tardanza}</td>
    <td class="num">${t.salidas_tempranas}</td><td class="num">${t.ausencias}</td>
    <td colspan="2"></td></tr>`;

  document.getElementById('tb-reporte').innerHTML =
    d.filas.length ? filas + total : vacio(13, 'Sin datos en el período seleccionado', 'file-bar-chart');
  iconos();
}

async function exportar(formato) {
  const q = new URLSearchParams({
    desde: document.getElementById('r-desde').value,
    hasta: document.getElementById('r-hasta').value,
  });
  const b = document.getElementById('r-buscar').value;
  if (b) q.append('buscar', b);

  const r = await fetch(`${API}/reportes/exportar/${formato}?${q}`, {
    headers: { 'Authorization': 'Bearer ' + token },
  });
  if (!r.ok) { msg('Error al exportar el reporte', 'error'); return; }

  const blob = await r.blob();
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `reporte_asistencia.${formato === 'excel' ? 'xlsx' : 'pdf'}`;
  a.click();
  URL.revokeObjectURL(url);
  msg('Descarga iniciada.', 'ok');
}

/* ---------- Auditoría ---------- */
async function cargarAuditoria() {
  const q = new URLSearchParams();
  ['desde','hasta'].forEach(k => {
    const v = document.getElementById('a-' + k).value;
    if (v) q.append(k, v);
  });
  const ac = document.getElementById('a-accion').value;
  if (ac) q.append('accion', ac);

  const r = await api('/auditoria?' + q);
  if (!r.ok) return;

  const lista = r.data.data;
  document.getElementById('tb-auditoria').innerHTML = lista.length ? lista.map(l => `
    <tr><td style="font-variant-numeric:tabular-nums">${esc(l.fecha)}</td>
    <td><strong>${esc(l.admin)}</strong></td><td>${esc(l.accion)}</td>
    <td>${esc(l.entidad)} ${l.entidad_id ? '#'+l.entidad_id : ''}</td>
    <td>${esc(l.motivo || '—')}</td><td class="sub">${esc(l.ip)}</td></tr>`
  ).join('') : vacio(6, 'Sin registros para los filtros aplicados', 'scroll-text');
  iconos();
}

/* ---------- Configuración ---------- */
async function cargarConfig() {
  const r = await api('/configuracion');
  if (!r.ok) return;
  document.getElementById('tb-config').innerHTML = r.data.configuraciones.map(c => `
    <tr>
      <td><strong>${esc(c.descripcion || c.clave)}</strong><div class="sub">${esc(c.clave)}</div></td>
      <td><input id="cfg-${esc(c.clave)}" value="${esc(c.valor)}" style="max-width:150px"></td>
      <td><button class="btn btn-azul btn-sm" onclick="guardarConfig('${esc(c.clave)}')"><i data-lucide="save" class="ic-sm"></i> Guardar</button></td>
    </tr>`).join('');
  iconos();
}

async function guardarConfig(clave) {
  const valor = document.getElementById('cfg-' + clave).value;
  const r = await api('/configuracion', {
    method: 'POST',
    headers: { 'Content-Type':'application/json' },
    body: JSON.stringify({ clave, valor }),
  });
  msg(r.data.mensaje || 'Error', r.ok ? 'ok' : 'error');
}

/* ---------- Arranque ---------- */
iconos();
if (token) entrar();
</script>
</body>
</html>
