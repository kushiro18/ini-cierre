<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

$pdo = getDB();

$registroId = (int)($_POST['registro_id'] ?? 0);
$texto = trim($_POST['texto'] ?? '');

if ($registroId <= 0) {
    jsonResponse(['error' => 'registro_id inválido'], 400);
}
if ($texto === '' && empty($_FILES['archivo']['name'])) {
    jsonResponse(['error' => 'Debes ingresar un texto de sustento o adjuntar un archivo'], 400);
}

$archivoNombre = null;
if (!empty($_FILES['archivo']['name']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
    if (!is_dir(UPLOADS_DIR)) {
        mkdir(UPLOADS_DIR, 0775, true);
    }
    $ext = pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION);
    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'msg', 'eml'];
    if (!in_array(strtolower($ext), $allowed)) {
        jsonResponse(['error' => 'Tipo de archivo no permitido'], 400);
    }
    $archivoNombre = 'sustento_' . $registroId . '_' . time() . '.' . $ext;
    if (!move_uploaded_file($_FILES['archivo']['tmp_name'], UPLOADS_DIR . $archivoNombre)) {
        jsonResponse(['error' => 'No se pudo guardar el archivo'], 500);
    }
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('
        UPDATE registros
        SET estado_sustento = "SUSTENTADO",
            sustento_texto = :texto,
            sustento_archivo = COALESCE(:archivo, sustento_archivo),
            sustento_usuario = :usuario,
            sustento_fecha = NOW()
        WHERE id = :id
    ');
    $stmt->execute([
        ':texto' => $texto !== '' ? $texto : null,
        ':archivo' => $archivoNombre,
        ':usuario' => $user['nombre'],
        ':id' => $registroId,
    ]);

    $hist = $pdo->prepare('
        INSERT INTO sustentos_historial (registro_id, usuario, texto, archivo)
        VALUES (:registro_id, :usuario, :texto, :archivo)
    ');
    $hist->execute([
        ':registro_id' => $registroId,
        ':usuario' => $user['nombre'],
        ':texto' => $texto !== '' ? $texto : null,
        ':archivo' => $archivoNombre,
    ]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(['error' => 'Error guardando el sustento: ' . $e->getMessage()], 500);
}

jsonResponse(['ok' => true, 'archivo' => $archivoNombre]);
