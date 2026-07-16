<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();

$where = [];
$params = [];

function addFilter(array &$where, array &$params, string $col, ?string $val, string $op = '=') {
    if ($val !== null && $val !== '') {
        $key = ':' . preg_replace('/[^a-zA-Z0-9_]/', '', $col) . count($params);
        $where[] = "$col $op $key";
        $params[$key] = $val;
    }
}

$fechaDesde = $_GET['fecha_desde'] ?? '';
$fechaHasta = $_GET['fecha_hasta'] ?? '';
$region = $_GET['region'] ?? '';
$oficina = $_GET['oficina'] ?? '';
$supervisor = $_GET['supervisor'] ?? '';
$tipoRegistro = $_GET['tipo_registro'] ?? '';
$estadoSustento = $_GET['estado_sustento'] ?? '';
$tipoAgencia = $_GET['tipo_agencia'] ?? '';
$busqueda = $_GET['q'] ?? '';

if ($fechaDesde !== '') { $where[] = 'fecha >= :fecha_desde'; $params[':fecha_desde'] = $fechaDesde; }
if ($fechaHasta !== '') { $where[] = 'fecha <= :fecha_hasta'; $params[':fecha_hasta'] = $fechaHasta; }
if ($region !== '') { $where[] = 'region = :region'; $params[':region'] = $region; }
if ($oficina !== '') { $where[] = 'oficina = :oficina'; $params[':oficina'] = $oficina; }
if ($supervisor !== '') { $where[] = 'supervisor = :supervisor'; $params[':supervisor'] = $supervisor; }
if ($tipoRegistro !== '') { $where[] = 'tipo_registro = :tipo_registro'; $params[':tipo_registro'] = $tipoRegistro; }
if ($estadoSustento !== '') { $where[] = 'estado_sustento = :estado_sustento'; $params[':estado_sustento'] = $estadoSustento; }
if ($tipoAgencia !== '') { $where[] = 'tipo_agencia = :tipo_agencia'; $params[':tipo_agencia'] = $tipoAgencia; }
if ($busqueda !== '') {
    $where[] = '(usuario_agencia LIKE :q OR establecimiento LIKE :q OR responsable LIKE :q OR motivo LIKE :q)';
    $params[':q'] = '%' . $busqueda . '%';
}

$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(500, max(10, (int)($_GET['per_page'] ?? 50)));
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) AS total FROM registros $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['total'];

$sql = "SELECT * FROM registros $whereSql ORDER BY fecha DESC, id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

jsonResponse([
    'data' => $rows,
    'total' => $total,
    'page' => $page,
    'per_page' => $perPage,
    'total_pages' => (int)ceil($total / $perPage),
]);
