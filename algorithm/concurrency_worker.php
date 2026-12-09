<?php
/**
 * Worker used by concurrency_test.sh. Attempts one atomic reservation.
 * Usage: php concurrency_worker.php BUS_ID SEAT DATE USER_ID NAME
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Reservation.php';

$busId = (int)($argv[1] ?? 0);
$seat = (int)($argv[2] ?? 0);
$date = $argv[3] ?? date('Y-m-d');
$userId = (int)($argv[4] ?? 1);
$name = $argv[5] ?? 'Worker';

header('Content-Type: application/json');
try {
    $db = (new Database())->getConnection();
    $reservation = new Reservation($db);

    // Ensure bus exists / has seat (best-effort check for test clarity)
    $busStmt = $db->prepare("SELECT id, total_seats, price FROM buses WHERE id = :id LIMIT 1");
    $busStmt->execute([':id' => $busId]);
    $bus = $busStmt->fetch(PDO::FETCH_ASSOC);
    if (!$bus) {
        echo json_encode(['success'=>false,'message'=>'Bus not found','worker'=>$name]);
        exit(1);
    }

    $id = $reservation->createSingleAtomic(
        $busId,
        $userId,
        $seat,
        $date,
        $name,
        '9800000000',
        $bus['price'],
        'TEST-' . strtoupper(bin2hex(random_bytes(4))),
        'cash'
    );
    echo json_encode(['success'=>true,'message'=>'reserved','reservation_id'=>$id,'worker'=>$name,'bus_id'=>$busId,'seat'=>$seat,'date'=>$date]);
    exit(0);
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage(),'worker'=>$name,'bus_id'=>$busId,'seat'=>$seat,'date'=>$date]);
    exit(1);
}
