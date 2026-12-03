<?php
$host = 'db';
$db   = getenv('POSTGRES_DB');
$user = getenv('POSTGRES_USER');
$pass = getenv('POSTGRES_PASSWORD');

$mensaje = "";
$tipo_msg = "ok";
$editar_item = null;

try {
    $dsn = "pgsql:host=$host;port=5432;dbname=$db;";
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $pdo->exec("CREATE TABLE IF NOT EXISTS productos_inventario (
        id SERIAL PRIMARY KEY,
        codigo VARCHAR(30) NOT NULL,
        nombre VARCHAR(120) NOT NULL,
        categoria VARCHAR(60) NOT NULL,
        cantidad INT NOT NULL DEFAULT 0,
        precio NUMERIC(10,2) NOT NULL DEFAULT 0.00,
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // CREATE
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear') {
        $stmt = $pdo->prepare("INSERT INTO productos_inventario (codigo, nombre, categoria, cantidad, precio) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            trim($_POST['codigo']),
            trim($_POST['nombre']),
            trim($_POST['categoria']),
            (int)$_POST['cantidad'],
            (float)$_POST['precio']
        ]);
        $mensaje = "Producto registrado correctamente en PostgreSQL.";
    }

    // UPDATE
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar') {
        $stmt = $pdo->prepare("UPDATE productos_inventario SET codigo = ?, nombre = ?, categoria = ?, cantidad = ?, precio = ? WHERE id = ?");
        $stmt->execute([
            trim($_POST['codigo']),
            trim($_POST['nombre']),
            trim($_POST['categoria']),
            (int)$_POST['cantidad'],
            (float)$_POST['precio'],
            (int)$_POST['id']
        ]);
        $mensaje = "Producto actualizado correctamente.";
    }

    // DELETE
    if (isset($_GET['eliminar'])) {
        $stmt = $pdo->prepare("DELETE FROM productos_inventario WHERE id = ?");
        $stmt->execute([(int)$_GET['eliminar']]);
        $mensaje = "Producto eliminado del inventario.";
    }

    // LOAD FOR EDIT
    if (isset($_GET['editar'])) {
        $stmt = $pdo->prepare("SELECT * FROM productos_inventario WHERE id = ?");
        $stmt->execute([(int)$_GET['editar']]);
        $editar_item = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // SEED INITIAL DATA IF EMPTY
    $total = $pdo->query("SELECT COUNT(*) FROM productos_inventario")->fetchColumn();
    if ($total == 0 && !isset($_GET['eliminar'])) {
        $pdo->exec("INSERT INTO productos_inventario (codigo, nombre, categoria, cantidad, precio) VALUES
            ('SRV-001', 'Servidor Dell PowerEdge R740', 'Infraestructura', 3, 45900.00),
            ('SWT-002', 'Switch Cisco Catalyst 2960', 'Redes', 8, 12500.00)");
    }

    // READ
    $productos = $pdo->query("SELECT * FROM productos_inventario ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $estado = "Conectado exitosamente a PostgreSQL ($db)";
} catch (PDOException $e) {
    $estado = "Error de conexión: " . $e->getMessage();
    $tipo_msg = "err";
    $productos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Inventario Cloud — CRUD Docker + PostgreSQL</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #0f172a; color: #f8fafc; margin: 0; padding: 30px; }
        .container { max-width: 960px; margin: auto; }
        .header { background: #1e293b; padding: 22px 26px; border-radius: 10px; border-left: 5px solid #38bdf8; margin-bottom: 20px; }
        .header h1 { margin: 0 0 8px 0; font-size: 22px; }
        .header p { margin: 4px 0; font-size: 14px; color: #cbd5e1; }
        .ok { color: #4ade80; font-weight: bold; }
        .err { color: #f87171; font-weight: bold; }
        .alert { background: #064e3b; border: 1px solid #10b981; color: #a7f3d0; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; }
        .card { background: #1e293b; padding: 22px; border-radius: 10px; margin-bottom: 20px; }
        .card h2 { margin-top: 0; font-size: 17px; color: #38bdf8; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
        input, select { width: 100%; box-sizing: border-box; padding: 9px 10px; border-radius: 6px; border: 1px solid #334155; background: #0f172a; color: #f8fafc; }
        .btn { padding: 9px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-block; font-size: 13px; }
        .btn-primary { background: #0284c7; color: #fff; }
        .btn-warn { background: #d97706; color: #fff; }
        .btn-danger { background: #dc2626; color: #fff; }
        .btn-sec { background: #475569; color: #fff; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { padding: 11px 10px; border-bottom: 1px solid #334155; text-align: left; }
        th { background: #0f172a; color: #38bdf8; }
        .actions { display: flex; gap: 6px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Sistema de Inventario Cloud — CRUD Completo</h1>
        <p><strong>Alumno:</strong> Juan Jesus Ramos Rueda (7° B) | <strong>Materia:</strong> Infraestructura de Servicios — MTI. Elías Rodríguez Rodríguez</p>
        <p><strong>Base de Datos:</strong> <span class="<?= $tipo_msg ?>"><?= htmlspecialchars($estado) ?></span> | <strong>Contenedor:</strong> <?= gethostname() ?></p>
    </div>

    <?php if ($mensaje): ?>
        <div class="alert"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2><?= $editar_item ? "Editar Producto #" . $editar_item['id'] : "Registrar Nuevo Producto (Create)" ?></h2>
        <form method="POST" action="index.php">
            <input type="hidden" name="accion" value="<?= $editar_item ? 'actualizar' : 'crear' ?>">
            <?php if ($editar_item): ?>
                <input type="hidden" name="id" value="<?= $editar_item['id'] ?>">
            <?php endif; ?>
            <div class="form-grid">
                <input type="text" name="codigo" placeholder="Código (ej. ROU-003)" required value="<?= $editar_item ? htmlspecialchars($editar_item['codigo']) : '' ?>">
                <input type="text" name="nombre" placeholder="Nombre del equipo" required value="<?= $editar_item ? htmlspecialchars($editar_item['nombre']) : '' ?>">
                <select name="categoria" required>
                    <?php
                    $cats = ['Infraestructura', 'Redes', 'Almacenamiento', 'Seguridad', 'Cómputo'];
                    foreach ($cats as $c) {
                        $sel = ($editar_item && $editar_item['categoria'] === $c) ? 'selected' : '';
                        echo "<option value=\"$c\" $sel>$c</option>";
                    }
                    ?>
                </select>
                <input type="number" name="cantidad" placeholder="Cantidad" min="0" required value="<?= $editar_item ? $editar_item['cantidad'] : '' ?>">
                <input type="number" step="0.01" name="precio" placeholder="Precio MXN" min="0" required value="<?= $editar_item ? $editar_item['precio'] : '' ?>">
            </div>
            <div style="margin-top: 14px;">
                <button type="submit" class="btn <?= $editar_item ? 'btn-warn' : 'btn-primary' ?>">
                    <?= $editar_item ? 'Guardar Cambios (Update)' : 'Agregar Producto (Create)' ?>
                </button>
                <?php if ($editar_item): ?>
                    <a href="index.php" class="btn btn-sec">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Inventario Activo en PostgreSQL (Read / Update / Delete)</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Stock</th>
                    <th>Precio</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><strong><?= htmlspecialchars($p['codigo']) ?></strong></td>
                    <td><?= htmlspecialchars($p['nombre']) ?></td>
                    <td><?= htmlspecialchars($p['categoria']) ?></td>
                    <td><?= $p['cantidad'] ?></td>
                    <td>$<?= number_format($p['precio'], 2) ?></td>
                    <td class="actions">
                        <a href="index.php?editar=<?= $p['id'] ?>" class="btn btn-warn">Editar</a>
                        <a href="index.php?eliminar=<?= $p['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar este registro?')">Eliminar</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
