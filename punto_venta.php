<?php
require_once "config.php";
include 'session_auth.php'; // Incluye el script de autenticación

// ----------------------------------------------------
// VALIDACIÓN DE ACCESO
// ----------------------------------------------------
// Si no está logueado, redirigir al login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Variables para la sesión
$VENDEDOR_ID = $_SESSION['user_id'];
$VENDEDOR_NOMBRE = $_SESSION['username'] ?? 'Vendedor';
$ROL = $_SESSION['user_rol'];

$conn = get_db_connection();
$message = "";

// Inicializar el carrito de compras si no existe
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ----------------------------------------------------
// A. Lógica para AÑADIR producto al carrito (Sesión)
// ----------------------------------------------------
if (isset($_POST['accion']) && $_POST['accion'] == 'agregar_a_carrito') {
    $producto_id = (int)$_POST['producto_id'];
    $cantidad = (int)$_POST['cantidad'];

    if ($producto_id > 0 && $cantidad > 0) {
        $sql = "SELECT nombre, precio, stock FROM Productos WHERE producto_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $producto_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($fila = $resultado->fetch_assoc()) {
                // Verificar si hay suficiente stock antes de añadir al carrito
                if ($fila['stock'] >= $cantidad) {
                    // Si el producto ya está en el carrito, actualizar la cantidad
                    $cantidad_actual_en_carrito = $_SESSION['cart'][$producto_id]['cantidad'] ?? 0;
                    $nueva_cantidad = $cantidad_actual_en_carrito + $cantidad;
                    
                    // Doble verificación: stock disponible vs. total en carrito + nueva cantidad
                    if ($fila['stock'] >= $nueva_cantidad) {
                        $_SESSION['cart'][$producto_id] = [
                            'id' => $producto_id,
                            'nombre' => $fila['nombre'],
                            'precio' => (float)$fila['precio'],
                            'cantidad' => $nueva_cantidad // Usamos la nueva cantidad total
                        ];
                        $message = "<div style='color: blue;'>'{$fila['nombre']}' añadido al carrito.</div>";
                    } else {
                        $message = "<div style='color: orange;'>ERROR: Solo quedan {$fila['stock']} unidades disponibles.</div>";
                    }

                } else {
                    $message = "<div style='color: red;'>ERROR: Stock insuficiente ({$fila['stock']} disponibles).</div>";
                }
            } else {
                $message = "<div style='color: red;'>ERROR: Producto no encontrado.</div>";
            }
            $stmt->close();
        }
    }
}

// ----------------------------------------------------
// B. Lógica para PROCESAR VENTA (TRANSACCIÓN)
// ----------------------------------------------------
if (isset($_POST['accion']) && $_POST['accion'] == 'finalizar_venta' && !empty($_SESSION['cart'])) {
    
    // 1. Iniciar la Transacción
    $conn->begin_transaction();
    $venta_exitosa = false;
    $total_venta = 0;

    try {
        // Calcular el total de la venta
        foreach ($_SESSION['cart'] as $item) {
            $total_venta += $item['precio'] * $item['cantidad'];
        }

        // 2. Insertar el encabezado en la tabla Ventas
        // ¡Se usa la variable $VENDEDOR_ID (obtenida de la sesión)!
        $sql_venta = "INSERT INTO Ventas (fecha, total, usuario_id) VALUES (NOW(), ?, ?)";
        $stmt_venta = $conn->prepare($sql_venta);
        $stmt_venta->bind_param("di", $total_venta, $VENDEDOR_ID); // <-- Aquí se registra el ID del vendedor
        $stmt_venta->execute();
        
        // Obtener el ID de la venta recién creada
        $venta_id = $conn->insert_id;	
        $stmt_venta->close();

        // 3. Insertar detalles y actualizar stock
        foreach ($_SESSION['cart'] as $item) {
            // Inserción en Detalle_Venta
            $sql_detalle = "INSERT INTO Detalle_Venta (venta_id, producto_id, cantidad, precio_unitario_vendido) VALUES (?, ?, ?, ?)";
            $stmt_detalle = $conn->prepare($sql_detalle);
            $stmt_detalle->bind_param("iiid", $venta_id, $item['id'], $item['cantidad'], $item['precio']);
            $stmt_detalle->execute();
            $stmt_detalle->close();

            // Actualización del Stock
            $sql_stock = "UPDATE Productos SET stock = stock - ? WHERE producto_id = ?";
            $stmt_stock = $conn->prepare($sql_stock);
            $stmt_stock->bind_param("ii", $item['cantidad'], $item['id']);
            $stmt_stock->execute();
            $stmt_stock->close();
        }

        // 4. Si todo salió bien: Confirmar la Transacción
        $conn->commit();
        $venta_exitosa = true;

    } catch (mysqli_sql_exception $e) {
        // Si algo falló: Revertir la Transacción
        $conn->rollback();
        $message = "<div style='color: red;'>ERROR: La venta falló y se revirtió. Detalle: " . $e->getMessage() . "</div>";
    }

    if ($venta_exitosa) {
        $message = "<div style='color: green;'>✅ Venta ID {$venta_id} procesada con éxito. Total: $" . number_format($total_venta, 2) . "</div>";
        $_SESSION['cart'] = []; // Vaciar el carrito
    }
}

// ----------------------------------------------------
// C. Obtener lista de productos para el formulario
// ----------------------------------------------------
$productos_sql = "SELECT producto_id, nombre, precio, stock FROM Productos WHERE stock > 0 ORDER BY nombre ASC";
$productos_disponibles = $conn->query($productos_sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Punto de Venta | Tiendita POS</title>
    <style>
        /* Estilos básicos */
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { display: flex; gap: 40px; margin-top: 15px; }
        .col { flex: 1; padding: 20px; border: 1px solid #ccc; border-radius: 5px; }
        .cart-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .cart-table th, .cart-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .cart-table th { background-color: #f2f2f2; }
        h1, h2 { border-bottom: 2px solid #eee; padding-bottom: 5px; }
        .total-box { margin-top: 20px; font-size: 1.2em; font-weight: bold; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; background-color: #f9f9f9; padding: 10px 20px; border-bottom: 1px solid #eee; }
        .nav-links a { margin-left: 15px; text-decoration: none; color: #007bff; }
    </style>
</head>
<body>

    <div class="header-bar">
        <h1>Punto de Venta (POS)</h1>
        <div class="nav-links">
            <span>Vendedor: **<?php echo htmlspecialchars($VENDEDOR_NOMBRE); ?> (<?php echo $ROL; ?>)**</span>
            <?php if ($ROL === 'Admin'): ?>
                <a href="inventario.php">Gestión de Inventario</a>
                <a href="gestion_usuarios.php">Gestión de Usuarios</a>
            <?php endif; ?>
            <a href="reporte_ventas.php">Reporte de Ventas</a>
            <a href="logout.php" style="color: red;">Cerrar Sesión</a>
        </div>
    </div>
    
    <?php echo $message; // Muestra mensajes de error o éxito ?>

    <div class="container">
        <div class="col">
            <h2>🛒 Añadir Ítem</h2>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="accion" value="agregar_a_carrito">

                <label for="producto_id">Producto:</label><br>
                <select name="producto_id" id="producto_id" required>
                    <option value="">Seleccione un producto</option>
                    <?php
                    // Mostrar los productos disponibles en la base de datos
                    while($fila = $productos_disponibles->fetch_assoc()) {
                        echo "<option value='{$fila['producto_id']}'>{$fila['nombre']} ($" . number_format($fila['precio'], 2) . " | Stock: {$fila['stock']})</option>";
                    }
                    ?>
                </select><br><br>

                <label for="cantidad">Cantidad:</label><br>
                <input type="number" id="cantidad" name="cantidad" value="1" min="1" required><br><br>

                <input type="submit" value="Añadir a Carrito">
            </form>
        </div>

        <div class="col">
            <h2>🧾 Carrito de Compras</h2>
            <?php $cart_total = 0; ?>
            <?php if (empty($_SESSION['cart'])): ?>
                <p>El carrito está vacío.</p>
            <?php else: ?>
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Precio Unit.</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                        <?php $subtotal = $item['precio'] * $item['cantidad']; $cart_total += $subtotal; ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nombre']); ?></td>
                            <td>$<?php echo number_format($item['precio'], 2); ?></td>
                            <td><?php echo $item['cantidad']; ?></td>
                            <td>$<?php echo number_format($subtotal, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="total-box">
                    Total a Pagar: $<?php echo number_format($cart_total, 2); ?>
                </div>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" style="margin-top: 20px;">
                    <input type="hidden" name="accion" value="finalizar_venta">
                    <input type="submit" value="Pagar y Finalizar Venta" style="background-color: #4CAF50; color: white; padding: 10px 15px; border: none; cursor: pointer;">
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
// Cerrar la conexión al finalizar
$conn->close();
?>
