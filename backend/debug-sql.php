<?php
require_once 'config/database.php';

$db = DatabaseConfig::getInstance();

// Simular parámetros de búsqueda
$busqueda = 'ofertas';
$categoria = '';
$pagina = 1;
$limite = 12;
$offset = 0;

// Construir SQL
$where = "WHERE activo = 1";
$params = [];

if (!empty($busqueda)) {
    $where .= " AND (titulo LIKE :busqueda OR autor LIKE :busqueda)";
    $params[':busqueda'] = '%' . $busqueda . '%';
}

$sql = "SELECT COUNT(*) as total FROM productos $where";
echo "SQL COUNT: $sql<br>";

$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    echo "Binding $key = $value<br>";
    $stmt->bindValue($key, $value);
}

$stmt->execute();
$total = $stmt->fetch()['total'];

echo "Total: $total<br>";

// Probar consulta con datos
$sqlData = "SELECT id, titulo FROM productos $where LIMIT 5";
echo "<br>SQL DATA: $sqlData<br>";

$stmtData = $db->prepare($sqlData);
foreach ($params as $key => $value) {
    $stmtData->bindValue($key, $value);
}

$stmtData->execute();
$resultados = $stmtData->fetchAll(PDO::FETCH_ASSOC);

echo "<pre>" . print_r($resultados, true) . "</pre>";
?>
