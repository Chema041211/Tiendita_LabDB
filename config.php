<?php
// ¡Importante! Iniciar la sesión de PHP
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Credenciales de la Base de Datos
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'php_user'); // El usuario que creamos
define('DB_PASSWORD', 'Tienda123.'); // La clave que definimos
define('DB_NAME', 'tiendita_db'); // El nombre de la base de datos

// Intentar la conexión a la base de datos MySQL
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Verificar la conexión
if ($conn === false) {
    die("ERROR: No se pudo conectar a la base de datos. " . $conn->connect_error);
}

// Opcional: Establecer el conjunto de caracteres a UTF-8 para evitar problemas con acentos
$conn->set_charset("utf8");

// La variable $conn contiene el objeto de conexión

// Nota: En un sistema real, el usuario_id (quién vende) se obtendría del login.
// Para este ejemplo, usaremos el ID 1 (vendedor1)
$VENDEDOR_ID = 1;
?>
