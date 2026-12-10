<?php
require_once __DIR__ . '/db.php';
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$error = '';
if (isset($_POST['login'])) {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username=?");
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($_POST['password'] ?? '', $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        header('Location: admin.php'); exit;
    }
    $error = 'Incorrect username or password.';
}
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
    session_regenerate_id(true);
    header('Location: admin.php'); exit;
}
$loggedIn = isset($_SESSION['admin_id']);
if ($loggedIn && isset($_POST['update_status'])) {
    $id = (int)$_POST['reservation_id'];
    $status = $_POST['booking_status'];
    if (in_array($status, ['Confirmed','Cancelled','Checked-in','Completed'], true)) {
        $stmt = $pdo->prepare("UPDATE reservations SET booking_status=? WHERE reservation_id=?");
        $stmt->execute([$status,$id]);
    }
    header('Location: admin.php'); exit;
}
if ($loggedIn && isset($_POST['add_room'])) {
    $stmt = $pdo->prepare("INSERT INTO rooms(room_number,type_id,floor_number,room_status) VALUES(?,?,?,'Available')");
    try { $stmt->execute([trim($_POST['room_number']), (int)$_POST['type_id'], (int)$_POST['floor_number']]); }
    catch (Throwable $e) { $error = 'Could not add room. Check that the room number is unique.'; }
}
if ($loggedIn && isset($_POST['add_payment'])) {
    $stmt = $pdo->prepare("INSERT INTO payments(reservation_id,amount,payment_method,payment_status) VALUES(?,?,?,'Paid')");
    try { $stmt->execute([(int)$_POST['reservation_id'], (float)$_POST['amount'], $_POST['payment_method']]); }
    catch (Throwable $e) { $error = 'Could not record payment.'; }
}
if (!$loggedIn):
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login | Grand Haven</title><link rel="stylesheet" href="style.css"></head>
<body class="admin-login-page"><div class="login-card"><a class="brand" href="index.php"><span class="brand-mark">GH</span><span>GRAND HAVEN<small>HOTEL ADMINISTRATION</small></span></a><p class="eyebrow">SECURE ACCESS</p><h1>Administrator login</h1><p class="muted">Sign in to manage hotel operations.</p>
<?php if ($error): ?><div class="message error"><?=h($error)?></div><?php endif; ?>
<form method="post" class="login-form"><label>Username<input name="username" required value="admin"></label><label>Password<input name="password" type="password" required placeholder="Enter password"></label><button class="btn btn-dark" name="login" value="1">Sign in →</button></form><p class="login-hint">Demo login: <b>admin</b> / <b>admin123</b></p><a class="back-link" href="index.php">← Back to hotel website</a></div></body></html>
<?php exit; endif;
$stats = [
 'rooms'=>(int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn(),
 'customers'=>(int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn(),
 'bookings'=>(int)$pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn(),
 'revenue'=>(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='Paid'")->fetchColumn()
];
$bookings = $pdo->query("SELECT b.reservation_id,b.booking_code,c.full_name,r.room_number,rt.type_name,b.check_in,b.check_out,b.total_amount,b.booking_status
 FROM reservations b JOIN customers c ON c.customer_id=b.customer_id JOIN rooms r ON r.room_id=b.room_id
 JOIN room_types rt ON rt.type_id=r.type_id ORDER BY b.created_at DESC")->fetchAll();
$rooms = $pdo->query("SELECT r.room_number,rt.type_name,r.floor_number,r.room_status FROM rooms r JOIN room_types rt ON rt.type_id=r.type_id ORDER BY r.room_number")->fetchAll();
$types = $pdo->query("SELECT type_id,type_name FROM room_types ORDER BY base_price")->fetchAll();
$payments = $pdo->query("SELECT p.payment_id,b.booking_code,c.full_name,p.amount,p.payment_method,p.payment_status,p.payment_date
 FROM payments p JOIN reservations b ON b.reservation_id=p.reservation_id JOIN customers c ON c.customer_id=b.customer_id ORDER BY p.payment_date DESC")->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Dashboard | Grand Haven</title><link rel="stylesheet" href="style.css"></head>
<body class="dashboard-page"><header class="dash-top"><a class="brand" href="index.php"><span class="brand-mark">GH</span><span>GRAND HAVEN<small>ADMINISTRATION</small></span></a><div>Welcome, <?=h($_SESSION['admin_name'])?> <a class="logout" href="admin.php?logout=1">Log out ↗</a></div></header>
<main class="dash-wrap"><div class="dash-heading"><div><p class="eyebrow">HOTEL OPERATIONS</p><h1>Admin dashboard</h1><p class="muted">Manage reservations, rooms and payment records.</p></div><a class="btn btn-gold" href="index.php">View website ↗</a></div>
<?php if ($error): ?><div class="message error"><?=h($error)?></div><?php endif; ?>
<div class="stats-grid"><div class="stat-card"><span>Total rooms</span><b><?=number_format($stats['rooms'])?></b></div><div class="stat-card"><span>Customers</span><b><?=number_format($stats['customers'])?></b></div><div class="stat-card"><span>Reservations</span><b><?=number_format($stats['bookings'])?></b></div><div class="stat-card"><span>Paid revenue</span><b>Rs <?=number_format($stats['revenue'],0)?></b></div></div>
<section class="dash-panel"><div class="panel-heading"><div><p class="eyebrow">BOOKING RECORDS</p><h2>Reservations</h2></div><span class="count-tag"><?=count($bookings)?> records</span></div><div class="table-scroll"><table><thead><tr><th>Booking code</th><th>Customer</th><th>Room</th><th>Stay</th><th>Total</th><th>Status</th><th>Update</th></tr></thead><tbody>
<?php foreach($bookings as $b): ?><tr><td><b><?=h($b['booking_code'])?></b></td><td><?=h($b['full_name'])?></td><td><?=h($b['room_number'])?> · <?=h($b['type_name'])?></td><td><?=h($b['check_in'])?> → <?=h($b['check_out'])?></td><td>Rs <?=number_format((float)$b['total_amount'],0)?></td><td><span class="status"><?=h($b['booking_status'])?></span></td><td><form method="post" class="inline-form"><input type="hidden" name="reservation_id" value="<?=$b['reservation_id']?>"><select name="booking_status"><?php foreach(['Confirmed','Cancelled','Checked-in','Completed'] as $s): ?><option <?=$s===$b['booking_status']?'selected':''?>><?=$s?></option><?php endforeach; ?></select><button name="update_status" value="1" class="mini-btn">Save</button></form></td></tr><?php endforeach; ?>
<?php if (!$bookings): ?><tr><td colspan="7">No reservations yet.</td></tr><?php endif; ?></tbody></table></div></section>
<div class="dash-two">
<section class="dash-panel"><div class="panel-heading"><div><p class="eyebrow">INVENTORY</p><h2>Rooms</h2></div></div><div class="table-scroll"><table><thead><tr><th>Room</th><th>Type</th><th>Floor</th><th>Status</th></tr></thead><tbody><?php foreach($rooms as $r): ?><tr><td><?=h($r['room_number'])?></td><td><?=h($r['type_name'])?></td><td><?=h($r['floor_number'])?></td><td><?=h($r['room_status'])?></td></tr><?php endforeach; ?></tbody></table></div>
<h3 class="subform-title">Add a room</h3><form method="post" class="add-room-form"><input name="room_number" placeholder="Room no." required><select name="type_id"><?php foreach($types as $t): ?><option value="<?=$t['type_id']?>"><?=h($t['type_name'])?></option><?php endforeach; ?></select><input name="floor_number" type="number" min="1" value="1" required><button class="mini-btn" name="add_room" value="1">Add room</button></form></section>
<section class="dash-panel"><div class="panel-heading"><div><p class="eyebrow">TRANSACTIONS</p><h2>Payments</h2></div></div><div class="table-scroll"><table><thead><tr><th>Booking</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead><tbody><?php foreach($payments as $p): ?><tr><td><?=h($p['booking_code'])?></td><td>Rs <?=number_format((float)$p['amount'],0)?></td><td><?=h($p['payment_method'])?></td><td><?=h($p['payment_status'])?></td></tr><?php endforeach; ?></tbody></table></div>
<h3 class="subform-title">Record additional payment</h3><form method="post" class="payment-form"><select name="reservation_id" required><option value="">Select booking</option><?php foreach($bookings as $b): ?><option value="<?=$b['reservation_id']?>"><?=h($b['booking_code'])?> — <?=h($b['full_name'])?></option><?php endforeach; ?></select><input name="amount" type="number" min="1" step=".01" placeholder="Amount (Rs)" required><select name="payment_method"><option>Cash</option><option>Card</option><option>Bank Transfer</option><option>Online</option></select><button class="mini-btn" name="add_payment" value="1">Record payment</button></form></section>
</div>
<p class="dash-foot">Grand Haven Hotel · DBMS Lab demonstration system</p></main></body></html>
