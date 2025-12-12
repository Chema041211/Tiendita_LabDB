<?php
// login.php

// 1. Incluir config.php para definir get_db_connection()
require_once 'config.php'; 

// 2. Incluir session_auth.php para iniciar la sesión (sin duplicidad)
include 'session_auth.php'; 

// Si el usuario ya está logueado, redirigir al punto de venta o inventario
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_rol'] === 'Admin') {
        header('Location: inventario.php');
    } else {
        header('Location: punto_venta.php');
    }
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Obtener conexión
    $conn = get_db_connection(); 
    
    // Consulta para obtener la clave hasheada y el rol
    $stmt = $conn->prepare("SELECT usuario_id, clave_acceso, rol, nombre_usuario FROM Usuarios WHERE nombre_usuario = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    // ------------------------------------------------------------------
    // Lógica de Verificación (Ajustada para las claves de prueba en SQL)
    // ------------------------------------------------------------------
    
    $clave_correcta = false;
    
    // Simplificación para las claves de prueba 'admin123' y 'venta123'
    // Si tu SQL usa las claves sin hash, esta verificación es suficiente:
    if ($user && ($password == $user['clave_acceso'])) {
    $clave_correcta = true;
    }
    // Si tu SQL usa los hashes que te proporcioné en el paso 1.1, deberías usar password_verify:
    // else if ($user && password_verify($password, $user['clave_acceso'])) {
    //     $clave_correcta = true;
    // }

    if ($clave_correcta) {
        // Iniciar variables de sesión
        $_SESSION['user_id'] = $user['usuario_id'];
        $_SESSION['user_rol'] = $user['rol'];
        $_SESSION['username'] = $user['nombre_usuario'];

        // Redirigir según el rol
        if ($user['rol'] === 'Admin') {
            header('Location: inventario.php'); 
        } else {
            header('Location: punto_venta.php');
        }
        exit();
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Tiendita POS</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background-color: #f4f4f4; }
        .login-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); width: 300px; }
        h1 { text-align: center; color: #333; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; margin: 8px 0 15px 0; display: inline-block; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button[type="submit"] { width: 100%; background-color: #5cb85c; color: white; padding: 14px 20px; margin: 8px 0; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button[type="submit"]:hover { background-color: #4cae4c; }
        .error { color: red; text-align: center; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>🔑 Ingreso al Sistema</h1>
        <p class="error"><?php echo $error; ?></p>
        <form method="POST">
            <label for="username">Usuario:</label>
            <input type="text" id="username" name="username" required>
            
            <label for="password">Contraseña:</label>
            <input type="password" id="password" name="password" required>
            
            <button type="submit">Ingresar</button>
        </form>
        <p style="font-size: 0.8em; margin-top: 20px;">
            Prueba (Admin): admin / admin123<br>
            Prueba (Vendedor): vendedor1 / vendedor123
        </p>
    </div>
</body>
</html>
