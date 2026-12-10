<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../models/Reservation.php';
require_once '../../models/Bus.php';

$logFile = app_log_path('esewa-success.log');

function logDebug($message) {
    global $logFile;
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $message . "\n", FILE_APPEND);
}

function esewaMoneyToPaisa($value): ?int {
    if (!is_scalar($value)) {
        return null;
    }
    $value = trim((string) $value);
    if (!preg_match('/^\d+(\.\d{1,4})?$/', $value)) {
        return null;
    }
    return (int) round(((float) $value) * 100);
}

function esewaVerifySignature(array $payload, string $secretKey): bool {
    if (empty($payload['signed_field_names']) || empty($payload['signature'])) {
        return false;
    }
    if (!is_string($payload['signed_field_names']) || !is_string($payload['signature'])) {
        return false;
    }

    $fieldNames = array_filter(array_map('trim', explode(',', $payload['signed_field_names'])), function ($field) {
        return $field !== '';
    });

    $requiredFields = ['transaction_code', 'status', 'total_amount', 'transaction_uuid', 'product_code'];
    foreach ($requiredFields as $requiredField) {
        if (!in_array($requiredField, $fieldNames, true)) {
            return false;
        }
    }

    $parts = [];
    foreach ($fieldNames as $fieldName) {
        if (!array_key_exists($fieldName, $payload) || is_array($payload[$fieldName]) || is_object($payload[$fieldName])) {
            return false;
        }
        $parts[] = $fieldName . '=' . $payload[$fieldName];
    }

    $message = implode(',', $parts);
    $expectedSignature = base64_encode(hash_hmac('sha256', $message, $secretKey, true));

    return hash_equals($expectedSignature, $payload['signature']);
}

function esewaFail(string $publicMessage, string $logMessage): void {
    logDebug('ERROR: ' . $logMessage);
    setAlert($publicMessage, 'danger');
    redirect(BASE_URL . '/pages/public/viewbus.php');
    exit();
}

logDebug("=== eSewa Success Callback Started ===");
logDebug("Session ID: " . session_id());
logDebug("User ID: " . getUserId());

$data = $_GET['data'] ?? '';
if (!is_string($data) || $data === '') {
    esewaFail('Invalid payment response. Please contact support.', 'No data parameter received.');
}

$decodedJson = base64_decode($data, true);
if ($decodedJson === false) {
    esewaFail('Invalid payment data. Please contact support.', 'Base64 decoding failed.');
}

$decodedData = json_decode($decodedJson, true);
if (!is_array($decodedData)) {
    esewaFail('Invalid payment data. Please contact support.', 'JSON decoding failed.');
}

logDebug('Payment status: ' . ($decodedData['status'] ?? 'not set'));
logDebug('Response transaction UUID: ' . ($decodedData['transaction_uuid'] ?? 'not set'));
logDebug('Response product code: ' . ($decodedData['product_code'] ?? 'not set'));

if (($decodedData['status'] ?? '') !== 'COMPLETE') {
    esewaFail('Payment was not completed. Please try again.', 'Payment status is not COMPLETE.');
}

$pendingReservation = getPendingReservation();
$transactionUuid = (string) getTransactionUuid();

if (!$pendingReservation || !is_array($pendingReservation)) {
    esewaFail('Reservation data not found. Please try booking again.', 'No pending reservation in session.');
}

$pendingUuid = (string) ($pendingReservation['transaction_uuid'] ?? '');
$responseUuid = (string) ($decodedData['transaction_uuid'] ?? '');

if ($transactionUuid === '' || $pendingUuid === '' || !hash_equals($pendingUuid, $transactionUuid) || !hash_equals($transactionUuid, $responseUuid)) {
    esewaFail('Transaction verification failed. Please contact support.', 'Transaction UUID mismatch.');
}

$secretKey = (string) app_env('ESEWA_SECRET_KEY', '');
if ($secretKey === '') {
    esewaFail('Payment verification is not configured. Please contact support.', 'ESEWA_SECRET_KEY is missing.');
}

if (!esewaVerifySignature($decodedData, $secretKey)) {
    esewaFail('Payment signature verification failed. Please contact support.', 'Invalid eSewa signature.');
}

$configuredProductCode = (string) app_env('ESEWA_PRODUCT_CODE', 'EPAYTEST');
$responseProductCode = (string) ($decodedData['product_code'] ?? '');
if ($configuredProductCode === '' || !hash_equals($configuredProductCode, $responseProductCode)) {
    esewaFail('Payment product verification failed. Please contact support.', 'Product code mismatch.');
}

$seatNumbers = $pendingReservation['seat_numbers'] ?? ($pendingReservation['seat_number'] ?? []);
if (!is_array($seatNumbers)) {
    $seatNumbers = explode(',', (string) $seatNumbers);
}
$seatNumbers = array_values(array_unique(array_filter(array_map('intval', $seatNumbers), function ($n) {
    return $n > 0;
})));
sort($seatNumbers, SORT_NUMERIC);

if (empty($seatNumbers)) {
    esewaFail('Reservation seats are missing. Please contact support.', 'No valid seats in pending reservation.');
}

$database = new Database();
$db = $database->getConnection();
$reservation = new Reservation($db);
$bus = new Bus($db);

$busData = $bus->getById((int) $pendingReservation['bus_id']);
if (!$busData) {
    esewaFail('Bus information not found. Please contact support.', 'Bus not found for pending reservation.');
}

$pricePerSeat = isset($pendingReservation['price_per_seat']) && is_numeric($pendingReservation['price_per_seat'])
    ? round((float) $pendingReservation['price_per_seat'], 2)
    : round((float) $busData['price'], 2);

if ($pricePerSeat <= 0) {
    esewaFail('Payment amount could not be verified. Please contact support.', 'Invalid price per seat.');
}

$pendingAmountPaisa = esewaMoneyToPaisa($pendingReservation['amount'] ?? null);
$responseAmountPaisa = esewaMoneyToPaisa($decodedData['total_amount'] ?? null);
$calculatedAmountPaisa = (int) round($pricePerSeat * count($seatNumbers) * 100);

if ($pendingAmountPaisa === null || $responseAmountPaisa === null
    || $pendingAmountPaisa !== $calculatedAmountPaisa
    || $responseAmountPaisa !== $pendingAmountPaisa) {
    esewaFail('Payment amount verification failed. Please contact support.', 'Amount mismatch.');
}

$transactionCode = preg_replace('/[^A-Za-z0-9._-]/', '', (string) ($decodedData['transaction_code'] ?? ''));
if ($transactionCode === '') {
    $transactionCode = $responseUuid;
}
$transactionCode = substr($transactionCode, 0, 100);

try {
    $reservationIds = $reservation->createMultipleAtomic(
        (int) $pendingReservation['bus_id'],
        getUserId(),
        $seatNumbers,
        $pendingReservation['booking_date'],
        $pendingReservation['passenger_name'],
        $pendingReservation['passenger_phone'],
        $pricePerSeat,
        $transactionCode,
        'esewa'
    );

    logDebug("Reservations created: " . print_r($reservationIds, true));

    if ($reservationIds && is_array($reservationIds)) {
        clearPendingReservation();
        setAlert('Payment successful! Your ' . count($seatNumbers) . ' seat(s) are confirmed.', 'success');
        redirect(BASE_URL . '/pages/user/reservations.php');
        exit();
    }

    esewaFail('Payment received but reservation failed. Contact support with transaction: ' . $transactionCode, 'Reservation creation returned no IDs.');
} catch (Throwable $e) {
    logDebug("EXCEPTION during reservation creation: " . $e->getMessage());
    $message = ($e instanceof RuntimeException) ? $e->getMessage() : 'An error occurred while confirming your reservation.';
    esewaFail('Payment received but reservation could not be confirmed: ' . $message . ' Contact support with transaction: ' . $transactionCode, 'Reservation exception: ' . $e->getMessage());
}
