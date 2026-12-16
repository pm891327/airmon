<?php
// ============================================================
// Airmon - Visor de base de datos SQLite (tipo phpMyAdmin)
// Se conecta DIRECTAMENTE al archivo real de la base de datos.
// URL local: http://localhost:8080/sqlite.php
// ============================================================
session_start();

$DB_PATH   = getenv('DB_PATH') ?: (dirname(__DIR__) . '/data/airmon.db');
$ADMIN     = getenv('ADMIN_TOKEN') ?: 'cambia-esto';
$LIMIT     = 100;

// --- Login / logout -------------------------------------------------------
if (isset($_GET['logout'])) {
    unset($_SESSION['airmon_auth']);
    header('Location: sqlite.php');
    exit;
}
if (isset($_POST['token'])) {
    if (hash_equals($ADMIN, (string)$_POST['token'])) {
        $_SESSION['airmon_auth'] = true;
        header('Location: sqlite.php');
        exit;
    }
    $loginError = 'Token incorrecto.';
}
$authed = !empty($_SESSION['airmon_auth']);

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// --- Cabecera HTML --------------------------------------------------------
function head($title) {
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($title) ?> | Airmon SQLite</title>
<style>
  :root{--bg:#0b0f19;--panel:#121826;--line:#243049;--txt:#e5e7eb;--muted:#93a4bf;--blue:#3b82f6;--green:#6ee7a8;--red:#f87171;}
  *{box-sizing:border-box}
  body{margin:0;background:var(--bg);color:var(--txt);font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
  a{color:var(--blue);text-decoration:none} a:hover{text-decoration:underline}
  .top{background:var(--panel);border-bottom:1px solid var(--line);padding:14px 22px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
  .brand{font-weight:800;letter-spacing:.04em} .brand span{color:var(--blue)}
  .top small{color:var(--muted)}
  .layout{display:flex;min-height:calc(100vh - 60px)}
  .side{width:250px;flex:0 0 250px;background:var(--panel);border-right:1px solid var(--line);padding:18px 14px}
  .side h3{margin:0 0 10px;font-size:.75rem;text-transform:uppercase;letter-spacing:.1em;color:var(--muted)}
  .side ul{list-style:none;margin:0;padding:0}
  .side li{margin-bottom:4px}
  .side a{display:flex;justify-content:space-between;padding:8px 10px;border-radius:7px;color:var(--txt)}
  .side a:hover,.side a.active{background:rgba(59,130,246,.18);text-decoration:none}
  .side a small{color:var(--muted)}
  .main{flex:1;padding:24px;min-width:0;overflow:auto}
  h1{font-size:1.5rem;margin:0 0 6px} h2{font-size:1.1rem;margin:26px 0 10px}
  .crumb{color:var(--muted);margin-bottom:20px}
  .box{background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:16px;margin-bottom:18px}
  .row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
  input,button,select,textarea{font:inherit;background:#0a0e17;color:var(--txt);border:1px solid var(--line);border-radius:7px;padding:9px 11px}
  button,.btn{cursor:pointer;background:var(--blue);border:0;color:#fff;padding:9px 14px;border-radius:7px;font-weight:600}
  button.ghost{background:transparent;border:1px solid var(--line);color:var(--txt)}
  textarea{width:100%;min-height:80px;font-family:ui-monospace,monospace;resize:vertical}
  table{border-collapse:collapse;width:100%;font-size:.86rem;background:var(--panel)}
  th,td{border:1px solid var(--line);padding:7px 9px;text-align:left;vertical-align:top;max-width:420px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  th{background:#182135;color:#bfdbfe;position:sticky;top:0}
  td.null{color:var(--muted);font-style:italic}
  .scroll{overflow:auto;max-height:65vh;border:1px solid var(--line);border-radius:10px}
  .ok{color:var(--green)} .err{color:var(--red)}
  .pill{display:inline-block;padding:2px 8px;border-radius:20px;background:rgba(59,130,246,.15);color:#bfdbfe;font-size:.75rem}
  code{background:#0a0e17;padding:2px 6px;border-radius:5px;color:#a5d6ff}
  .login{max-width:420px;margin:80px auto}
  @media(max-width:760px){.side{display:none}.main{padding:16px}}
</style>
</head>
<body>
<div class="top">
  <div class="brand">AIRMON <span>SQLITE</span> <small>· base de datos real</small></div>
  <div class="row">
    <small>Archivo: <code><?= h($DB_PATH) ?></code></small>
    <?php if ($authed): ?><a href="?logout=1">Salir</a><?php endif; ?>
  </div>
</div>
<?php
}

// --- Login ----------------------------------------------------------------
if (!$authed) {
    head('Acceso');
    echo '<div class="main"><div class="box login"><h1>Acceso al visor</h1>
    <p class="crumb">Introduce el <code>ADMIN_TOKEN</code> de <code>api/.env</code> (por defecto <code>cambia-esto</code>).</p>';
    if (!empty($loginError)) echo '<p class="err">' . h($loginError) . '</p>';
    echo '<form method="post"><div class="row"><input type="password" name="token" placeholder="ADMIN_TOKEN" autofocus style="flex:1">
    <button type="submit">Entrar</button></div></form></div></div></body></html>';
    exit;
}

// --- Conexión PDO ---------------------------------------------------------
try {
    $pdo = new PDO('sqlite:' . $DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');
} catch (Throwable $e) {
    head('Error');
    echo '<div class="main"><div class="box err"><h1>No se pudo abrir la base de datos</h1><p>' . h($e->getMessage()) . '</p></div></div></body></html>';
    exit;
}

$tables = [];
foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name") as $r) {
    $tables[] = $r['name'];
}
$counts = [];
foreach ($tables as $t) {
    $counts[$t] = $pdo->query('SELECT COUNT(*) FROM "' . str_replace('"', '""', $t) . '"')->fetchColumn();
}

$table = isset($_GET['table']) && in_array($_GET['table'], $tables, true) ? $_GET['table'] : ($tables[0] ?? '');
$view  = isset($_GET['view']) && in_array($_GET['view'], ['browse', 'structure'], true) ? $_GET['view'] : 'browse';
$offset = max(0, (int)($_GET['offset'] ?? 0));

// --- Ejecutar SQL de solo lectura -----------------------------------------
$sqlError = null; $sqlRows = []; $sqlCols = [];
if (isset($_POST['sql']) && trim($_POST['sql']) !== '') {
    $sql = trim($_POST['sql']);
    $first = strtoupper((string)preg_match('/^\s*([A-Z]+)/', $sql, $m) ? $m[1] : '');
    if (!in_array($first, ['SELECT', 'PRAGMA', 'EXPLAIN'], true)) {
        $sqlError = 'Solo se permiten consultas SELECT / PRAGMA / EXPLAIN (modo solo lectura).';
    } else {
        try {
            $stmt = $pdo->query($sql);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!$sqlCols) $sqlCols = array_keys($row);
                $sqlRows[] = $row;
                if (count($sqlRows) >= 500) break;
            }
        } catch (Throwable $e) { $sqlError = $e->getMessage(); }
    }
}

function renderTable($cols, $rows) {
    if (!$cols) { echo '<p class="crumb">Sin filas.</p>'; return; }
    echo '<div class="scroll"><table><thead><tr>';
    foreach ($cols as $c) echo '<th>' . h($c) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($cols as $c) {
            $v = $row[$c] ?? null;
            if ($v === null) echo '<td class="null">NULL</td>';
            else echo '<td title="' . h($v) . '">' . h($v) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

// --- Página ---------------------------------------------------------------
head('Base de datos');
echo '<div class="layout">';
echo '<aside class="side"><h3>Tablas (' . count($tables) . ')</h3><ul>';
foreach ($tables as $t) {
    $act = ($t === $table && !isset($_POST['sql'])) ? ' class="active"' : '';
    echo '<li><a ' . $act . ' href="?table=' . urlencode($t) . '">' . h($t) . ' <small>' . $counts[$t] . '</small></a></li>';
}
echo '</ul><h3 style="margin-top:24px;">Herramientas</h3><ul>
<li><a href="?table=' . urlencode($table) . '&view=browse">Ver filas</a></li>
<li><a href="?table=' . urlencode($table) . '&view=structure">Estructura</a></li>
<li><a href="sqlite.php">Consultas SQL</a></li>
</ul></aside>';

echo '<main class="main">';
echo '<h1>Base de datos de Airmon</h1>';
echo '<div class="crumb">SQLite · ' . count($tables) . ' tablas · archivo real: <code>' . h($DB_PATH) . '</code></div>';

// Caja de consultas
echo '<section class="box"><h2>Consulta SQL (solo lectura)</h2>
<form method="post"><textarea name="sql" placeholder="SELECT id, username, email, saldo_cents FROM users LIMIT 10;">' . h($_POST['sql'] ?? '') . '</textarea>
<div class="row" style="margin-top:10px;"><button type="submit">Ejecutar</button>
<button type="button" class="ghost" onclick="this.form.sql.value=\'SELECT * FROM &quot;' . h($table) . '&quot; LIMIT 100;\'">Ver ' . h($table) . '</button></div></form>';
if (isset($_POST['sql'])) {
    if ($sqlError) echo '<p class="err">' . h($sqlError) . '</p>';
    else {
        echo '<p class="ok">' . count($sqlRows) . ' fila(s) · columnas: ' . h(implode(', ', $sqlCols)) . '</p>';
        renderTable($sqlCols, $sqlRows);
    }
}
echo '</section>';

if (!isset($_POST['sql']) && $table !== '') {
    $q = '"' . str_replace('"', '""', $table) . '"';
    if ($view === 'structure') {
        $colsInfo = $pdo->query('PRAGMA table_info(' . $q . ')')->fetchAll(PDO::FETCH_ASSOC);
        $indexes  = $pdo->query('PRAGMA index_list(' . $q . ')')->fetchAll(PDO::FETCH_ASSOC);
        echo '<section class="box"><h2>Estructura de <code>' . h($table) . '</code> <span class="pill">' . $counts[$table] . ' filas</span></h2>';
        $ic = $colsInfo ? array_keys($colsInfo[0]) : [];
        renderTable($ic, $colsInfo);
        echo '<h2>Índices</h2>';
        $ix = $indexes ? array_keys($indexes[0]) : [];
        renderTable($ix, $indexes);
        echo '</section>';
    } else {
        $rows = $pdo->query('SELECT * FROM ' . $q . ' ORDER BY rowid DESC LIMIT ' . $LIMIT . ' OFFSET ' . $offset)->fetchAll(PDO::FETCH_ASSOC);
        $cols = $rows ? array_keys($rows[0]) : array_map(fn($r) => $r['name'], $pdo->query('PRAGMA table_info(' . $q . ')')->fetchAll(PDO::FETCH_ASSOC));
        echo '<section class="box"><h2>Filas de <code>' . h($table) . '</code> <span class="pill">' . $counts[$table] . ' total</span></h2>';
        renderTable($cols, $rows);
        echo '<div class="row" style="margin-top:12px;">';
        if ($offset > 0) echo '<a class="btn ghost" href="?table=' . urlencode($table) . '&offset=' . max(0, $offset - $LIMIT) . '">← Anterior</a>';
        if ($offset + $LIMIT < $counts[$table]) echo '<a class="btn ghost" href="?table=' . urlencode($table) . '&offset=' . ($offset + $LIMIT) . '">Siguiente →</a>';
        echo '</div></section>';
    }
}
echo '</main></div></body></html>';
