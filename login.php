<?php
require_once __DIR__ . '/config/db.php';
requireSession();
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Iniciar sesión · Cierres Tardíos</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-card">
        <h1>Reporte de Cierres Tardíos</h1>
        <p class="subtitle">Inicia sesión para continuar</p>
        <form id="loginForm">
            <label>Usuario</label>
            <input type="text" id="usuario" name="usuario" required autofocus>
            <label>Contraseña</label>
            <input type="password" id="password" name="password" required>
            <button type="submit">Ingresar</button>
            <p class="error-msg" id="errorMsg"></p>
        </form>
        <p class="hint">Usuario de prueba: <b>admin</b> / <b>admin123</b></p>
    </div>

<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const usuario = document.getElementById('usuario').value.trim();
    const password = document.getElementById('password').value;
    const errorMsg = document.getElementById('errorMsg');
    errorMsg.textContent = '';
    try {
        const res = await fetch('api/login.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({usuario, password})
        });
        const data = await res.json();
        if (!res.ok) {
            errorMsg.textContent = data.error || 'Error al iniciar sesión';
            return;
        }
        window.location.href = 'index.php';
    } catch (err) {
        errorMsg.textContent = 'Error de conexión con el servidor';
    }
});
</script>
</body>
</html>
