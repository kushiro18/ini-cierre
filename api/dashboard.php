<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pdo = getDB();

$where = [];
$params = [];

$fechaDesde = $_GET['fecha_desde'] ?? '';
$fechaHasta = $_GET['fecha_hasta'] ?? '';
$region = $_GET['region'] ?? '';
$oficina = $_GET['oficina'] ?? '';
$supervisor = $_GET['supervisor'] ?? '';
$tipoRegistro = $_GET['tipo_registro'] ?? '';
$estadoSustento = $_GET['estado_sustento'] ?? '';

if ($fechaDesde !== '') { $where[] = 'fecha >= :fecha_desde'; $params[':fecha_desde'] = $fechaDesde; }
if ($fechaHasta !== '') { $where[] = 'fecha <= :fecha_hasta'; $params[':fecha_hasta'] = $fechaHasta; }
if ($region !== '') { $where[] = 'region = :region'; $params[':region'] = $region; }
if ($oficina !== '') { $where[] = 'oficina = :oficina'; $params[':oficina'] = $oficina; }
if ($supervisor !== '') { $where[] = 'supervisor = :supervisor'; $params[':supervisor'] = $supervisor; }
if ($tipoRegistro !== '') { $where[] = 'tipo_registro = :tipo_registro'; $params[':tipo_registro'] = $tipoRegistro; }
if ($estadoSustento !== '') { $where[] = 'estado_sustento = :estado_sustento'; $params[':estado_sustento'] = $estadoSustento; }

$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

function q(PDO $pdo, string $sql, array $params): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// KPIs generales
$kpis = q($pdo, "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN estado_sustento = 'SUSTENTADO' THEN 1 ELSE 0 END) AS sustentados,
        SUM(CASE WHEN estado_sustento = 'NO SUSTENTADO' THEN 1 ELSE 0 END) AS no_sustentados,
        SUM(CASE WHEN autorizacion_ampliacion = 'SI' THEN 1 ELSE 0 END) AS con_ampliacion,
        COUNT(DISTINCT oficina) AS oficinas_afectadas,
        COUNT(DISTINCT supervisor) AS supervisores_involucrados
    FROM registros $whereSql
", $params)[0];

// Tendencia diaria
$tendencia = q($pdo, "
    SELECT fecha, COUNT(*) AS total
    FROM registros $whereSql
    GROUP BY fecha ORDER BY fecha ASC
", $params);

// Por región
$porRegion = q($pdo, "
    SELECT COALESCE(region,'Sin región') AS region, COUNT(*) AS total
    FROM registros $whereSql
    GROUP BY region ORDER BY total DESC
", $params);

// Top 10 oficinas
$porOficina = q($pdo, "
    SELECT COALESCE(oficina,'Sin oficina') AS oficina, COUNT(*) AS total
    FROM registros $whereSql
    GROUP BY oficina ORDER BY total DESC LIMIT 10
", $params);

// Por supervisor
$porSupervisor = q($pdo, "
    SELECT COALESCE(supervisor,'Sin supervisor') AS supervisor, COUNT(*) AS total
    FROM registros $whereSql
    GROUP BY supervisor ORDER BY total DESC LIMIT 10
", $params);

// Por tipo de registro
$porTipoRegistro = q($pdo, "
    SELECT COALESCE(tipo_registro,'Sin tipo') AS tipo_registro, COUNT(*) AS total
    FROM registros $whereSql
    GROUP BY tipo_registro ORDER BY total DESC
", $params);

// Sustentado vs No sustentado
$porEstadoSustento = q($pdo, "
    SELECT estado_sustento, COUNT(*) AS total
    FROM registros $whereSql
    GROUP BY estado_sustento
", $params);

// Ampliación de horario SI/NO
$porAmpliacion = q($pdo, "
    SELECT autorizacion_ampliacion, COUNT(*) AS total
    FROM registros $whereSql
    GROUP BY autorizacion_ampliacion
", $params);

jsonResponse([
    'kpis' => $kpis,
    'tendencia' => $tendencia,
    'por_region' => $porRegion,
    'por_oficina' => $porOficina,
    'por_supervisor' => $porSupervisor,
    'por_tipo_registro' => $porTipoRegistro,
    'por_estado_sustento' => $porEstadoSustento,
    'por_ampliacion' => $porAmpliacion,
]);
