<?php

function cineplex_is_local_test_request(): bool
{
    $hostHeader = $_SERVER['HTTP_HOST'] ?? '';
    $host = is_string($hostHeader)
        ? parse_url('http://' . $hostHeader, PHP_URL_HOST)
        : false;
    $host = is_string($host) ? strtolower(trim($host, '[]')) : '';
    $remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $isLoopback = $remoteAddress === '::1'
        || (
            filter_var($remoteAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && str_starts_with($remoteAddress, '127.')
        );

    return in_array($host, ['localhost', '127.0.0.1', '::1'], true) && $isLoopback;
}

function cineplex_checkout_prepare_order(mysqli $conexion, array $items): array
{
    if (!$items || count($items) > 100) {
        throw new InvalidArgumentException('El pedido está vacío o contiene demasiados artículos.');
    }

    $lines = [];
    $subtotalCents = 0;
    $requestedSeats = [];

    foreach ($items as $item) {
        if (!is_array($item)) {
            throw new InvalidArgumentException('Hay un artículo inválido en el pedido.');
        }

        if (($item['tipo'] ?? '') === 'Entrada') {
            $showId = filter_var($item['showtimeId'] ?? null, FILTER_VALIDATE_INT);
            $rawSeats = $item['butacas'] ?? null;
            if ($showId === false || $showId === null || $showId < 1) {
                throw new InvalidArgumentException('Una entrada no tiene una función válida. Vuelve a elegir la película y el horario.');
            }
            if (!is_array($rawSeats) || count($rawSeats) < 1 || count($rawSeats) > 8) {
                throw new InvalidArgumentException('Selecciona entre 1 y 8 butacas para cada entrada.');
            }

            $seats = array_values(array_unique(array_filter($rawSeats, static function ($seat): bool {
                return is_string($seat) && preg_match('/^[A-D](?:[1-9]|10)$/', $seat) === 1;
            })));
            if (!$seats || count($seats) !== count($rawSeats)) {
                throw new InvalidArgumentException('Una o más butacas no son válidas.');
            }

            $stmt = mysqli_prepare(
                $conexion,
                "SELECT f.id, f.pelicula_slug, f.fecha, f.hora, f.tipo, f.sala, p.nombre,
                        CASE f.tipo WHEN 'normal' THEN p.precio_normal WHEN 'vip' THEN p.precio_vip
                             ELSE p.precio_4d END AS precio, p.imagen_url
                 FROM funciones f JOIN peliculas p ON p.slug = f.pelicula_slug
                 JOIN cartelera c ON c.pelicula_slug = p.slug AND c.estado = 'activa'
                 WHERE f.id = ? AND f.estado = 'activa' AND p.estado = 'activa'
                   AND f.fecha >= CURDATE() LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'i', $showId);
            mysqli_stmt_execute($stmt);
            $show = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$show) {
                throw new InvalidArgumentException('La función seleccionada ya no está disponible.');
            }

            foreach ($seats as $seat) {
                $seatKey = $showId . ':' . $seat;
                if (isset($requestedSeats[$seatKey])) {
                    throw new InvalidArgumentException('El pedido contiene una butaca repetida.');
                }
                $requestedSeats[$seatKey] = true;

                $seatStmt = mysqli_prepare(
                    $conexion,
                    "SELECT 1 FROM boletos
                     WHERE funcion_id = ? AND asiento = ? AND estado IN ('activo', 'usado') LIMIT 1"
                );
                mysqli_stmt_bind_param($seatStmt, 'is', $showId, $seat);
                mysqli_stmt_execute($seatStmt);
                $seatResult = mysqli_stmt_get_result($seatStmt);
                $seatIsBooked = mysqli_fetch_row($seatResult) !== null;
                mysqli_stmt_close($seatStmt);
                if ($seatIsBooked) {
                    throw new InvalidArgumentException('Una de las butacas seleccionadas ya no está disponible.');
                }

                $seatStatusStmt = mysqli_prepare(
                    $conexion,
                    "SELECT s.estado AS sala_estado, a.estado AS asiento_estado
                     FROM funciones f
                     JOIN salas s ON s.nombre = f.sala
                     JOIN asientos_sala a ON a.sala_id = s.id
                     WHERE f.id = ? AND a.codigo = ? LIMIT 1"
                );
                mysqli_stmt_bind_param($seatStatusStmt, 'is', $showId, $seat);
                mysqli_stmt_execute($seatStatusStmt);
                $seatStatus = mysqli_fetch_assoc(mysqli_stmt_get_result($seatStatusStmt));
                mysqli_stmt_close($seatStatusStmt);
                if (!$seatStatus || $seatStatus['sala_estado'] !== 'activa' || $seatStatus['asiento_estado'] !== 'disponible') {
                    throw new InvalidArgumentException('Una de las butacas no existe o no está disponible.');
                }
            }

            $quantity = count($seats);
            $unitPriceCents = (int) round((float) $show['precio'] * 100);
            $lineTotalCents = $unitPriceCents * $quantity;
            $lines[] = [
                'tipo' => 'entrada',
                'pelicula_slug' => $show['pelicula_slug'],
                'nombre_pelicula' => $show['nombre'],
                'funcion_id' => (int) $show['id'],
                'fecha_funcion' => $show['fecha'],
                'hora_funcion' => $show['hora'],
                'tipo_funcion' => $show['tipo'],
                'sala' => $show['sala'],
                'imagen_url' => $show['imagen_url'],
                'cantidad' => $quantity,
                'precio_unitario' => $unitPriceCents / 100,
                'total' => $lineTotalCents / 100,
                'asientos' => $seats,
            ];
            $subtotalCents += $lineTotalCents;
            continue;
        }

        if (($item['tipo'] ?? '') !== 'Snack') {
            throw new InvalidArgumentException('Hay un artículo inválido en el pedido.');
        }

        $productId = filter_var($item['productId'] ?? null, FILTER_VALIDATE_INT);
        $productCode = $item['productCode'] ?? null;
        $hasProductId = $productId !== false && $productId !== null && $productId > 0;
        $hasProductCode = is_string($productCode)
            && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $productCode) === 1;
        $quantity = filter_var($item['cantidad'] ?? null, FILTER_VALIDATE_INT);
        if ((!$hasProductId && !$hasProductCode) || $quantity === false || $quantity === null || $quantity < 1 || $quantity > 50) {
            throw new InvalidArgumentException('Hay un producto o cantidad inválida.');
        }

        if ($hasProductId) {
            $stmt = mysqli_prepare(
                $conexion,
                'SELECT id, nombre, precio, stock FROM snacks WHERE id = ? AND activo = 1 LIMIT 1'
            );
            mysqli_stmt_bind_param($stmt, 'i', $productId);
        } else {
            $stmt = mysqli_prepare(
                $conexion,
                'SELECT id, nombre, precio, stock FROM snacks WHERE codigo = ? AND activo = 1 LIMIT 1'
            );
            mysqli_stmt_bind_param($stmt, 's', $productCode);
        }
        mysqli_stmt_execute($stmt);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$product) {
            throw new InvalidArgumentException('Un producto ya no está disponible.');
        }
        if ((int) $product['stock'] < $quantity) {
            throw new InvalidArgumentException('No hay suficientes unidades disponibles de un producto.');
        }

        $unitPriceCents = (int) round((float) $product['precio'] * 100);
        $lineTotalCents = $unitPriceCents * $quantity;
        $lines[] = [
            'tipo' => 'snack',
            'snack_id' => (int) $product['id'],
            'nombre_snack' => $product['nombre'],
            'cantidad' => $quantity,
            'precio_unitario' => $unitPriceCents / 100,
            'total' => $lineTotalCents / 100,
        ];
        $subtotalCents += $lineTotalCents;
    }

    if (!$lines) {
        throw new InvalidArgumentException('El pedido está vacío.');
    }

    $feeCents = 50;
    $totalCents = $subtotalCents + $feeCents;

    return [
        'lines' => $lines,
        'subtotal' => $subtotalCents / 100,
        'fee' => $feeCents / 100,
        'total' => $totalCents / 100,
        'total_value' => number_format($totalCents / 100, 2, '.', ''),
    ];
}

function cineplex_checkout_user_is_active(mysqli $conexion, int $userId): bool
{
    $stmt = mysqli_prepare($conexion, 'SELECT activo FROM usuarios WHERE id=? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $user !== null && (int) $user['activo'] === 1;
}

function cineplex_checkout_store_paid_order(
    mysqli $conexion,
    int $userId,
    array $preparedOrder,
    string $paypalOrderId,
    string $transactionId,
    string $paymentMethod = 'paypal'
): array {
    if (!in_array($paymentMethod, ['paypal', 'prueba_local'], true)) {
        throw new InvalidArgumentException('El método de pago no es válido.');
    }

    $code = 'CPX-' . strtoupper(bin2hex(random_bytes(6)));
    $subtotal = (float) $preparedOrder['subtotal'];
    $fee = (float) $preparedOrder['fee'];
    $total = (float) $preparedOrder['total'];
    $createdTickets = [];
    $transactionStarted = false;

    try {
        mysqli_begin_transaction($conexion);
        $transactionStarted = true;

        $functionIds = [];
        foreach ($preparedOrder['lines'] as $line) {
            if ($line['tipo'] === 'entrada') {
                $functionIds[] = (int) $line['funcion_id'];
            }
        }
        $functionIds = array_values(array_unique($functionIds));
        sort($functionIds, SORT_NUMERIC);
        foreach ($functionIds as $functionId) {
            $lockStmt = mysqli_prepare(
                $conexion,
                "SELECT f.id FROM funciones f
                 JOIN salas s ON s.nombre = f.sala AND s.estado = 'activa'
                 WHERE f.id = ? AND f.estado = 'activa' AND f.fecha >= CURDATE()
                 LIMIT 1 FOR UPDATE"
            );
            mysqli_stmt_bind_param($lockStmt, 'i', $functionId);
            mysqli_stmt_execute($lockStmt);
            $showIsAvailable = mysqli_fetch_assoc(mysqli_stmt_get_result($lockStmt)) !== null;
            mysqli_stmt_close($lockStmt);
            if (!$showIsAvailable) {
                throw new InvalidArgumentException('La función o la sala ya no está disponible.');
            }
        }

        $stmt = mysqli_prepare(
            $conexion,
            "INSERT INTO pedidos (codigo, usuario_id, metodo_pago, estado, subtotal, tarifa, total)
             VALUES (?, ?, ?, 'pagado', ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'sisddd', $code, $userId, $paymentMethod, $subtotal, $fee, $total);
        mysqli_stmt_execute($stmt);
        $orderId = (int) mysqli_insert_id($conexion);
        mysqli_stmt_close($stmt);

        foreach ($preparedOrder['lines'] as $line) {
            if ($line['tipo'] === 'entrada') {
                foreach ($line['asientos'] as $seat) {
                    $seatStmt = mysqli_prepare(
                        $conexion,
                        "SELECT 1 FROM boletos
                         WHERE funcion_id = ? AND asiento = ? AND estado IN ('activo', 'usado')
                         LIMIT 1"
                    );
                    mysqli_stmt_bind_param($seatStmt, 'is', $line['funcion_id'], $seat);
                    mysqli_stmt_execute($seatStmt);
                    $seatIsBooked = mysqli_fetch_row(mysqli_stmt_get_result($seatStmt)) !== null;
                    mysqli_stmt_close($seatStmt);
                    if ($seatIsBooked) {
                        throw new InvalidArgumentException('Una de las butacas acaba de ser ocupada; selecciona otra.');
                    }

                    $seatStatusStmt = mysqli_prepare(
                        $conexion,
                        "SELECT a.estado FROM funciones f
                         JOIN salas s ON s.nombre = f.sala
                         JOIN asientos_sala a ON a.sala_id = s.id
                         WHERE f.id = ? AND s.estado = 'activa' AND a.codigo = ?
                         LIMIT 1 FOR UPDATE"
                    );
                    mysqli_stmt_bind_param($seatStatusStmt, 'is', $line['funcion_id'], $seat);
                    mysqli_stmt_execute($seatStatusStmt);
                    $seatStatus = mysqli_fetch_assoc(mysqli_stmt_get_result($seatStatusStmt));
                    mysqli_stmt_close($seatStatusStmt);
                    if (!$seatStatus || $seatStatus['estado'] !== 'disponible') {
                        throw new InvalidArgumentException('Una de las butacas dejó de estar disponible.');
                    }
                }

                $stmt = mysqli_prepare(
                    $conexion,
                    'INSERT INTO info_pedidos_peliculas
                     (pedido_id, pelicula_slug, nombre_pelicula, funcion_id, fecha_funcion, hora_funcion,
                      tipo_funcion, sala, imagen_url, cantidad, precio_unitario, total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'ississsssidd',
                    $orderId,
                    $line['pelicula_slug'],
                    $line['nombre_pelicula'],
                    $line['funcion_id'],
                    $line['fecha_funcion'],
                    $line['hora_funcion'],
                    $line['tipo_funcion'],
                    $line['sala'],
                    $line['imagen_url'],
                    $line['cantidad'],
                    $line['precio_unitario'],
                    $line['total']
                );
                mysqli_stmt_execute($stmt);
                $movieDetailId = (int) mysqli_insert_id($conexion);
                mysqli_stmt_close($stmt);

                $pdfUrl = 'pedido_pdf.php?codigo=' . rawurlencode($code);
                foreach ($line['asientos'] as $seat) {
                    $ticketCode = 'TKT-' . strtoupper(bin2hex(random_bytes(8)));
                    $ticketStmt = mysqli_prepare(
                        $conexion,
                        "INSERT INTO boletos
                         (pedido_pelicula_id, funcion_id, asiento, codigo, estado, pdf_url)
                         VALUES (?, ?, ?, ?, 'activo', ?)"
                    );
                    mysqli_stmt_bind_param(
                        $ticketStmt,
                        'iisss',
                        $movieDetailId,
                        $line['funcion_id'],
                        $seat,
                        $ticketCode,
                        $pdfUrl
                    );
                    mysqli_stmt_execute($ticketStmt);
                    mysqli_stmt_close($ticketStmt);
                    $createdTickets[] = [
                        'funcion_id' => (int) $line['funcion_id'],
                        'asiento' => $seat,
                        'codigo' => $ticketCode,
                        'pdf_url' => $pdfUrl,
                    ];
                }
                continue;
            }

            $stmt = mysqli_prepare(
                $conexion,
                'INSERT INTO info_pedidos_snaks
                 (pedido_id, snack_id, nombre_snack, cantidad, precio_unitario, total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param(
                $stmt,
                'iisidd',
                $orderId,
                $line['snack_id'],
                $line['nombre_snack'],
                $line['cantidad'],
                $line['precio_unitario'],
                $line['total']
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $stockStmt = mysqli_prepare(
                $conexion,
                'UPDATE snacks SET stock = stock - ?
                 WHERE id = ? AND activo = 1 AND stock >= ?'
            );
            mysqli_stmt_bind_param($stockStmt, 'iii', $line['cantidad'], $line['snack_id'], $line['cantidad']);
            mysqli_stmt_execute($stockStmt);
            $stockUpdated = mysqli_stmt_affected_rows($stockStmt);
            mysqli_stmt_close($stockStmt);
            if ($stockUpdated !== 1) {
                throw new InvalidArgumentException('El inventario cambió y el producto ya no tiene unidades suficientes.');
            }
        }

        $movementType = $paymentMethod === 'paypal' ? 'pedido_paypal' : 'pedido_prueba_local';
        $paymentLabel = $paymentMethod === 'paypal' ? 'PayPal' : 'la simulación local';
        $description = 'Pedido pagado con ' . $paymentLabel . ' ' . $code;
        $movementStmt = mysqli_prepare(
            $conexion,
            "INSERT INTO movimientos (usuario_id, pedido_id, tipo, descripcion, monto)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($movementStmt, 'iissd', $userId, $orderId, $movementType, $description, $total);
        mysqli_stmt_execute($movementStmt);
        mysqli_stmt_close($movementStmt);

        $detail = json_encode(
            [
                'pedido_codigo' => $code,
                'metodo_pago' => $paymentMethod,
                'paypal_order_id' => $paymentMethod === 'paypal' ? $paypalOrderId : null,
                'referencia_transaccion' => $transactionId,
                'cantidad_entradas' => array_sum(array_map(
                    static fn(array $line): int => $line['tipo'] === 'entrada' ? (int) $line['cantidad'] : 0,
                    $preparedOrder['lines']
                )),
                'cantidad_snacks' => array_sum(array_map(
                    static fn(array $line): int => $line['tipo'] === 'snack' ? (int) $line['cantidad'] : 0,
                    $preparedOrder['lines']
                )),
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if (!is_string($detail)) {
            throw new RuntimeException('No se pudo preparar el comprobante del pago.');
        }

        $saleStmt = mysqli_prepare(
            $conexion,
            'INSERT INTO ventas (codigo_transaccion, usuario_id, metodo_pago, total_usd, detalle_compra)
             VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($saleStmt, 'sisds', $transactionId, $userId, $paymentMethod, $total, $detail);
        mysqli_stmt_execute($saleStmt);
        mysqli_stmt_close($saleStmt);

        mysqli_commit($conexion);
        $transactionStarted = false;

        return [
            'codigo' => $code,
            'estado' => 'pagado',
            'subtotal' => $subtotal,
            'tarifa' => $fee,
            'total' => $total,
            'metodo_pago' => $paymentMethod,
            'boletos' => $createdTickets,
        ];
    } catch (Throwable $e) {
        if ($transactionStarted) {
            mysqli_rollback($conexion);
        }
        throw $e;
    }
}
