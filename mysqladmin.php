<?php
// ============================================================
// Airmon - Admin de base de datos SQLite (estilo phpMyAdmin)
// Conecta DIRECTAMENTE al archivo real: airmon.db
// URL local: http://localhost:8080/mysqladmin.php
// ============================================================
session_start();

$DB_PATH = getenv('DB_PATH') ?: (dirname(__DIR__) . '/data/airmon.db');
$ADMIN   = getenv('ADMIN_TOKEN') ?: 'cambia-esto';
$LIMIT   = 100;

if (isset($_GET['logout'])) { unset($_SESSION['airmon_auth']); header('Location: mysqladmin.php'); exit; }
if (isset($_POST['token'])) {
    if (hash_equals($ADMIN, (string)$_POST['token'])) { $_SESSION['airmon_auth'] = true; header('Location: mysqladmin.php'); exit; }
    $loginError = 'Token incorrecto.';
}
$authed = !empty($_SESSION['airmon_auth']);

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function qi($name) { return '"' . str_replace('"', '""', $name) . '"'; }

function headHtml($title, $dbPath, $authed) { ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?=h($title)?> | Airmon DB Admin</title>
<style>
:root{--bg:#0b0f19;--panel:#121826;--panel2:#182135;--line:#243049;--txt:#e5e7eb;--muted:#93a4bf;--blue:#3b82f6;--green:#6ee7a8;--red:#f87171;--yellow:#fbbf24}
*{box-sizing:border-box} body{margin:0;background:var(--bg);color:var(--txt);font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
a{color:var(--blue);text-decoration:none} a:hover{text-decoration:underline}
.top{background:var(--panel);border-bottom:1px solid var(--line);padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;position:sticky;top:0;z-index:5}
.brand{font-weight:800;letter-spacing:.04em;font-size:1rem}.brand span{color:var(--blue)}
.top small{color:var(--muted)}
.layout{display:flex;min-height:calc(100vh - 56px)}
.side{width:260px;flex:0 0 260px;background:var(--panel);border-right:1px solid var(--line);padding:16px 12px;overflow:auto}
.side h3{margin:0 0 8px;font-size:.72rem;text-transform:uppercase;letter-spacing:.1em;color:var(--muted)}
.side ul{list-style:none;margin:0 0 18px;padding:0}
.side a{display:flex;justify-content:space-between;gap:8px;padding:7px 10px;border-radius:7px;color:var(--txt);font-size:.9rem}
.side a:hover,.side a.active{background:rgba(59,130,246,.18);text-decoration:none}
.side a small{color:var(--muted)}
.main{flex:1;padding:22px;min-width:0;overflow:auto}
h1{font-size:1.45rem;margin:0 0 4px} h2{font-size:1.05rem;margin:0 0 10px}
.crumb{color:var(--muted);margin-bottom:18px;font-size:.9rem}
.box{background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:16px;margin-bottom:18px}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
input,button,select,textarea{font:inherit;background:#0a0e17;color:var(--txt);border:1px solid var(--line);border-radius:7px;padding:9px 11px}
button,.btn{cursor:pointer;background:var(--blue);border:0;color:#fff;padding:9px 14px;border-radius:7px;font-weight:600;display:inline-block}
button.ghost,.btn.ghost{background:transparent;border:1px solid var(--line);color:var(--txt)}
button.danger,.btn.danger{background:#b91c1c}
button.warn{background:#92400e}
textarea{width:100%;min-height:90px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;resize:vertical}
table{border-collapse:collapse;width:100%;font-size:.84rem;background:var(--panel);min-width:500px}
th,td{border:1px solid var(--line);padding:7px 9px;text-align:left;vertical-align:top;max-width:380px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
th{background:var(--panel2);color:#bfdbfe;position:sticky;top:0}
td.null{color:var(--muted);font-style:italic}
.scroll{overflow:auto;max-height:62vh;border:1px solid var(--line);border-radius:10px}
.ok{color:var(--green)} .err{color:var(--red)} .warnc{color:var(--yellow)}
.pill{display:inline-block;padding:2px 8px;border-radius:20px;background:rgba(59,130,246,.15);color:#bfdbfe;font-size:.75rem;margin-left:6px}
code{background:#0a0e17;padding:2px 6px;border-radius:5px;color:#a5d6ff}
.login{max-width:420px;margin:80px auto}
.tabs{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap}
.tabs a{padding:8px 12px;border-radius:7px;border:1px solid var(--line);color:var(--txt);background:transparent}
.tabs a.active{background:rgba(59,130,246,.2);border-color:#35507a;color:#bfdbfe}
.meta{font-size:.85rem;color:var(--muted);margin:8px 0}
.actions a{margin-right:8px;font-size:.8rem}
@media(max-width:800px){.layout{flex-direction:column}.side{width:auto;flex:none;border-right:0;border-bottom:1px solid var(--line)}.main{padding:14px}}
</style>
</head>
<body>
<div class="top">
  <div class="brand">AIRMON <span>DB ADMIN</span> <small>· SQLite (base de datos real)</small></div>
  <div class="row">
    <small>DB: <code><?=h($dbPath)?></code></small>
    <?php if ($authed): ?><a href="?logout=1">Salir</a><?php endif; ?>
  </div>
</div>
<?php }

if (!$authed) {
    headHtml('Acceso', $DB_PATH, false);
    echo '<div class="main"><div class="box login"><h1>Acceso</h1><p class="crumb">Introduce el <code>ADMIN_TOKEN</code> de <code>api/.env</code> (por defecto <code>cambia-esto</code>).</p>';
    if (!empty($loginError)) echo '<p class="err">'.h($loginError).'</p>';
    echo '<form method="post" class="row"><input type="password" name="token" placeholder="ADMIN_TOKEN" autofocus style="flex:1"><button type="submit">Entrar</button></form></div></div></body></html>';
    exit;
}

try {
    $pdo = new PDO('sqlite:' . $DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');
} catch (Throwable $e) {
    headHtml('Error', $DB_PATH, true);
    echo '<div class="main"><div class="box"><h1 class="err">No se pudo abrir la base de datos</h1><p>'.h($e->getMessage()).'</p><p class="crumb">Ruta: <code>'.h($DB_PATH).'</code></p></div></div></body></html>';
    exit;
}

$tables = [];
foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name") as $r) $tables[] = $r['name'];
$counts = [];
foreach ($tables as $t) $counts[$t] = (int)$pdo->query('SELECT COUNT(*) FROM '.qi($t))->fetchColumn();

$table  = (isset($_GET['table']) && in_array($_GET['table'], $tables, true)) ? $_GET['table'] : ($tables[0] ?? '');
$view   = (isset($_GET['view']) && in_array($_GET['view'], ['browse','structure','sql','insert','edit'], true)) ? $_GET['view'] : 'browse';
$editRowid = isset($_GET['rowid']) ? (string)$_GET['rowid'] : '';
$offset = max(0, (int)($_GET['offset'] ?? 0));
$msg = null; $msgOk = false;

// --- Acciones (borrar / editar / insertar) --------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_row') {
    $t = (string)($_POST['table'] ?? '');
    $rid = (string)($_POST['rowid'] ?? '');
    if (!in_array($t, $tables, true)) { $msg = 'Tabla no válida.'; }
    elseif ($rid === '' || !ctype_digit($rid)) { $msg = 'rowid no válido.'; }
    else {
        try {
            $stmt = $pdo->prepare('DELETE FROM '.qi($t).' WHERE rowid = ?');
            $stmt->execute([(int)$rid]);
            $msg = 'Fila eliminada (rowid '.$rid.') de '.$t.'.';
            $msgOk = true;
            $counts[$t] = (int)$pdo->query('SELECT COUNT(*) FROM '.qi($t))->fetchColumn();
        } catch (Throwable $e) { $msg = 'Error al borrar: '.$e->getMessage(); }
    }
    $table = $t ?: $table; $view = 'browse';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_row') {
    $t = (string)($_POST['table'] ?? '');
    $rid = (string)($_POST['rowid'] ?? '');
    if (!in_array($t, $tables, true)) { $msg = 'Tabla no válida.'; }
    elseif ($rid === '' || !ctype_digit($rid)) { $msg = 'rowid no válido.'; }
    else {
        try {
            $colsInfo = $pdo->query('PRAGMA table_info('.qi($t).')')->fetchAll(PDO::FETCH_ASSOC);
            $sets = []; $vals = [];
            foreach ($colsInfo as $c) {
                $name = $c['name'];
                $isNull = isset($_POST['null__'.$name]);
                if ($isNull) { $sets[] = qi($name).' = ?'; $vals[] = null; }
                else if (array_key_exists('col__'.$name, $_POST)) {
                    $sets[] = qi($name).' = ?';
                    $vals[] = (string)$_POST['col__'.$name];
                }
            }
            if (!$sets) { $msg = 'No hay columnas para actualizar.'; }
            else {
                $vals[] = (int)$rid;
                $sqlU = 'UPDATE '.qi($t).' SET '.implode(', ', $sets).' WHERE rowid = ?';
                $stmt = $pdo->prepare($sqlU);
                $stmt->execute($vals);
                $msg = 'Fila actualizada (rowid '.$rid.') en '.$t.'.';
                $msgOk = true;
            }
        } catch (Throwable $e) { $msg = 'Error al guardar: '.$e->getMessage(); }
    }
    $table = $t ?: $table; $view = 'browse';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'insert_row') {
    $t = (string)($_POST['table'] ?? '');
    if (!in_array($t, $tables, true)) { $msg = 'Tabla no válida.'; }
    else {
        try {
            $colsInfo = $pdo->query('PRAGMA table_info('.qi($t).')')->fetchAll(PDO::FETCH_ASSOC);
            $names = []; $place = []; $vals = [];
            foreach ($colsInfo as $c) {
                $name = $c['name'];
                $isNull = isset($_POST['null__'.$name]);
                $has = array_key_exists('col__'.$name, $_POST);
                if ($isNull) { $names[] = qi($name); $place[] = '?'; $vals[] = null; }
                else if ($has) {
                    $val = (string)$_POST['col__'.$name];
                    // si está vacío y tiene default o es pk autoincremental, lo omitimos
                    if ($val === '' && ($c['dflt_value'] !== null || ($c['pk'] == 1))) {
                        continue;
                    }
                    $names[] = qi($name); $place[] = '?'; $vals[] = $val;
                }
            }
            if (!$names) { $msg = 'No se indicó ningún valor para insertar.'; }
            else {
                $sqlI = 'INSERT INTO '.qi($t).' ('.implode(', ',$names).') VALUES ('.implode(', ',$place).')';
                $stmt = $pdo->prepare($sqlI);
                $stmt->execute($vals);
                $msg = 'Fila insertada en '.$t.' (rowid '.$pdo->lastInsertId().').';
                $msgOk = true;
                $counts[$t] = (int)$pdo->query('SELECT COUNT(*) FROM '.qi($t))->fetchColumn();
            }
        } catch (Throwable $e) { $msg = 'Error al insertar: '.$e->getMessage(); }
    }
    $table = $t ?: $table; $view = 'browse';
}

// --- Ejecutar SQL ---------------------------------------------------------
$sqlResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'sql') {
    $sql = trim((string)($_POST['sql'] ?? ''));
    $view = 'sql';
    if ($sql === '') { $sqlResult = ['error' => 'Escribe una consulta SQL.']; }
    else {
        try {
            // Permitir múltiples sentencias simples separadas por ; (ejecutar una a una)
            $stmts = array_values(array_filter(array_map('trim', preg_split('/;\s*(\n|$)/', $sql)), fn($s) => $s !== ''));
            if (count($stmts) === 0) $stmts = [$sql];
            $lastRows = []; $lastCols = []; $affected = 0; $ran = 0;
            foreach ($stmts as $one) {
                $first = strtoupper((string)(preg_match('/^\s*([A-Z]+)/i', $one, $m) ? $m[1] : ''));
                $ran++;
                if (in_array($first, ['SELECT','PRAGMA','EXPLAIN','WITH'], true)) {
                    $st = $pdo->query($one);
                    $lastRows = []; $lastCols = [];
                    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                        if (!$lastCols) $lastCols = array_keys($row);
                        $lastRows[] = $row;
                        if (count($lastRows) >= 500) break;
                    }
                    $affected = count($lastRows);
                } else {
                    $affected = $pdo->exec($one);
                    $lastRows = []; $lastCols = [];
                }
            }
            $sqlResult = ['ok'=>true,'rows'=>$lastRows,'cols'=>$lastCols,'affected'=>$affected,'ran'=>$ran];
            // refrescar conteos
            foreach ($tables as $t) $counts[$t] = (int)$pdo->query('SELECT COUNT(*) FROM '.qi($t))->fetchColumn();
        } catch (Throwable $e) {
            $sqlResult = ['error' => $e->getMessage()];
        }
    }
}

function renderTable($cols, $rows, $table=null, $showActions=false) {
    if (!$cols && !$rows) { echo '<p class="crumb">Sin filas.</p>'; return; }
    echo '<div class="scroll"><table><thead><tr>';
    if ($showActions && $table) echo '<th>Acciones</th>';
    foreach ($cols as $c) echo '<th>'.h($c).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        if ($showActions && $table) {
            $rid = $row['rowid'] ?? null;
            echo '<td class="actions">';
            if ($rid !== null) {
                echo '<a class="btn ghost" style="padding:4px 8px;font-size:.75rem;" href="?table='.urlencode($table).'&view=edit&rowid='.(int)$rid.'">Editar</a> ';
                echo '<form method="post" style="display:inline" onsubmit="return confirm(\'¿Borrar esta fila (rowid='.(int)$rid.') de '.h($table).'?\');">'
                    .'<input type="hidden" name="action" value="delete_row">'
                    .'<input type="hidden" name="table" value="'.h($table).'">'
                    .'<input type="hidden" name="rowid" value="'.h((string)$rid).'">'
                    .'<button type="submit" class="danger" style="padding:4px 8px;font-size:.75rem;">Borrar</button></form>';
            } else { echo '<span class="crumb">-</span>'; }
            echo '</td>';
        }
        foreach ($cols as $c) {
            $v = array_key_exists($c, $row) ? $row[$c] : null;
            if ($v === null) echo '<td class="null">NULL</td>';
            else echo '<td title="'.h((string)$v).'">'.h((string)$v).'</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

// --- Render ---------------------------------------------------------------
headHtml('Base de datos', $DB_PATH, true);
echo '<div class="layout">';
echo '<aside class="side">';
echo '<h3>Base de datos</h3><ul><li><a href="mysqladmin.php"'.($view==='sql'?' class="active"':'').'><span>📄 SQL / Resumen</span></a></li></ul>';
echo '<h3>Tablas ('.count($tables).')</h3><ul>';
foreach ($tables as $t) {
    $act = ($t === $table && $view !== 'sql') ? ' class="active"' : '';
    echo '<li><a '.$act.' href="?table='.urlencode($t).'&view=browse"><span>'.h($t).'</span><small>'.$counts[$t].'</small></a></li>';
}
echo '</ul>';
echo '<p class="meta">Tipo: <b>SQLite</b><br>Archivo real en disco.</p>';
echo '</aside>';

echo '<main class="main">';
echo '<h1>Airmon DB Admin</h1>';
echo '<div class="crumb">Estilo phpMyAdmin · SQLite real · <code>'.h($DB_PATH).'</code></div>';

if ($msg) echo '<div class="box '.($msgOk?'ok':'err').'">'.h($msg).'</div>';

if ($table !== '') {
    echo '<div class="tabs">';
    echo '<a class="'.($view==='browse'?'active':'').'" href="?table='.urlencode($table).'&view=browse">Examinar</a>';
    echo '<a class="'.($view==='structure'?'active':'').'" href="?table='.urlencode($table).'&view=structure">Estructura</a>';
    echo '<a class="'.($view==='sql'?'active':'').'" href="?table='.urlencode($table).'&view=sql">SQL</a>';
    echo '<a class="'.($view==='insert'?'active':'').'" href="?table='.urlencode($table).'&view=insert">Insertar</a>';
    if ($view === 'edit') echo '<a class="active" href="#">Editar fila</a>';
    echo '</div>';
}

if ($view === 'sql') {
    $defaultSql = $_POST['sql'] ?? ($table ? "SELECT * FROM ".qi($table)." LIMIT 100;" : "SELECT name FROM sqlite_master WHERE type='table';");
    echo '<section class="box"><h2>Ejecutar consulta SQL</h2>';
    echo '<p class="meta">Puedes hacer SELECT, INSERT, UPDATE, DELETE, CREATE TABLE, etc. (estás logueado como admin). Usa con cuidado: modifica la base de datos real.</p>';
    echo '<form method="post"><input type="hidden" name="action" value="sql">';
    echo '<textarea name="sql" spellcheck="false">'.h($defaultSql).'</textarea>';
    echo '<div class="row" style="margin-top:10px;"><button type="submit">Ejecutar</button>';
    if ($table) echo '<button type="button" class="ghost" onclick="this.form.sql.value=\'SELECT * FROM '.h(qi($table)).' ORDER BY rowid DESC LIMIT 100;\'">SELECT '.h($table).'</button>';
    echo '</div></form>';
    if (is_array($sqlResult)) {
        if (!empty($sqlResult['error'])) echo '<p class="err" style="margin-top:12px;">Error: '.h($sqlResult['error']).'</p>';
        else {
            echo '<p class="ok" style="margin-top:12px;">OK · sentencias: '.(int)$sqlResult['ran'].' · filas/afectadas: '.(int)$sqlResult['affected'].'</p>';
            if (!empty($sqlResult['cols'])) renderTable($sqlResult['cols'], $sqlResult['rows']);
        }
    }
    echo '</section>';

    // Resumen rápido
    echo '<section class="box"><h2>Resumen de tablas</h2><div class="scroll"><table><thead><tr><th>Tabla</th><th>Filas</th><th>Acción</th></tr></thead><tbody>';
    foreach ($tables as $t) {
        echo '<tr><td><a href="?table='.urlencode($t).'&view=browse">'.h($t).'</a></td><td>'.$counts[$t].'</td>'
            .'<td class="actions"><a href="?table='.urlencode($t).'&view=browse">examinar</a> <a href="?table='.urlencode($t).'&view=structure">estructura</a></td></tr>';
    }
    echo '</tbody></table></div></section>';
}
elseif ($view === 'insert' && $table !== '') {
    $colsInfo = $pdo->query('PRAGMA table_info('.qi($table).')')->fetchAll(PDO::FETCH_ASSOC);
    echo '<section class="box"><h2>Insertar fila en <code>'.h($table).'</code></h2>';
    echo '<p class="meta">Rellena los campos. Deja vacío un campo con valor por defecto/PK si quieres que SQLite lo genere. Marca NULL para forzar NULL.</p>';
    echo '<form method="post"><input type="hidden" name="action" value="insert_row"><input type="hidden" name="table" value="'.h($table).'">';
    echo '<div class="scroll"><table><thead><tr><th>Columna</th><th>Tipo</th><th>Valor</th><th>NULL</th></tr></thead><tbody>';
    foreach ($colsInfo as $c) {
        $n = $c['name']; $type = (string)$c['type']; $pk = (int)$c['pk'] === 1;
        $hint = $c['dflt_value'] !== null ? ('default: '.$c['dflt_value']) : ($pk ? 'PK' : '');
        echo '<tr>';
        echo '<td><b>'.h($n).'</b>'.($pk?' <span class="pill">PK</span>':'').'</td>';
        echo '<td>'.h($type).' <span class="crumb">'.h($hint).'</span></td>';
        echo '<td><input name="col__'.h($n).'" value="" style="width:100%;min-width:260px" placeholder="'.h($hint).'"></td>';
        echo '<td style="text-align:center"><input type="checkbox" name="null__'.h($n).'"></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    echo '<div class="row" style="margin-top:12px;"><button type="submit">Insertar</button> <a class="btn ghost" href="?table='.urlencode($table).'&view=browse">Cancelar</a></div>';
    echo '</form></section>';
}
elseif ($view === 'edit' && $table !== '') {
    if ($editRowid === '' || !ctype_digit($editRowid)) {
        echo '<section class="box err">rowid no válido.</section>';
    } else {
        $colsInfo = $pdo->query('PRAGMA table_info('.qi($table).')')->fetchAll(PDO::FETCH_ASSOC);
        $st = $pdo->prepare('SELECT rowid, * FROM '.qi($table).' WHERE rowid = ?');
        $st->execute([(int)$editRowid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo '<section class="box err">Fila no encontrada.</section>';
        } else {
            echo '<section class="box"><h2>Editar fila en <code>'.h($table).'</code> <span class="pill">rowid '.h($editRowid).'</span></h2>';
            echo '<p class="meta">Edita los valores y pulsa Guardar. Para poner NULL marca la casilla NULL (eso ignora el valor escrito).</p>';
            echo '<form method="post"><input type="hidden" name="action" value="update_row"><input type="hidden" name="table" value="'.h($table).'"><input type="hidden" name="rowid" value="'.h($editRowid).'">';
            echo '<div class="scroll"><table><thead><tr><th>Columna</th><th>Tipo</th><th>Valor</th><th>NULL</th></tr></thead><tbody>';
            foreach ($colsInfo as $c) {
                $n = $c['name']; $type = (string)$c['type']; $pk = (int)$c['pk'] === 1;
                $val = array_key_exists($n, $row) ? $row[$n] : null;
                $isNull = $val === null;
                $valStr = $isNull ? '' : (string)$val;
                echo '<tr>';
                echo '<td><b>'.h($n).'</b>'.($pk?' <span class="pill">PK</span>':'').'</td>';
                echo '<td>'.h($type).'</td>';
                $safeVal = h($valStr);
                if (strlen($valStr) > 80 || strpos($valStr, "\n") !== false) {
                    echo '<td><textarea name="col__'.h($n).'" style="width:100%;min-width:320px;min-height:60px">'. $safeVal .'</textarea></td>';
                } else {
                    echo '<td><input name="col__'.h($n).'" value="'.$safeVal.'" style="width:100%;min-width:260px"></td>';
                }
                echo '<td style="text-align:center"><input type="checkbox" name="null__'.h($n).'" '.($isNull?'checked':'').'></td>';
                echo '</tr>';
            }
            echo '</tbody></table></div>';
            echo '<div class="row" style="margin-top:12px;"><button type="submit">Guardar cambios</button> <a class="btn ghost" href="?table='.urlencode($table).'&view=browse">Cancelar</a></div>';
            echo '</form></section>';
        }
    }
}
elseif ($view === 'structure' && $table !== '') {
    $colsInfo = $pdo->query('PRAGMA table_info('.qi($table).')')->fetchAll(PDO::FETCH_ASSOC);
    $indexes  = $pdo->query('PRAGMA index_list('.qi($table).')')->fetchAll(PDO::FETCH_ASSOC);
    $fks      = $pdo->query('PRAGMA foreign_key_list('.qi($table).')')->fetchAll(PDO::FETCH_ASSOC);
    $sqlCreate = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type='table' AND name=?");
    $sqlCreate->execute([$table]);
    $createSql = $sqlCreate->fetchColumn();

    echo '<section class="box"><h2>Estructura: <code>'.h($table).'</code> <span class="pill">'.$counts[$table].' filas</span></h2>';
    renderTable($colsInfo ? array_keys($colsInfo[0]) : ['cid','name','type','notnull','dflt_value','pk'], $colsInfo);
    echo '</section>';

    echo '<section class="box"><h2>Índices</h2>';
    renderTable($indexes ? array_keys($indexes[0]) : ['seq','name','unique','origin','partial'], $indexes);
    echo '</section>';

    echo '<section class="box"><h2>Claves foráneas</h2>';
    renderTable($fks ? array_keys($fks[0]) : ['id','seq','table','from','to'], $fks);
    echo '</section>';

    echo '<section class="box"><h2>CREATE TABLE</h2><textarea readonly spellcheck="false" style="min-height:120px">'.h((string)$createSql).'</textarea></section>';
}
elseif ($table !== '') {
    $total = $counts[$table];
    $q = qi($table);
    // incluir rowid para poder borrar
    $rows = $pdo->query('SELECT rowid, * FROM '.$q.' ORDER BY rowid DESC LIMIT '.$LIMIT.' OFFSET '.$offset)->fetchAll(PDO::FETCH_ASSOC);
    $cols = $rows ? array_keys($rows[0]) : array_merge(['rowid'], array_map(fn($r)=>$r['name'], $pdo->query('PRAGMA table_info('.$q.')')->fetchAll(PDO::FETCH_ASSOC)));
    echo '<section class="box"><h2>Examinar: <code>'.h($table).'</code> <span class="pill">'.$total.' filas</span></h2>';
    echo '<p class="meta">Mostrando '.count($rows).' filas (offset '.$offset.', límite '.$LIMIT.'). Orden: rowid DESC. Puedes borrar filas (acción real sobre la DB).</p>';
    renderTable($cols, $rows, $table, true);
    echo '<div class="row" style="margin-top:12px;">';
    if ($offset > 0) echo '<a class="btn ghost" href="?table='.urlencode($table).'&view=browse&offset='.max(0,$offset-$LIMIT).'">← Anterior</a>';
    if ($offset + $LIMIT < $total) echo '<a class="btn ghost" href="?table='.urlencode($table).'&view=browse&offset='.($offset+$LIMIT).'">Siguiente →</a>';
    echo '<span class="meta">Página '.(int)floor($offset/$LIMIT + 1).' / '.max(1,(int)ceil($total/$LIMIT)).'</span>';
    echo '</div></section>';
} else {
    echo '<section class="box"><p>No hay tablas.</p></section>';
}

echo '</main></div></body></html>';
