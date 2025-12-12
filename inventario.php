<?php
// 1. Incluir el archivo de configuración para obtener la conexión ($conn)
require_once "config.php";
include 'session_auth.php'; // Incluye el nuevo script

check_role('Admin');

$conn = get_db_connection();

$message = ""; // Variable para mensajes de éxito o error

// 2. Procesar la adición de producto si el formulario fue enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validar y limpiar datos
    $nombre = trim($_POST['nombre']);
    $precio = (float)$_POST['precio'];
    $stock = (int)$_POST['stock']; 
    $codigo_barra = trim($_POST['codigo_barra']);

    // Verificar que los campos no estén vacíos y sean válidos
    if (!empty($nombre) && $precio > 0 && $stock >= 0 && !empty($codigo_barra)) {
        
        // Usar Sentencias Preparadas
        $sql = "INSERT INTO Productos (nombre, precio, stock, codigo_barra) VALUES (?, ?, ?, ?)";

        if ($stmt = $conn->prepare($sql)) {
            // Enlazar las variables: s=string, d=decimal, i=integer, s=string
            $stmt->bind_param("sdis", $nombre, $precio, $stock, $codigo_barra);
            
            if ($stmt->execute()) {
                $message = "<div style='color: green;'>✅ Producto agregado exitosamente.</div>";
            } else {
                // Error 1062 es por clave duplicada (UNIQUE en nombre o codigo_barra)
                if ($conn->errno == 1062) {
                    $message = "<div style='color: red;'>❌ ERROR: El nombre o el código de barra ya existen.</div>";
                } else {
                    $message = "<div style='color: red;'>❌ ERROR: No se pudo ejecutar la inserción. Detalle: " . $stmt->error . "</div>";
                }
            }
            $stmt->close();
        }
    } else {
        $message = "<div style='color: orange;'>⚠️ ERROR: Todos los campos son obligatorios y deben ser válidos.</div>";
    }
}

// 3. Obtener todos los productos para mostrarlos en la tabla
$productos_sql = "SELECT producto_id, nombre, precio, stock, codigo_barra FROM Productos ORDER BY nombre ASC";
$resultado = $conn->query($productos_sql);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario | Tiendita POS</title>
    <style>
        /* Estilos básicos para la tabla */
        body { font-family: Arial, sans-serif; margin: 20px; }
        a { text-decoration: none; color: blue; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .form-container { background-color: #eee; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Gestión de Inventario de la Tiendita</h1>

    <p><a href="punto_venta.php">Ir a Punto de Venta (POS)</a></p>

    <?php echo $message; // Muestra mensajes ?>

    <div class="form-container">
        <h2>➕ Agregar Nuevo Producto</h2>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <label for="nombre">Nombre:</label><br>
            <input type="text" id="nombre" name="nombre" required><br><br>

            <label for="precio">Precio ($):</label><br>
            <input type="number" id="precio" name="precio" step="0.01" required><br><br>

            <label for="stock">Stock Inicial:</label><br>
            <input type="number" id="stock" name="stock" required><br><br>

            <label for="codigo_barra">Código de Barra:</label><br>
            <input type="text" id="codigo_barra" name="codigo_barra" required><br><br>

            <input type="submit" value="Guardar Producto">
        </form>
    </div>
    
    <h2>📦 Listado de Productos</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Precio Venta</th>
                <th>Stock Actual</th>
                <th>Código</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($resultado->num_rows > 0) {
                // Iterar sobre cada fila de la base de datos
                while($fila = $resultado->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($fila["producto_id"]) . "</td>";
                    echo "<td>" . htmlspecialchars($fila["nombre"]) . "</td>";
                    echo "<td>$" . number_format($fila["precio"], 2) . "</td>";
                    echo "<td>" . htmlspecialchars($fila["stock"]) . "</td>";
                    echo "<td>" . htmlspecialchars($fila["codigo_barra"]) . "</td>";
                    // Enlace funcional para EDITAR, pasando el ID del producto
                    echo "<td><a href='editar_producto.php?id=" . $fila["producto_id"] . "'>✏️ Editar</a></td>"; 
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6'>No hay productos registrados en el inventario.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <?php 
    // 4. Cerrar la conexión al finalizar
    $conn->close(); 
    ?>
</body>
</html>
