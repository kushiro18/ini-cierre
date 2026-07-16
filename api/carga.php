<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['registros']) || !is_array($input['registros'])) {
    jsonResponse(['error' => 'No se recibieron registros para procesar'], 400);
}

$registros = $input['registros'];
$archivoNombre = $input['archivo_nombre'] ?? 'sin_nombre.xlsx';
$observaciones = $input['observaciones'] ?? null;

$pdo = getDB();

function toMysqlDate($v) {
    if ($v === null) return null;
    $v = trim((string)$v);
    if ($v === '' || $v === '0') return null;

    // YYYY-MM-DD (ya normalizado por el frontend)
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $v, $m)) {
        $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3];
        if (checkdate($mo, $d, $y)) return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }
    // DD/MM/YYYY o DD-MM-YYYY (formato del reporte original)
    if (preg_match('#^(\d{1,2})[/\-](\d{1,2})[/\-](\d{4})#', $v, $m)) {
        $d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3];
        if (checkdate($mo, $d, $y)) return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }
    // Último intento con strtotime (formatos ISO, etc.)
    $ts = strtotime($v);
    return $ts ? date('Y-m-d', $ts) : null;
}

function toMysqlTime($v) {
    if ($v === null) return null;
    $v = trim((string)$v);
    if ($v === '') return null;
    if (preg_match('/^(\d{1,2}):(\d{2})(:(\d{2}))?$/', $v, $m)) {
        $h = (int)$m[1]; $mi = (int)$m[2]; $s = isset($m[4]) ? (int)$m[4] : 0;
        if ($h <= 23 && $mi <= 59 && $s <= 59) return sprintf('%02d:%02d:%02d', $h, $mi, $s);
    }
    $ts = strtotime($v);
    return $ts ? date('H:i:s', $ts) : null;
}

$pdo->beginTransaction();
try {
    $cargaStmt = $pdo->prepare('
        INSERT INTO cargas (archivo_nombre, total_registros, total_ampliaciones, observaciones, usuario_carga)
        VALUES (:archivo, :total, :ampliaciones, :obs, :usuario)
    ');

    $totalAmpliaciones = 0;
    foreach ($registros as $r) {
        if (($r['autorizacion_ampliacion'] ?? 'NO') === 'SI') $totalAmpliaciones++;
    }

    $cargaStmt->execute([
        ':archivo' => $archivoNombre,
        ':total' => count($registros),
        ':ampliaciones' => $totalAmpliaciones,
        ':obs' => $observaciones,
        ':usuario' => $user['nombre'],
    ]);
    $cargaId = (int)$pdo->lastInsertId();

    $sql = '
        INSERT INTO registros (
            fecha, region, oficina, establecimiento, usuario_agencia, tipo_responsable, cargo,
            hora_cierre, tipo_registro, responsable, resumen_motivo, motivo,
            autorizacion_ampliacion, hora_ampliacion, particular_sabado,
            cierre_tardio_diario_agencia, autorizacion_agencia, hora_cierre_tramo,
            tiempo_superado, hora_cierre_definido, mes, anio, tipo_agencia, supervisor,
            estado_sustento, carga_id
        ) VALUES (
            :fecha, :region, :oficina, :establecimiento, :usuario_agencia, :tipo_responsable, :cargo,
            :hora_cierre, :tipo_registro, :responsable, :resumen_motivo, :motivo,
            :autorizacion_ampliacion, :hora_ampliacion, :particular_sabado,
            :cierre_tardio_diario_agencia, :autorizacion_agencia, :hora_cierre_tramo,
            :tiempo_superado, :hora_cierre_definido, :mes, :anio, :tipo_agencia, :supervisor,
            :estado_sustento, :carga_id
        )
        ON DUPLICATE KEY UPDATE
            region = VALUES(region),
            establecimiento = VALUES(establecimiento),
            tipo_responsable = VALUES(tipo_responsable),
            cargo = VALUES(cargo),
            tipo_registro = VALUES(tipo_registro),
            responsable = VALUES(responsable),
            resumen_motivo = VALUES(resumen_motivo),
            motivo = VALUES(motivo),
            autorizacion_ampliacion = VALUES(autorizacion_ampliacion),
            hora_ampliacion = VALUES(hora_ampliacion),
            particular_sabado = VALUES(particular_sabado),
            cierre_tardio_diario_agencia = VALUES(cierre_tardio_diario_agencia),
            autorizacion_agencia = VALUES(autorizacion_agencia),
            hora_cierre_tramo = VALUES(hora_cierre_tramo),
            tiempo_superado = VALUES(tiempo_superado),
            hora_cierre_definido = VALUES(hora_cierre_definido),
            mes = VALUES(mes),
            anio = VALUES(anio),
            tipo_agencia = VALUES(tipo_agencia),
            supervisor = VALUES(supervisor),
            carga_id = VALUES(carga_id)
    ';
    $stmt = $pdo->prepare($sql);

    // Validación previa: revisa que cada fila tenga al menos una fecha válida
    $erroresFila = [];
    foreach ($registros as $i => $r) {
        $fechaConvertida = toMysqlDate($r['fecha'] ?? null);
        if ($fechaConvertida === null) {
            $erroresFila[] = 'Fila ' . ($i + 1) . ": la fecha \"" . ($r['fecha'] ?? '') . "\" no es válida (usuario: " . ($r['usuario_agencia'] ?? '') . ')';
        }
    }
    if (!empty($erroresFila)) {
        $pdo->rollBack();
        jsonResponse([
            'error' => 'Algunas filas tienen datos inválidos y no se guardó nada. Corrígelas en la previsualización e intenta de nuevo.',
            'detalles' => $erroresFila,
        ], 422);
    }

    $insertados = 0;
    foreach ($registros as $r) {
        $stmt->execute([
            ':fecha' => toMysqlDate($r['fecha'] ?? null),
            ':region' => $r['region'] ?? null,
            ':oficina' => $r['oficina'] ?? null,
            ':establecimiento' => $r['establecimiento'] ?? null,
            ':usuario_agencia' => $r['usuario_agencia'] ?? null,
            ':tipo_responsable' => $r['tipo_responsable'] ?? null,
            ':cargo' => $r['cargo'] ?? null,
            ':hora_cierre' => toMysqlTime($r['hora_cierre'] ?? null),
            ':tipo_registro' => $r['tipo_registro'] ?? null,
            ':responsable' => $r['responsable'] ?? null,
            ':resumen_motivo' => $r['resumen_motivo'] ?? null,
            ':motivo' => $r['motivo'] ?? null,
            ':autorizacion_ampliacion' => ($r['autorizacion_ampliacion'] ?? 'NO') === 'SI' ? 'SI' : 'NO',
            ':hora_ampliacion' => toMysqlTime($r['hora_ampliacion'] ?? null),
            ':particular_sabado' => $r['particular_sabado'] ?? null,
            ':cierre_tardio_diario_agencia' => toMysqlTime($r['cierre_tardio_diario_agencia'] ?? null),
            ':autorizacion_agencia' => toMysqlTime($r['autorizacion_agencia'] ?? null),
            ':hora_cierre_tramo' => $r['hora_cierre_tramo'] ?? null,
            ':tiempo_superado' => toMysqlTime($r['tiempo_superado'] ?? null),
            ':hora_cierre_definido' => $r['hora_cierre_definido'] ?? null,
            ':mes' => $r['mes'] ?? null,
            ':anio' => $r['anio'] ?? null,
            ':tipo_agencia' => $r['tipo_agencia'] ?? null,
            ':supervisor' => $r['supervisor'] ?? null,
            ':estado_sustento' => (strtoupper($r['estado_sustento'] ?? 'NO SUSTENTADO') === 'SUSTENTADO') ? 'SUSTENTADO' : 'NO SUSTENTADO',
            ':carga_id' => $cargaId,
        ]);
        $insertados++;
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(['error' => 'Error procesando la carga: ' . $e->getMessage()], 500);
}

jsonResponse(['ok' => true, 'carga_id' => $cargaId, 'insertados' => $insertados]);
