<?php
// session_auth.php

// Inicia la sesión de PHP
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define una función para verificar si el usuario tiene un rol específico
function check_role($required_role) {
    // Si la sesión no está iniciada, redirigir al login
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    // Si el rol requerido es diferente al rol del usuario, redirigir al inventario (o a un error)
    if ($_SESSION['user_rol'] !== $required_role && $_SESSION['user_rol'] !== 'Admin') {
        // En este ejemplo, el Admin tiene acceso a todo, por eso se excluye
        header('Location: punto_venta.php');
        exit();
    }
}

// Función para obtener el nombre del usuario
function get_user_name($conn, $user_id) {
    $stmt = $conn->prepare("SELECT nombre_usuario FROM Usuarios WHERE usuario_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user['nombre_usuario'] ?? 'Usuario Desconocido';
}
?>
