<?php
include("conexion.php");
header('Content-Type: application/json; charset=utf-8');

$credito_id = $_POST['id'] ?? $_GET['id'] ?? null;
$num_operacion = trim($_POST['operacion'] ?? $_GET['operacion'] ?? '');

$credito_id = filter_var($credito_id, FILTER_VALIDATE_INT);

if (!$credito_id || $num_operacion === '') {
    echo json_encode(['status' => 'error', 'message' => 'Datos inválidos.']);
    exit;
}

mysqli_begin_transaction($conexion);

$insert_sql = "INSERT INTO pagos_cuotas (credito_id, numero_operacion, fecha_pago) VALUES (?, ?, NOW())";
$stmt = mysqli_prepare($conexion, $insert_sql);
if (!$stmt) {
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'Error de servidor: no se pudo preparar el pago.']);
    exit;
}

mysqli_stmt_bind_param($stmt, 'is', $credito_id, $num_operacion);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'Error al registrar el pago: ' . mysqli_error($conexion)]);
    exit;
}

mysqli_stmt_close($stmt);

$update_sql = "UPDATE creditos SET fecha_pago = DATE_ADD(fecha_pago, INTERVAL 30 DAY), cuotas_restantes = cuotas_restantes - 1 WHERE id = ?";
$stmt = mysqli_prepare($conexion, $update_sql);
if (!$stmt) {
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'Error de servidor: no se pudo preparar la actualización de crédito.']);
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $credito_id);
if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) === 0) {
    mysqli_stmt_close($stmt);
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar el crédito o el crédito no existe.']);
    exit;
}

mysqli_stmt_close($stmt);
mysqli_commit($conexion);

echo json_encode(['status' => 'success']);
exit;
?>
