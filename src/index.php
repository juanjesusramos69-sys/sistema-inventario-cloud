<?php
$host = 'db';$db   = getenv('POSTGRES_DB');
$user = getenv('POSTGRES_USER');$pass = getenv('POSTGRES_PASSWORD');

try {
    $dsn = "pgsql:host=$host;port=5432;dbname=$db;";
    $pdo = new PDO($dsn,$user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);$pdo->exec("CREATE TABLE IF NOT EXISTS registros_servicio (
        id SERIAL PRIMARY KEY,
        descripcion VARCHAR(120) NOT NULL,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $count =$pdo->query("SELECT COUNT(*) FROM registros_servicio")->fetchColumn();
    if ($count == 0) {$pdo->exec("INSERT INTO registros_servicio (descripcion) VALUES ('Despliegue inicial verificado con Docker Compose')");
    }
    $rows =$pdo->query("SELECT * FROM registros_servicio ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $estado = "Conectado exitosamente a PostgreSQL ($db)";
} catch (PDOException $e) {$estado = "Error de conexión: " . $e->getMessage();$rows = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Infraestructura de Servicios - Proyecto Final</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: #f8fafc; padding: 40px; }
        .card { max-width: 720px; margin: auto; background: #1e293b; padding: 28px; border-radius: 10px; border-left: 5px solid #38bdf8; }
        .ok { color: #4ade80; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 10px; border-bottom: 1px solid #334155; text-align: left; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Servicio Web Desplegado con Docker</h1>
        <p><strong>Alumno:</strong> Juan Jesus Ramos Rueda (7° B)</p>
        <p><strong>Materia:</strong> Infraestructura de Servicios — MTI. Elías Rodríguez Rodríguez</p>
        <p><strong>Estado de Base de Datos:</strong> <span class="ok"><?= htmlspecialchars($estado) ?></span></p>
        <p><strong>Contenedor activo:</strong> <?= gethostname() ?></p>
        <table>
            <tr><th>ID</th><th>Evento registrado</th><th>Fecha UTC</th></tr>
            <?php foreach ($rows as$r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><?= htmlspecialchars($r['descripcion']) ?></td>
                <td><?= $r['fecha'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>
