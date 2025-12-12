<?php
// config.php

// ¡Importante! Iniciar la sesión de PHP (Si no lo haces en session_auth.php)
// Ya que tenemos session_auth.php, DEJA ESTO COMENTADO para evitar duplicidad
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// Credenciales de la Base de Datos
define('DB_SERVER', 'db');
define('DB_USERNAME', 'php_user'); 
define('DB_PASSWORD', 'Tienda123.'); 
define('DB_NAME', 'tiendita_db'); 

/**
 * Función para establecer la conexión a la base de datos.
 * La llamada a esta función es lo que espera login.php.
 */
function get_db_connection() {
    // Crear conexión
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

    // Verificar la conexión
    if ($conn->connect_error) {
        // Usar die() detendrá el script y mostrará el error.
        die("ERROR: No se pudo conectar a la base de datos. Detalles: " . $conn->connect_error);
    }

    // Opcional: Establecer el conjunto de caracteres
    $conn->set_charset("utf8mb4"); 

    return $conn;
}

// Nota: La variable $VENDEDOR_ID ya no se define aquí,
// se obtendrá de la sesión en punto_venta.php.

?>
