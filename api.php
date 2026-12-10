<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

function respond($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}
function input(): array {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    return is_array($json) ? $json : $_POST;
}
function clean($v): string { return trim((string)$v); }

$action = $_GET['action'] ?? '';
$data = input();

try {
    if ($action === 'rooms') {
        $sql = "SELECT r.room_id, r.room_number, r.floor_number, rt.type_name,
                       rt.description, rt.base_price, rt.capacity
                FROM rooms r JOIN room_types rt ON rt.type_id=r.type_id
                WHERE r.room_status='Available'
                ORDER BY rt.base_price, r.room_number";
        respond(['success'=>true, 'rooms'=>$pdo->query($sql)->fetchAll()]);
    }

    if ($action === 'availability') {
        $in = clean($data['check_in'] ?? '');
        $out = clean($data['check_out'] ?? '');
        if (!$in || !$out || $out <= $in) respond(['success'=>false,'message'=>'Please select valid dates.'], 422);
        $sql = "SELECT r.room_id, r.room_number, r.floor_number, rt.type_name, rt.description,
                       rt.base_price, rt.capacity
                FROM rooms r JOIN room_types rt ON rt.type_id=r.type_id
                WHERE r.room_status='Available'
                AND NOT EXISTS (
                  SELECT 1 FROM reservations b
                  WHERE b.room_id=r.room_id
                    AND b.booking_status <> 'Cancelled'
                    AND b.check_in < :checkout
                    AND b.check_out > :checkin
                )
                ORDER BY rt.base_price, r.room_number";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':checkout'=>$out, ':checkin'=>$in]);
        respond(['success'=>true,'rooms'=>$stmt->fetchAll()]);
    }

    if ($action === 'book') {
        $name = clean($data['full_name'] ?? '');
        $email = filter_var(clean($data['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $phone = clean($data['phone'] ?? '');
        $address = clean($data['address'] ?? '');
        $roomId = (int)($data['room_id'] ?? 0);
        $in = clean($data['check_in'] ?? '');
        $out = clean($data['check_out'] ?? '');
        $guests = (int)($data['guests'] ?? 1);
        $method = clean($data['payment_method'] ?? 'Cash');

        if (!$name || !$email || !$phone || !$roomId || !$in || !$out || $out <= $in || $guests < 1) {
            respond(['success'=>false,'message'=>'Please complete all required fields with valid values.'], 422);
        }
        if (!in_array($method, ['Cash','Card','Bank Transfer','Online'], true)) {
            respond(['success'=>false,'message'=>'Invalid payment method.'], 422);
        }

        $start = new DateTime($in); $end = new DateTime($out);
        $nights = (int)$start->diff($end)->days;
        if ($nights < 1) respond(['success'=>false,'message'=>'Minimum stay is one night.'], 422);

        $pdo->beginTransaction();
        // Lock the selected room row while checking dates to reduce concurrent double bookings.
        $roomStmt = $pdo->prepare("SELECT r.room_id, rt.base_price, rt.capacity
            FROM rooms r JOIN room_types rt ON rt.type_id=r.type_id
            WHERE r.room_id=? AND r.room_status='Available' FOR UPDATE");
        $roomStmt->execute([$roomId]);
        $room = $roomStmt->fetch();
        if (!$room || $guests > (int)$room['capacity']) {
            $pdo->rollBack();
            respond(['success'=>false,'message'=>'Selected room is unavailable or guest count exceeds room capacity.'], 409);
        }
        $check = $pdo->prepare("SELECT COUNT(*) FROM reservations
            WHERE room_id=? AND booking_status <> 'Cancelled'
            AND check_in < ? AND check_out > ?");
        $check->execute([$roomId, $out, $in]);
        if ((int)$check->fetchColumn() > 0) {
            $pdo->rollBack();
            respond(['success'=>false,'message'=>'Sorry, this room has already been booked for overlapping dates. Please choose another room.'], 409);
        }

        $customerStmt = $pdo->prepare("INSERT INTO customers(full_name,email,phone,address)
            VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), phone=VALUES(phone), address=VALUES(address)");
        $customerStmt->execute([$name,$email,$phone,$address]);
        $c = $pdo->prepare("SELECT customer_id FROM customers WHERE email=?");
        $c->execute([$email]); $customerId = (int)$c->fetchColumn();

        $total = (float)$room['base_price'] * $nights;
        $code = 'HR' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        $ins = $pdo->prepare("INSERT INTO reservations
            (booking_code,customer_id,room_id,check_in,check_out,guests,total_amount,booking_status)
            VALUES(?,?,?,?,?,?,?,'Confirmed')");
        $ins->execute([$code,$customerId,$roomId,$in,$out,$guests,$total]);
        $reservationId = (int)$pdo->lastInsertId();

        $paymentStatus = ($method === 'Cash') ? 'Pending' : 'Paid';
        $pay = $pdo->prepare("INSERT INTO payments(reservation_id,amount,payment_method,payment_status)
            VALUES(?,?,?,?)");
        $pay->execute([$reservationId,$total,$method,$paymentStatus]);

        $pdo->commit();
        respond(['success'=>true,'message'=>'Reservation created successfully.',
            'booking_code'=>$code,'nights'=>$nights,'total_amount'=>number_format($total,2),
            'payment_status'=>$paymentStatus]);
    }

    if ($action === 'lookup') {
        $code = clean($_GET['code'] ?? '');
        if (!$code) respond(['success'=>false,'message'=>'Enter your booking code.'], 422);
        $stmt = $pdo->prepare("SELECT b.booking_code,b.check_in,b.check_out,b.guests,b.total_amount,b.booking_status,
            c.full_name,c.email,r.room_number,rt.type_name,p.payment_method,p.payment_status
            FROM reservations b JOIN customers c ON c.customer_id=b.customer_id
            JOIN rooms r ON r.room_id=b.room_id JOIN room_types rt ON rt.type_id=r.type_id
            LEFT JOIN payments p ON p.reservation_id=b.reservation_id
            WHERE b.booking_code=?");
        $stmt->execute([$code]);
        $booking = $stmt->fetch();
        if (!$booking) respond(['success'=>false,'message'=>'No reservation found for that booking code.'], 404);
        respond(['success'=>true,'booking'=>$booking]);
    }

    respond(['success'=>false,'message'=>'Unknown action.'], 404);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    respond(['success'=>false,'message'=>'Something went wrong: '.$e->getMessage()], 500);
}
