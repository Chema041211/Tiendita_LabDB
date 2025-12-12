<?php
require_once "config.php";
include 'session_auth.php'; 

// 1. REQUERIR LOGIN: Solo se necesita estar logueado para ver los reportes
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$conn = get_db_connection();
$ROL = $_SESSION['user_rol'];
$current_user_id = $_SESSION['user_id'];
$message = "";

// Lógica de filtrado
$filter_user_id = (isset($_GET['vendedor']) && $ROL === 'Admin') ? (int)$_GET['vendedor'] : 0;

// Consulta SQL principal: Une Ventas con Usuarios para obtener el nombre del vendedor
$sql_reporte = "
    SELECT 
        v.venta_id, 
        v.fecha, 
        v.total, 
        u.nombre_usuario AS vendedor_nombre
    FROM Ventas v
    JOIN Usuarios u ON v.usuario_id = u.usuario_id
";

$where_clauses = [];
$params = [];
$types = "";

// 2. FILTRADO: Si no es Admin, solo puede ver sus propias ventas
if ($ROL !== 'Admin') {
    $where_clauses[] = "v.usuario_id = ?";
    $params[] = $current_user_id;
    $types .= "i";
} elseif ($filter_user_id > 0) {
    // Si es Admin y filtró por un vendedor específico
    $where_clauses[] = "v.usuario_id = ?";
    $params[] = $filter_user_id;
    $types .= "i";
}

// Aplicar filtros si existen
if (!empty($where_clauses)) {
    $sql_reporte .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql_reporte .= " ORDER BY v.fecha DESC";

// Ejecutar la consulta
if (!empty($params)) {
    $stmt = $conn->prepare($sql_reporte);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $resultado_ventas = $stmt->get_result();
    $stmt->close();
} else {
    $resultado_ventas = $conn->query($sql_reporte);
}

// Obtener lista de vendedores para el filtro (solo si es Admin)
if ($ROL === 'Admin') {
    $vendedores_sql = "SELECT usuario_id, nombre_usuario FROM Usuarios ORDER BY nombre_usuario";
    $resultado_vendedores = $conn->query($vendedores_sql);
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Ventas | Tiendita POS</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { border-bottom: 2px solid #eee; padding-bottom: 5px; }
        .ventas-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .ventas-table th, .ventas-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .ventas-table th { background-color: #f2f2f2; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; background-color: #f9f9f9; padding: 10px 20px; border-bottom: 1px solid #eee; margin-bottom: 20px; }
        .nav-links a { margin-left: 15px; text-decoration: none; color: #007bff; }
        .filter-form { margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; display: inline-block; }
    </style>
</head>
<body>

    <div class="header-bar">
        <h1>📊 Reporte de Ventas</h1>
        <div class="nav-links">
            <span>Usuario: **<?php echo htmlspecialchars($_SESSION['username']); ?> (<?php echo $ROL; ?>)**</span>
            <a href="punto_venta.php">Punto de Venta</a>
            <?php if ($ROL === 'Admin'): ?>
                <a href="inventario.php">Inventario</a>
                <a href="gestion_usuarios.php">Gestión de Usuarios</a>
            <?php endif; ?>
            <a href="logout.php" style="color: red;">Cerrar Sesión</a>
        </div>
    </div>

    <?php if ($ROL === 'Admin'): ?>
        <h2>Filtro por Vendedor</h2>
        <form method="GET" class="filter-form">
            <label for="vendedor">Seleccionar Vendedor:</label>
            <select name="vendedor" id="vendedor">
                <option value="0">--- Todos los Vendedores ---</option>
                <?php while ($vendedor = $resultado_vendedores->fetch_assoc()): ?>
                    <option value="<?php echo $vendedor['usuario_id']; ?>"
                        <?php echo ($vendedor['usuario_id'] == $filter_user_id) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($vendedor['nombre_usuario']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Filtrar</button>
        </form>
        <hr>
    <?php endif; ?>

    <h2>Ventas Realizadas <?php echo ($ROL !== 'Admin' ? '(Mis Ventas)' : ''); ?></h2>

    <?php if ($resultado_ventas->num_rows > 0): ?>
        <table class="ventas-table">
            <thead>
                <tr>
                    <th>ID Venta</th>
                    <th>Vendedor</th>
                    <th>Fecha</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $gran_total = 0;
                while ($venta = $resultado_ventas->fetch_assoc()): 
                    $gran_total += $venta['total'];
                ?>
                <tr>
                    <td><?php echo $venta['venta_id']; ?></td>
                    <td><?php echo htmlspecialchars($venta['vendedor_nombre']); ?></td>
                    <td><?php echo date('d/m/Y H:i:s', strtotime($venta['fecha'])); ?></td>
                    <td>$<?php echo number_format($venta['total'], 2); ?></td>
                </tr>
                <?php endwhile; ?>
                <tr>
                    <td colspan="3" style="text-align: right; font-weight: bold;">GRAN TOTAL:</td>
                    <td style="font-weight: bold;">$<?php echo number_format($gran_total, 2); ?></td>
                </tr>
            </tbody>
        </table>
    <?php else: ?>
        <p>No se encontraron ventas registradas para este criterio.</p>
    <?php endif; ?>

</body>
</html>
<?php
// Cerrar la conexión
$conn->close();
?>
