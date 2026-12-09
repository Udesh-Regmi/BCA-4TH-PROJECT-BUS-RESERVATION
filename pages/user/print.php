<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../models/Reservation.php';
require_once '../../middleware/auth.php';

$reservationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$reservationId) {
    setAlert('Invalid reservation ID', 'danger');
    redirect(BASE_URL . '/pages/user/reservations.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$reservationModel = new Reservation($db);

$reservation = $reservationModel->getById($reservationId);

if (!$reservation) {
    setAlert('Reservation not found', 'danger');
    redirect(BASE_URL . '/pages/user/reservations.php');
    exit();
}

// Verify ownership
if ($reservation['user_id'] != getUserId() && !isAdmin()) {
    setAlert('Unauthorized access', 'danger');
    redirect(BASE_URL . '/pages/user/reservations.php');
    exit();
}

$backgroundImage = HOME_BANNER_IMG_URL;
$logoPath = "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTlYdel5zbQymqAKo2kRrBe2BblB9scLr3Lkw&s";

$departureDate = date('d M, Y', strtotime($reservation['booking_date']));
$departureTime = date('h:i A', strtotime($reservation['departure_time']));
$bookingDate = date('d M, Y h:i A', strtotime($reservation['created_at']));
$estimatedArrival = date('h:i A', strtotime($reservation['departure_time'] . ' + 4 hours'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo (int)$reservation['id']; ?> - <?php echo htmlspecialchars(SITE_NAME); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --brand:#0f766e; --brand2:#134e4a; --bg:#f3f4f6; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'Inter',system-ui,-apple-system,sans-serif; background:var(--bg); color:var(--ink); padding:24px; }
        .sheet { max-width: 900px; margin: 0 auto; }
        .toolbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; gap:12px; }
        .toolbar .btn { appearance:none; border:1px solid var(--brand); background:var(--brand); color:#fff; padding:10px 16px; border-radius:8px; font-weight:600; cursor:pointer; text-decoration:none; font-size:14px; }
        .toolbar .btn.secondary { background:#fff; color:var(--brand2); }
        .ticket { background:#fff; border:1px solid var(--line); border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.06); }
        .ticket-top { display:flex; justify-content:space-between; gap:20px; padding:28px 32px; background:linear-gradient(135deg, var(--brand2), var(--brand)); color:#fff; }
        .brand { display:flex; align-items:center; gap:14px; }
        .brand img { width:56px; height:56px; object-fit:contain; background:#fff; border-radius:10px; padding:6px; }
        .brand h1 { margin:0; font-size:24px; letter-spacing:.2px; }
        .brand p { margin:4px 0 0; font-size:12px; opacity:.9; letter-spacing:.4px; text-transform:uppercase; }
        .ticket-meta { text-align:right; }
        .ticket-meta .label { font-size:11px; text-transform:uppercase; letter-spacing:.8px; opacity:.85; }
        .ticket-meta .id { font-size:28px; font-weight:700; margin-top:4px; }
        .ticket-meta .status { display:inline-block; margin-top:8px; padding:6px 12px; border-radius:999px; background:rgba(255,255,255,.16); font-size:12px; font-weight:600; }
        .route-band { display:grid; grid-template-columns:1fr auto 1fr; gap:16px; align-items:center; padding:22px 32px; border-bottom:1px solid var(--line); background:#fcfdfd; }
        .route-point .city { font-size:24px; font-weight:700; color:var(--brand2); }
        .route-point .time { margin-top:6px; color:var(--muted); font-size:13px; }
        .route-mid { text-align:center; color:var(--muted); }
        .route-mid .line { width:140px; height:2px; background:linear-gradient(90deg, transparent, var(--brand), transparent); position:relative; margin:0 auto 8px; }
        .route-mid .line:after { content:'✈'; position:absolute; left:50%; top:50%; transform:translate(-50%,-50%) rotate(90deg); background:#fcfdfd; padding:0 6px; color:var(--brand); font-size:12px; }
        .route-mid .date { font-size:13px; font-weight:600; color:var(--ink); }
        .body { padding:24px 32px 10px; }
        .grid { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:16px 20px; }
        .field { min-width:0; }
        .field .k { font-size:11px; text-transform:uppercase; letter-spacing:.7px; color:var(--muted); margin-bottom:6px; }
        .field .v { font-size:15px; font-weight:600; color:var(--ink); word-break:break-word; }
        .divider { height:1px; background:var(--line); margin:20px 0; }
        .passenger { display:grid; grid-template-columns:2fr 1fr 1fr 1fr; gap:16px 20px; }
        .fare-box { margin-top:22px; padding:18px 20px; background:#f8fafc; border:1px solid var(--line); border-radius:12px; display:flex; justify-content:space-between; align-items:center; gap:16px; }
        .fare-box .k { color:var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.7px; }
        .fare-box .total { font-size:26px; font-weight:700; color:var(--brand2); }
        .footer { padding:18px 32px 26px; display:flex; justify-content:space-between; gap:20px; align-items:flex-end; border-top:1px dashed #cbd5e1; margin-top:10px; }
        .notes { font-size:11px; color:var(--muted); line-height:1.7; max-width:62%; }
        .notes strong { color:var(--ink); }
        .sig { text-align:right; }
        .sig .line { width:200px; height:1px; background:#94a3b8; margin-left:auto; margin-bottom:8px; }
        .sig .name { font-size:12px; font-weight:600; color:var(--ink); }
        .sig .cap { font-size:11px; color:var(--muted); }
        @media (max-width: 700px) {
            body { padding:12px; }
            .ticket-top, .route-band, .body, .footer { padding-left:20px; padding-right:20px; }
            .ticket-top, .footer { flex-direction:column; align-items:flex-start; }
            .ticket-meta, .sig { text-align:left; }
            .sig .line { margin-left:0; }
            .grid { grid-template-columns:repeat(2, minmax(0,1fr)); }
            .passenger { grid-template-columns:repeat(2, minmax(0,1fr)); }
            .route-band { grid-template-columns:1fr; text-align:left; }
            .route-mid { text-align:left; }
            .route-mid .line { margin-left:0; }
            .notes { max-width:100%; }
        }
        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background:#fff; padding:0; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .sheet { max-width:none; }
            .toolbar { display:none !important; }
            .ticket { box-shadow:none; border:1px solid #cbd5e1; }
            .ticket { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="toolbar">
            <a class="btn secondary" href="<?php echo BASE_URL; ?>/pages/user/reservations.php">Back to Reservations</a>
            <button class="btn" onclick="window.print()">Print Ticket</button>
        </div>

        <div class="ticket">
            <div class="ticket-top">
                <div class="brand">
                    <img src="<?php echo htmlspecialchars($logoPath); ?>" alt="Logo">
                    <div>
                        <h1><?php echo htmlspecialchars(SITE_NAME); ?></h1>
                        <p>Official Bus Travel Ticket</p>
                    </div>
                </div>
                <div class="ticket-meta">
                    <div class="label">Ticket Number</div>
                    <div class="id">#<?php echo str_pad((string)$reservation['id'], 6, '0', STR_PAD_LEFT); ?></div>
                    <div class="status"><?php echo htmlspecialchars(strtoupper($reservation['status'])); ?></div>
                </div>
            </div>

            <div class="route-band">
                <div class="route-point">
                    <div class="k" style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.7px;">From</div>
                    <div class="city"><?php echo htmlspecialchars($reservation['route_from']); ?></div>
                    <div class="time">Departure: <?php echo $departureTime; ?></div>
                </div>
                <div class="route-mid">
                    <div class="line"></div>
                    <div class="date"><?php echo $departureDate; ?></div>
                    <div style="font-size:12px;color:var(--muted);margin-top:4px;">Bus Journey</div>
                </div>
                <div class="route-point" style="text-align:right;">
                    <div class="k" style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.7px;">To</div>
                    <div class="city"><?php echo htmlspecialchars($reservation['route_to']); ?></div>
                    <div class="time">Est. Arrival: <?php echo $estimatedArrival; ?></div>
                </div>
            </div>

            <div class="body">
                <div class="grid">
                    <div class="field"><div class="k">Bus Name</div><div class="v"><?php echo htmlspecialchars($reservation['bus_name']); ?></div></div>
                    <div class="field"><div class="k">Bus Number</div><div class="v"><?php echo htmlspecialchars($reservation['bus_number']); ?></div></div>
                    <div class="field"><div class="k">Seat Number</div><div class="v"><?php echo htmlspecialchars((string)$reservation['seat_number']); ?></div></div>
                    <div class="field"><div class="k">Booking Date</div><div class="v"><?php echo $bookingDate; ?></div></div>
                </div>

                <div class="divider"></div>

                <div class="passenger">
                    <div class="field"><div class="k">Passenger Name</div><div class="v"><?php echo htmlspecialchars($reservation['passenger_name']); ?></div></div>
                    <div class="field"><div class="k">Contact</div><div class="v"><?php echo htmlspecialchars($reservation['passenger_phone']); ?></div></div>
                    <div class="field"><div class="k">Payment Method</div><div class="v"><?php echo htmlspecialchars(ucfirst($reservation['payment_method'])); ?></div></div>
                    <div class="field"><div class="k">Transaction / Ref</div><div class="v"><?php echo htmlspecialchars($reservation['transaction_id'] ?: 'N/A'); ?></div></div>
                </div>

                <div class="fare-box">
                    <div>
                        <div class="k">Total Fare Paid</div>
                        <div style="font-size:12px;color:var(--muted);margin-top:4px;">Inclusive of applicable charges</div>
                    </div>
                    <div class="total">Rs. <?php echo number_format((float)$reservation['total_amount'], 2); ?></div>
                </div>
            </div>

            <div class="footer">
                <div class="notes">
                    <strong>Important:</strong> Please arrive 30 minutes before departure and carry a valid ID. This ticket is valid only for the passenger, bus, date, and seat shown above. For support, contact <?php echo htmlspecialchars(SITE_NAME); ?>.
                </div>
                <div class="sig">
                    <div class="line"></div>
                    <div class="name">Authorized Signature</div>
                    <div class="cap"><?php echo htmlspecialchars(SITE_NAME); ?></div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>