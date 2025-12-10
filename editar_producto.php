<?php
// 1. Incluir la conexión
require_once "config.php";

$message = "";
$producto = null;

// =========================================================
// A. Lógica para CARGAR los datos del producto (SELECT)
// =========================================================
if (isset($_GET['id']) && !isset($_POST['accion'])) {
    $id = (int)$_GET['id'];
    
    // Preparar y ejecutar el SELECT para obtener los datos actuales
    $sql_select = "SELECT nombre, precio, stock, codigo_barra FROM Productos WHERE producto_id = ?";
    if ($stmt = $conn->prepare($sql_select)) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows == 1) {
            $producto = $resultado->fetch_assoc();
        } else {
            $message = "<div style='color: red;'>Producto no encontrado.</div>";
        }
        $stmt->close();
    }
}

// =========================================================
// B. Lógica para GUARDAR los cambios (UPDATE)
// =========================================================
if (isset($_POST['accion']) && $_POST['accion'] == 'actualizar_producto') {
    $id = (int)$_POST['producto_id'];
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $precio = $conn->real_escape_string($_POST['precio']);
    $stock = (int)$_POST['stock'];
    $codigo_barra = $conn->real_escape_string($_POST['codigo_barra']);

    // Sentencia UPDATE para guardar los nuevos valores
    $sql_update = "UPDATE Productos SET nombre=?, precio=?, stock=?, codigo_barra=? WHERE producto_id = ?";
    
    if ($stmt_update = $conn->prepare($sql_update)) {
        // Enlazar los parámetros: s=string, d=decimal, i=integer, i=integer (el último es el ID)
        $stmt_update->bind_param("sdisi", $nombre, $precio, $stock, $codigo_barra, $id);
        
        if ($stmt_update->execute()) {
            $message = "<div style='color: green;'>✅ Producto actualizado exitosamente.</div>";
            // Recargar los datos del formulario después de la actualización
            $producto = ['nombre' => $nombre, 'precio' => $precio, 'stock' => $stock, 'codigo_barra' => $codigo_barra];
        } else {
            $message = "<div style='color: red;'>ERROR: No se pudo actualizar. Verifique que el código de barra no esté duplicado.</div>";
        }
        $stmt_update->close();
    }
}

// Si no se pudo cargar el producto y no hay mensaje de error, redirigir
if (!$producto && empty($message)) {
    header("location: inventario.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Producto</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .form-container { background-color: #f9f9f9; padding: 20px; border-radius: 8px; max-width: 400px; }
        input[type="text"], input[type="number"] { width: 100%; padding: 8px; margin: 5px 0 15px 0; display: inline-block; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        input[type="submit"] { background-color: #4CAF50; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>📝 Editar Producto: <?php echo htmlspecialchars($producto['nombre'] ?? ''); ?></h1>
    
    <?php echo $message; ?>

    <div class="form-container">
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?id=" . ($_GET['id'] ?? ''); ?>" method="post">
            <input type="hidden" name="accion" value="actualizar_producto">
            <input type="hidden" name="producto_id" value="<?php echo htmlspecialchars($_GET['id'] ?? ''); ?>">

            <label for="nombre">Nombre:</label><br>
            <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($producto['nombre'] ?? ''); ?>" required><br>

            <label for="precio">Precio ($):</label><br>
            <input type="number" id="precio" name="precio" step="0.01" value="<?php echo htmlspecialchars($producto['precio'] ?? ''); ?>" required><br>

            <label for="stock">Stock Actual:</label><br>
            <input type="number" id="stock" name="stock" value="<?php echo htmlspecialchars($producto['stock'] ?? ''); ?>" required><br>

            <label for="codigo_barra">Código de Barra:</label><br>
            <input type="text" id="codigo_barra" name="codigo_barra" value="<?php echo htmlspecialchars($producto['codigo_barra'] ?? ''); ?>" required><br>

            <input type="submit" value="Guardar Cambios">
        </form>
    </div>
    <p><a href="inventario.php">Volver al Inventario</a></p>
</body>
</html>
<?php 
$conn->close();
?>
