<?php
include("conexion.php");
header('Content-Type: application/json; charset=utf-8');

$pago_id = $_POST['pago_id'] ?? $_GET['pago_id'] ?? null;
$pago_id = filter_var($pago_id, FILTER_VALIDATE_INT);

if (!$pago_id) {
    echo json_encode(['status' => 'error', 'message' => 'ID de pago inválido.']);
    exit;
}

mysqli_begin_transaction($conexion);

$buscar_credito = "SELECT credito_id FROM pagos_cuotas WHERE id = ?";
$stmt = mysqli_prepare($conexion, $buscar_credito);
if (!$stmt) {
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'Error de servidor: no se pudo preparar la consulta.']);
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $pago_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $credito_id);

if (!mysqli_stmt_fetch($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'Pago no encontrado.']);
    exit;
}

mysqli_stmt_close($stmt);

$sql_delete = "DELETE FROM pagos_cuotas WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql_delete);
if (!$stmt) {
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'Error de servidor: no se pudo preparar la eliminación.']);
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $pago_id);
if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) === 0) {
    mysqli_stmt_close($stmt);
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'No se pudo eliminar el registro de pago.']);
    exit;
}

mysqli_stmt_close($stmt);

$sql_update = "UPDATE creditos SET fecha_pago = DATE_SUB(fecha_pago, INTERVAL 30 DAY), cuotas_restantes = cuotas_restantes + 1 WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql_update);
if (!$stmt) {
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'Error de servidor: no se pudo preparar la actualización del crédito.']);
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $credito_id);
if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) === 0) {
    mysqli_stmt_close($stmt);
    mysqli_rollback($conexion);
    echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar el crédito después de la reversión.']);
    exit;
}

mysqli_stmt_close($stmt);
mysqli_commit($conexion);

echo json_encode(['status' => 'success']);
exit;
?>