<?php
include("conexion.php");

// Traemos los créditos pendientes haciendo un INNER JOIN con clientes para traer su nombre y nivel permanente
$query = "SELECT c.id AS credito_id, cl.nombre AS cliente, cl.nivel, cl.cuotas_totales_pagadas, c.monto, c.fecha_pago, c.cuotas_restantes,
            (SELECT MAX(p.id) FROM pagos_cuotas p WHERE p.credito_id = c.id) AS ultimo_pago_id
          FROM creditos c
          INNER JOIN clientes cl ON c.cliente_id = cl.id
          WHERE c.estado = 'Pendiente'
          ORDER BY c.fecha_pago ASC";
          
$resultado = mysqli_query($conexion, $query);

$columna_roja = [];
$columna_amarilla = [];
$columna_verde = [];

// Definimos los topes máximos oficiales por nivel
$limites_credito = [
    1 => 350.00,  // Nivel 1: Bronce (Tope de $350)
    2 => 750.00,  // Nivel 2: Plata  (Tope de $750)
    3 => 1500.00  // Nivel 3: Oro    (Tope de $1500)
];

while ($cli = mysqli_fetch_assoc($resultado)) {
    // Calcular días restantes
    $fecha_actual = new DateTime();
    $fecha_pago_cliente = new DateTime($cli["fecha_pago"]);
    $intervalo = $fecha_actual->diff($fecha_pago_cliente);
    $dias_restantes = (int)$intervalo->format("%r%a");

    // Inyectamos el cálculo de días dentro del mismo arreglo
    $cli['dias_restantes'] = $dias_restantes;

    // Clasificación en las columnas
    if ($dias_restantes <= 0) {
        $columna_roja[] = $cli;
    } elseif ($dias_restantes <= 3) {
        $columna_amarilla[] = $cli;
    } else {
        $columna_verde[] = $cli;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Cobros Avanzado</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; margin: 0; padding: 20px; }
        h1 { text-align: center; color: #2c3e50; margin-bottom: 5px; }
        .fecha-hoy { text-align: center; color: #7f8c8d; font-size: 1.1em; margin-bottom: 30px; }
        
        .tablero-cobros { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; max-width: 1200px; margin: 0 auto; align-items: start; }
        .columna { background-color: #e2e8f0; border-radius: 10px; padding: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .columna h2 { text-align: center; margin-top: 0; padding-bottom: 10px; border-bottom: 2px solid; font-size: 1.1em; }
        
        .titulo-rojo { color: #c0392b; border-color: #e74c3c; }
        .titulo-amarillo { color: #d35400; border-color: #f39c12; }
        .titulo-verde { color: #27ae60; border-color: #2ecc71; }
        
        .tarjeta-borde-rojo, .tarjeta-borde-amarillo, .tarjeta-borde-verde {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fff;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .tarjeta-borde-rojo { border-left: 5px solid #e74c3c; }
        .tarjeta-borde-amarillo { border-left: 5px solid #f39c12; }
        .tarjeta-borde-verde { border-left: 5px solid #2ecc71; }
        
        .tarjeta-borde-rojo:hover, .tarjeta-borde-amarillo:hover, .tarjeta-borde-verde:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        .tarjeta-datos { width: 65%; }
        .tarjeta-visual {
            width: 30%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-left: 1px solid #f0f2f5;
            padding-left: 10px;
        }

        .medalla-icono { font-size: 2.2rem; margin-bottom: 4px; }
        .medalla-bronce { color: #cd7f32; }
        .medalla-plata { color: #bdc3c7; }
        .medalla-oro { color: #f1c40f; }

        .texto-credito-info { font-size: 0.8rem; color: #7f8c8d; margin-top: 5px; font-weight: 600; }
        .tarjeta-datos h3 { margin: 0 0 10px 0; color: #2c3e50; font-size: 1.1em; }
        .tarjeta-datos p { margin: 6px 0; font-size: 0.95em; color: #555; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 0.8em; font-weight: bold; color: white; }
        
        .alerta-texto { font-weight: bold; font-size: 0.9em; }
        .txt-rojo { color: #e74c3c; }
        .txt-amarillo { color: #d35400; }
        .txt-verde { color: #27ae60; }

        .boton-pago { display: block; text-align: center; background-color: #34495e; color: white; padding: 6px; 
                      text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 12px; font-size: 0.9em; transition: 0.2s; }
        .boton-pago:hover { background-color: #2c3e50; }
    </style>
</head>
<body>

    <h1>Panel de Control de Cobros</h1>
    <div class="fecha-hoy">Fecha de operación: <?php echo date('d-m-Y'); ?></div>

    <div class="tablero-cobros">

        <div class="columna">
            <h2 class="titulo-rojo">Urgentes / Vencidos (<?php echo count($columna_roja); ?>)</h2>
            <?php foreach ($columna_roja as $cli) { ?>
                <div class="tarjeta-borde-rojo">
                    <div class="tarjeta-datos">
                        <h3><?php echo htmlspecialchars($cli['cliente']); ?></h3>
                        <?php 
                            $nivel = $cli['nivel'];
                            $limite_maximo = isset($limites_credito[$nivel]) ? $limites_credito[$nivel] : 350.00;
                            $deuda_total = $cli['monto'];
                            if ($deuda_total > $limite_maximo) $deuda_total = $limite_maximo;
                            $credito_disponible = $limite_maximo - $deuda_total;
                        ?>
                        <p><strong>Monto total:</strong> $<?php echo number_format($cli['monto'], 2); ?></p>
                        <p><strong>Cuotas restantes:</strong> <?php echo $cli['cuotas_restantes']; ?></p>
                        <p class="alerta-texto txt-rojo">
                            <?php echo ($cli['dias_restantes'] == 0) ? "¡Vence hoy mismo!" : "Vencido hace " . abs($cli['dias_restantes']) . " día(s)."; ?>
                        </p>
                        
                        <a class="boton-pago" href="#" data-id="<?php echo $cli['credito_id']; ?>">Registrar Cuota</a>
                        <?php if (!empty($cli['ultimo_pago_id'])): ?>
                            <a class="boton-pago boton-reversa" href="#" data-pago-id="<?php echo $cli['ultimo_pago_id']; ?>" style="background-color: #c0392b; margin-top: 5px;">Eliminar Última Cuota</a>
                        <?php endif; ?>
                    </div>
                    <div class="tarjeta-visual">
                        <?php if ($nivel == 1): ?>
                            <i class="fa-solid fa-award medalla-icono medalla-bronce"></i>
                            <span class="badge" style="background-color: #cd7f32; padding: 2px 8px;">Bronce</span>
                        <?php elseif ($nivel == 2): ?>
                            <i class="fa-solid fa-award medalla-icono medalla-plata"></i>
                            <span class="badge" style="background-color: #95a5a6; padding: 2px 8px;">Plata</span>
                        <?php else: ?>
                            <i class="fa-solid fa-award medalla-icono medalla-oro"></i>
                            <span class="badge" style="background-color: #f1c40f; padding: 2px 8px;">Oro</span>
                        <?php endif; ?>
                        <div class="texto-credito-info">
                            <div style="color: #27ae60; font-weight: bold;">Disp: $<?php echo number_format($credito_disponible, 0); ?></div>
                            <div style="font-size: 0.7rem; color: #95a5a6;">Lím: $<?php echo number_format($limite_maximo, 0); ?></div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="columna">
            <h2 class="titulo-amarillo">Próximos 1-3 Días (<?php echo count($columna_amarilla); ?>)</h2>
            <?php foreach ($columna_amarilla as $cli) { ?>
                <div class="tarjeta-borde-amarillo">
                    <div class="tarjeta-datos">
                        <h3><?php echo htmlspecialchars($cli['cliente']); ?></h3>
                        <?php 
                            $nivel = $cli['nivel'];
                            $limite_maximo = isset($limites_credito[$nivel]) ? $limites_credito[$nivel] : 350.00;
                            $deuda_total = $cli['monto'];
                            if ($deuda_total > $limite_maximo) $deuda_total = $limite_maximo;
                            $credito_disponible = $limite_maximo - $deuda_total;
                        ?>
                        <p><strong>Monto total:</strong> $<?php echo number_format($cli['monto'], 2); ?></p>
                        <p><strong>Cuotas restantes:</strong> <?php echo $cli['cuotas_restantes']; ?></p>
                        <p class="alerta-texto txt-amarillo">Falta <?php echo $cli['dias_restantes']; ?> día(s) para cobrar.</p>
                        
                        <a class="boton-pago" href="#" data-id="<?php echo $cli['credito_id']; ?>">Registrar Cuota</a>
                        <?php if (!empty($cli['ultimo_pago_id'])): ?>
                            <a class="boton-pago boton-reversa" href="#" data-pago-id="<?php echo $cli['ultimo_pago_id']; ?>" style="background-color: #c0392b; margin-top: 5px;">Eliminar Última Cuota</a>
                        <?php endif; ?>
                    </div>
                    <div class="tarjeta-visual">
                        <?php if ($nivel == 1): ?>
                            <i class="fa-solid fa-award medalla-icono medalla-bronce"></i>
                            <span class="badge" style="background-color: #cd7f32; padding: 2px 8px;">Bronce</span>
                        <?php elseif ($nivel == 2): ?>
                            <i class="fa-solid fa-award medalla-icono medalla-plata"></i>
                            <span class="badge" style="background-color: #95a5a6; padding: 2px 8px;">Plata</span>
                        <?php else: ?>
                            <i class="fa-solid fa-award medalla-icono medalla-oro"></i>
                            <span class="badge" style="background-color: #f1c40f; padding: 2px 8px;">Oro</span>
                        <?php endif; ?>
                        <div class="texto-credito-info">
                            <div style="color: #27ae60; font-weight: bold;">Disp: $<?php echo number_format($credito_disponible, 0); ?></div>
                            <div style="font-size: 0.7rem; color: #95a5a6;">Lím: $<?php echo number_format($limite_maximo, 0); ?></div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="columna">
            <h2 class="titulo-verde">Al Día / Tiempo a Favor (<?php echo count($columna_verde); ?>)</h2>
            <?php foreach ($columna_verde as $cli) { ?>
                <div class="tarjeta-borde-verde">
                    <div class="tarjeta-datos">
                        <h3><?php echo htmlspecialchars($cli['cliente']); ?></h3>
                        <?php 
                            $nivel = $cli['nivel'];
                            $limite_maximo = isset($limites_credito[$nivel]) ? $limites_credito[$nivel] : 350.00;
                            $deuda_total = $cli['monto'];
                            if ($deuda_total > $limite_maximo) $deuda_total = $limite_maximo;
                            $credito_disponible = $limite_maximo - $deuda_total;
                        ?>
                        <p><strong>Monto total:</strong> $<?php echo number_format($cli['monto'], 2); ?></p>
                        <p><strong>Cuotas restantes:</strong> <?php echo $cli['cuotas_restantes']; ?></p>
                        <p class="alerta-texto txt-verde">Faltan <?php echo $cli['dias_restantes']; ?> días para el cobro.</p>
                        
                        <a class="boton-pago" href="#" data-id="<?php echo $cli['credito_id']; ?>">Registrar Cuota</a>
                        <?php if (!empty($cli['ultimo_pago_id'])): ?>
                            <a class="boton-pago boton-reversa" href="#" data-pago-id="<?php echo $cli['ultimo_pago_id']; ?>" style="background-color: #c0392b; margin-top: 5px;">Eliminar Última Cuota</a>
                        <?php endif; ?>
                    </div>
                    <div class="tarjeta-visual">
                        <?php if ($nivel == 1): ?>
                            <i class="fa-solid fa-award medalla-icono medalla-bronce"></i>
                            <span class="badge" style="background-color: #cd7f32; padding: 2px 8px;">Bronce</span>
                        <?php elseif ($nivel == 2): ?>
                            <i class="fa-solid fa-award medalla-icono medalla-plata"></i>
                            <span class="badge" style="background-color: #95a5a6; padding: 2px 8px;">Plata</span>
                        <?php else: ?>
                            <i class="fa-solid fa-award medalla-icono medalla-oro"></i>
                            <span class="badge" style="background-color: #f1c40f; padding: 2px 8px;">Oro</span>
                        <?php endif; ?>
                        <div class="texto-credito-info">
                            <div style="color: #27ae60; font-weight: bold;">Disp: $<?php echo number_format($credito_disponible, 0); ?></div>
                            <div style="font-size: 0.7rem; color: #95a5a6;">Lím: $<?php echo number_format($limite_maximo, 0); ?></div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

    </div> <div id="miModalPago" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 9999;">
        <div style="background: white; padding: 25px; border-radius: 8px; width: 90%; max-width: 400px; box-shadow: 0px 4px 15px rgba(0,0,0,0.3);">
            <h3 style="margin-top: 0; color: #2c3e50; font-size: 1.3em; margin-bottom: 15px;">Registrar Cuota</h3>
            <input type="hidden" id="modalCreditoId">
            <div style="margin-bottom: 20px;">
                <label for="modalnumoperacion" style="display: block; font-weight: bold; margin-bottom: 8px; color: #555;">Número de Operación:</label>
                <input type="text" id="modalnumoperacion" placeholder="Digite el número de transacción" style="width: 100%; padding: 10px; border: 1px solid #bdc3c7; border-radius: 4px; box-sizing: border-box; font-size: 1em;">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button onclick="cerrarModal()" style="background: #95a5a6; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">Cancelar</button>
                <button onclick="procesarPagoAsincrono()" style="background: #27ae60; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; font-weight: bold;">Confirmar Pago</button>
            </div>
        </div>
    </div>

<script>
window.abrirModal = function(id) {
    const modalId = document.getElementById('modalCreditoId');
    const modalOperacion = document.getElementById('modalnumoperacion'); 
    const miModal = document.getElementById('miModalPago');

    if (modalId && modalOperacion && miModal) {
        modalId.value = id;
        modalOperacion.value = '';
        miModal.style.display = 'flex';
        modalOperacion.focus();
    }
};

window.cerrarModal = function() {
    const miModal = document.getElementById('miModalPago');
    if (miModal) miModal.style.display = 'none';
};

function procesarPagoAsincrono() {
    const id = document.getElementById('modalCreditoId').value;
    const operacion = document.getElementById('modalnumoperacion').value.trim();

    if (operacion === '') {
        alert('Por favor, digite un número de operación válido.');
        return; 
    }

    fetch('marcar_pagado.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: `id=${encodeURIComponent(id)}&operacion=${encodeURIComponent(operacion)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            cerrarModal();
            window.location.reload();
        } else {
            alert('Hubo un inconveniente al procesar el cobro: ' + (data.message || 'error desconocido'));
        }
    })
    .catch(error => {
        alert('Error de conexión al procesar el pago.');
    });
}

document.addEventListener('click', function(e) {
    const botonReversa = e.target.closest('.boton-reversa');
    if (botonReversa) {
        e.preventDefault();
        const pagoId = botonReversa.getAttribute('data-pago-id');
        if (pagoId && confirm('¿Está seguro de que desea eliminar el último pago registrado?')) {
            eliminarUltimaCuota(pagoId);
        }
        return;
    }

    const botonPago = e.target.closest('.boton-pago');
    if (!botonPago) return;
    
    e.preventDefault();
    const creditoId = botonPago.getAttribute('data-id');
    if (creditoId) abrirModal(creditoId);
});

function eliminarUltimaCuota(pagoId) {
    fetch('reversar_pagado.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: `pago_id=${encodeURIComponent(pagoId)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert('Cuota eliminada correctamente.');
            window.location.reload();
        } else {
            alert('Error: ' + (data.message || 'No se pudo eliminar.'));
        }
    })
    .catch(error => {
        alert('Error de conexión al intentar eliminar la cuota.');
    });
}
</script>
</body>
</html>