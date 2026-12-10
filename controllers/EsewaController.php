<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../models/Bus.php';
require_once __DIR__ . '/../models/Reservation.php';

header('Content-Type: application/json');

function esewa_json_error(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    esewa_json_error('Invalid request method', 405);
}

if (!isLoggedIn()) {
    esewa_json_error('Please login first.', 401);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    esewa_json_error('Invalid JSON body.');
}

$action = $input['action'] ?? '';
if ($action !== 'generate_signature') {
    esewa_json_error('Invalid action.');
}

$reservationData = $input['reservation_data'] ?? $input;

$busId = (int) ($reservationData['bus_id'] ?? 0);
$bookingDate = trim((string) ($reservationData['booking_date'] ?? ''));
$passengerName = sanitize(trim((string) ($reservationData['passenger_name'] ?? '')));
$passengerPhone = sanitize(trim((string) ($reservationData['passenger_phone'] ?? '')));

$seatNumbers = $reservationData['seat_numbers'] ?? ($reservationData['seat_number'] ?? '');
if (is_array($seatNumbers)) {
    $seatNumbers = implode(',', $seatNumbers);
}
$seatNumbersArray = array_values(array_unique(array_filter(
    array_map('intval', explode(',', (string) $seatNumbers)),
    function ($n) {
        return $n > 0;
    }
)));
sort($seatNumbersArray, SORT_NUMERIC);

if ($busId <= 0 || empty($seatNumbersArray) || $bookingDate === '' || $passengerName === '' || $passengerPhone === '') {
    esewa_json_error('Missing required reservation details.');
}

$dateObject = DateTime::createFromFormat('!Y-m-d', $bookingDate);
if (!$dateObject || $dateObject->format('Y-m-d') !== $bookingDate) {
    esewa_json_error('Invalid booking date.');
}
$today = new DateTime('today');
if ($dateObject < $today) {
    esewa_json_error('Booking date cannot be in the past.');
}

$database = new Database();
$db = $database->getConnection();
$bus = new Bus($db);
$reservation = new Reservation($db);

$busData = $bus->getById($busId);
if (!$busData) {
    esewa_json_error('Bus not found.', 404);
}
if (($busData['status'] ?? '') !== 'active') {
    esewa_json_error('This bus is not available for booking.', 409);
}

$totalSeatsOnBus = (int) ($busData['total_seats'] ?? 0);
foreach ($seatNumbersArray as $seatNumber) {
    if ($seatNumber > $totalSeatsOnBus) {
        esewa_json_error('Invalid seat number selected.', 400);
    }
}

if (!$reservation->areSeatsAvailable($busId, $seatNumbersArray, $bookingDate)) {
    esewa_json_error('One or more selected seats are already reserved. Please choose again.', 409);
}

$pricePerSeat = round((float) $busData['price'], 2);
if ($pricePerSeat <= 0) {
    esewa_json_error('Bus price is not configured correctly.', 500);
}

$totalAmount = round($pricePerSeat * count($seatNumbersArray), 2);
$amountString = number_format($totalAmount, 2, '.', '');

$productCode = (string) app_env('ESEWA_PRODUCT_CODE', 'EPAYTEST');
$secretKey = (string) app_env('ESEWA_SECRET_KEY', '');
$paymentUrl = (string) app_env('ESEWA_PAYMENT_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');

if ($productCode === '' || $secretKey === '') {
    error_log('eSewa payment configuration is incomplete: product code or secret key missing.');
    esewa_json_error('Online payment is not configured. Please choose cash payment or contact support.', 500);
}

$transactionUuid = 'BR' . bin2hex(random_bytes(12));
$signedFieldNames = 'total_amount,transaction_uuid,product_code';
$message = "total_amount={$amountString},transaction_uuid={$transactionUuid},product_code={$productCode}";
$signature = base64_encode(hash_hmac('sha256', $message, $secretKey, true));

setPendingReservation([
    'bus_id' => $busId,
    'seat_numbers' => $seatNumbersArray,
    'booking_date' => $bookingDate,
    'passenger_name' => $passengerName,
    'passenger_phone' => $passengerPhone,
    'amount' => $amountString,
    'price_per_seat' => $pricePerSeat,
    'product_code' => $productCode,
    'transaction_uuid' => $transactionUuid,
    'payment_method' => 'esewa',
]);
setTransactionUuid($transactionUuid);

echo json_encode([
    'success' => true,
    'signature' => $signature,
    'transaction_uuid' => $transactionUuid,
    'total_amount' => $amountString,
    'amount' => $amountString,
    'product_code' => $productCode,
    'signed_field_names' => $signedFieldNames,
    'payment_url' => $paymentUrl,
]);
