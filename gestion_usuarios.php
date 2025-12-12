<?php
require_once "config.php";
include 'session_auth.php'; 

// 1. REQUERIR ROL DE ADMIN
check_role('Admin'); 

$conn = get_db_connection();
$message = "";

// Lógica para AGREGAR o EDITAR usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_usuario = $_POST['nombre_usuario'];
    $rol = $_POST['rol'];
    $usuario_id = (int)$_POST['usuario_id'] ?? 0;
    
    // Si la contraseña no está vacía, se hashea
    $clave_acceso_hash = null;
    if (!empty($_POST['clave_acceso'])) {
        // En un entorno real, usarías password_hash(). 
        // Aquí solo la almacenamos sin hashear para simplificar las pruebas.
        $clave_acceso_hash = $_POST['clave_acceso']; 
    }

    if ($usuario_id === 0) {
        // --- LÓGICA DE CREACIÓN ---
        if (empty($clave_acceso_hash)) {
            $message = "<div style='color: red;'>ERROR: La contraseña es obligatoria para un nuevo usuario.</div>";
        } else {
            $sql = "INSERT INTO Usuarios (nombre_usuario, clave_acceso, rol) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $nombre_usuario, $clave_acceso_hash, $rol);
            if ($stmt->execute()) {
                $message = "<div style='color: green;'>✅ Usuario '{$nombre_usuario}' creado con éxito.</div>";
            } else {
                $message = "<div style='color: red;'>ERROR al crear usuario: " . $conn->error . "</div>";
            }
            $stmt->close();
        }

    } else {
        // --- LÓGICA DE EDICIÓN ---
        if ($clave_acceso_hash) {
            $sql = "UPDATE Usuarios SET nombre_usuario = ?, clave_acceso = ?, rol = ? WHERE usuario_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $nombre_usuario, $clave_acceso_hash, $rol, $usuario_id);
        } else {
            $sql = "UPDATE Usuarios SET nombre_usuario = ?, rol = ? WHERE usuario_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $nombre_usuario, $rol, $usuario_id);
        }

        if ($stmt->execute()) {
            $message = "<div style='color: green;'>✅ Usuario ID {$usuario_id} actualizado con éxito.</div>";
        } else {
            $message = "<div style='color: red;'>ERROR al actualizar usuario: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}

// Lógica para ELIMINAR usuario
if (isset($_GET['eliminar'])) {
    $usuario_id = (int)$_GET['eliminar'];
    
    // Verificación de seguridad: no eliminar al propio Admin
    if ($usuario_id === $_SESSION['user_id']) {
        $message = "<div style='color: red;'>ERROR: No puedes eliminar tu propia cuenta mientras está activa.</div>";
    } else {
        // En un sistema real, se debería verificar que el usuario no tenga ventas asociadas
        $sql = "DELETE FROM Usuarios WHERE usuario_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        if ($stmt->execute()) {
            $message = "<div style='color: green;'>🗑️ Usuario ID {$usuario_id} eliminado con éxito.</div>";
        } else {
            $message = "<div style='color: red;'>ERROR al eliminar: El usuario podría tener ventas registradas.</div>";
        }
        $stmt->close();
    }
}

// Obtener la lista de usuarios
$usuarios = $conn->query("SELECT usuario_id, nombre_usuario, rol FROM Usuarios ORDER BY usuario_id DESC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Usuarios | Admin</title>
</head>
<body>
    <div style="background-color: #f9f9f9; padding: 10px; border-bottom: 1px solid #eee;">
        <span>Usuario: **<?php echo htmlspecialchars($_SESSION['username']); ?> (Admin)**</span>
        <a href="inventario.php">Inventario</a> | 
        <a href="punto_venta.php">Punto de Venta</a> | 
        <a href="reporte_ventas.php">Reporte de Ventas</a> | 
        <a href="logout.php" style="color: red;">Cerrar Sesión</a>
    </div>

    <h1>Gestión de Vendedores y Administradores</h1>
    <?php echo $message; ?>

    <h2>Crear / Editar Usuario</h2>
    <form method="POST" style="border: 1px solid #ccc; padding: 15px; width: 350px;">
        <input type="hidden" name="usuario_id" id="usuario_id" value="0">
        
        <label for="nombre_usuario">Nombre de Usuario:</label><br>
        <input type="text" name="nombre_usuario" id="nombre_usuario" required><br><br>
        
        <label for="clave_acceso">Contraseña (solo si se cambia):</label><br>
        <input type="password" name="clave_acceso" id="clave_acceso"><br><br>
        
        <label for="rol">Rol:</label><br>
        <select name="rol" id="rol" required>
            <option value="Vendedor">Vendedor</option>
            <option value="Admin">Admin</option>
        </select><br><br>
        
        <button type="submit" id="submit_button">Crear Usuario</button>
    </form>

    <h2>Lista de Usuarios</h2>
    <table border="1" style="width: 600px; margin-top: 20px;">
        <thead>
            <tr>
                <th>ID</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($usuario = $usuarios->fetch_assoc()): ?>
            <tr>
                <td><?php echo $usuario['usuario_id']; ?></td>
                <td><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></td>
                <td><?php echo $usuario['rol']; ?></td>
                <td>
                    <a href="?editar=<?php echo $usuario['usuario_id']; ?>">Editar</a> | 
                    <a href="?eliminar=<?php echo $usuario['usuario_id']; ?>" onclick="return confirm('¿Está seguro de eliminar este usuario?');">Eliminar</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <script>
        // Script para cargar datos en el formulario de edición
        const urlParams = new URLSearchParams(window.location.search);
        const editId = urlParams.get('editar');
        if (editId) {
            const users = <?php echo json_encode($conn->query("SELECT usuario_id, nombre_usuario, rol FROM Usuarios")->fetch_all(MYSQLI_ASSOC)); ?>;
            const userToEdit = users.find(u => u.usuario_id == editId);

            if (userToEdit) {
                document.getElementById('usuario_id').value = userToEdit.usuario_id;
                document.getElementById('nombre_usuario').value = userToEdit.nombre_usuario;
                document.getElementById('rol').value = userToEdit.rol;
                document.getElementById('submit_button').textContent = 'Guardar Cambios';
                document.getElementById('clave_acceso').placeholder = 'Dejar vacío para no cambiar';
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
