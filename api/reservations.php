<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/Bus.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$database = new Database();
$db = $database->getConnection();
$reservation = new Reservation($db);
$bus = new Bus($db);

$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false, 'message' => '', 'data' => null];

switch ($method) {
    case 'GET':
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
        $userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : null;
        $busId = isset($_GET['bus_id']) ? (int) $_GET['bus_id'] : null;
        $date = isset($_GET['date']) ? sanitize($_GET['date']) : null;
        $transactionId = isset($_GET['transaction_id']) ? sanitize($_GET['transaction_id']) : null;

        if ($id) {
            $resData = $reservation->getById($id);
            if ($resData) {
                if (!isAdmin() && (int) $resData['user_id'] !== (int) $_SESSION['user_id']) {
                    http_response_code(403);
                    $response['message'] = 'Unauthorized';
                    break;
                }
                $response['success'] = true;
                $response['data'] = $resData;
            } else {
                http_response_code(404);
                $response['message'] = 'Reservation not found';
            }
        } elseif ($transactionId) {
            $reservations = $reservation->getAllByTransactionId($transactionId);
            if ($reservations) {
                if (!isAdmin()) {
                    foreach ($reservations as $row) {
                        if ((int) $row['user_id'] !== (int) $_SESSION['user_id']) {
                            http_response_code(403);
                            $response['message'] = 'Unauthorized';
                            break 2;
                        }
                    }
                }
                $response['success'] = true;
                $response['data'] = $reservations;
            } else {
                http_response_code(404);
                $response['message'] = 'No reservations found';
            }
        } elseif ($busId && $date) {
            $response['success'] = true;
            $response['data'] = ['reserved_seats' => $reservation->getReservedSeats($busId, $date)];
        } elseif ($userId) {
            if (!isAdmin() && $userId !== (int) $_SESSION['user_id']) {
                http_response_code(403);
                $response['message'] = 'Unauthorized';
                break;
            }
            $response['success'] = true;
            $response['data'] = $reservation->getByUserId($userId);
        } elseif (isAdmin()) {
            $response['success'] = true;
            $response['data'] = $reservation->getAll();
        } else {
            $response['success'] = true;
            $response['data'] = $reservation->getByUserId($_SESSION['user_id']);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data) {
            http_response_code(400);
            $response['message'] = 'Invalid JSON body';
            break;
        }

        $busId = isset($data['bus_id']) ? (int) $data['bus_id'] : 0;
        $bookingDate = isset($data['booking_date']) ? sanitize($data['booking_date']) : '';
        $passengerName = sanitize($data['passenger_name'] ?? '');
        $passengerPhone = sanitize($data['passenger_phone'] ?? '');
        $paymentMethod = strtolower(sanitize($data['payment_method'] ?? 'cash'));
        $transactionId = sanitize($data['transaction_id'] ?? '');
        if ($transactionId === '') {
            $transactionId = 'TXN' . bin2hex(random_bytes(8));
        }

        $busData = $bus->getById($busId);
        if (!$busData) {
            http_response_code(404);
            $response['message'] = 'Bus not found';
            break;
        }
        if (empty($bookingDate) || empty($passengerName) || empty($passengerPhone)) {
            http_response_code(400);
            $response['message'] = 'Missing required reservation details';
            break;
        }
        if (!isValidBookingDate($bookingDate)) {
            http_response_code(400);
            $response['message'] = 'Invalid or past booking date';
            break;
        }
        if (!in_array($paymentMethod, ['cash', 'esewa'], true)) {
            http_response_code(400);
            $response['message'] = 'Invalid payment method';
            break;
        }
        if ($paymentMethod === 'esewa') {
            http_response_code(400);
            $response['message'] = 'eSewa reservations must be completed through the payment gateway';
            break;
        }

        try {
            if (isset($data['seat_numbers'])) {
                $seatNumbers = is_array($data['seat_numbers'])
                    ? $data['seat_numbers']
                    : explode(',', (string) $data['seat_numbers']);

                $created = $reservation->createMultipleAtomic(
                    $busId,
                    $_SESSION['user_id'],
                    $seatNumbers,
                    $bookingDate,
                    $passengerName,
                    $passengerPhone,
                    $busData['price'],
                    $transactionId,
                    $paymentMethod
                );

                // Seat count is decremented atomically inside createMultipleAtomic().
                $response['success'] = true;
                $response['message'] = 'Reservations created successfully';
                $response['data'] = ['reservation_ids' => $created];
            } else {
                $seatNumber = isset($data['seat_number']) ? (int) $data['seat_number'] : 0;
                if ($seatNumber <= 0) {
                    http_response_code(400);
                    $response['message'] = 'Invalid seat number';
                    break;
                }

                $createdId = $reservation->createSingleAtomic(
                    $busId,
                    $_SESSION['user_id'],
                    $seatNumber,
                    $bookingDate,
                    $passengerName,
                    $passengerPhone,
                    $busData['price'],
                    $transactionId,
                    $paymentMethod
                );

                // Seat count is decremented atomically inside createSingleAtomic().
                $response['success'] = true;
                $response['message'] = 'Reservation created successfully';
                $response['data'] = ['reservation_id' => $createdId];
            }
        } catch (Throwable $e) {
            $isConflict = $e instanceof RuntimeException && (stripos($e->getMessage(), 'already reserved') !== false || stripos($e->getMessage(), 'just booked') !== false || stripos($e->getMessage(), 'lock') !== false);
            http_response_code($isConflict ? 409 : 400);
            $response['message'] = $e instanceof RuntimeException ? $e->getMessage() : 'Reservation failed. Please try again.';
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data) {
            http_response_code(400);
            $response['message'] = 'Invalid JSON body';
            break;
        }

        $id = isset($data['id']) ? (int) $data['id'] : null;
        $status = isset($data['status']) ? sanitize($data['status']) : null;
        $transactionId = isset($data['transaction_id']) ? sanitize($data['transaction_id']) : null;

        if (!in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
            http_response_code(400);
            $response['message'] = 'Invalid reservation status';
            break;
        }

        if (!isAdmin() && $status !== 'cancelled') {
            http_response_code(403);
            $response['message'] = 'Users may only cancel reservations';
            break;
        }

        if ($transactionId) {
            $reservations = $reservation->getAllByTransactionId($transactionId);
            if (!$reservations) {
                http_response_code(404);
                $response['message'] = 'Reservations not found';
                break;
            }
            if (!isAdmin()) {
                foreach ($reservations as $row) {
                    if ((int) $row['user_id'] !== (int) $_SESSION['user_id']) {
                        http_response_code(403);
                        $response['message'] = 'Unauthorized';
                        break 2;
                    }
                }
            }
            if ($reservation->updateStatusByTransactionId($transactionId, $status)) {
                foreach (array_unique(array_column($reservations, 'bus_id')) as $affectedBusId) {
                    $bus->recalculateAvailableSeats((int) $affectedBusId);
                }
                $response['success'] = true;
                $response['message'] = 'Reservations updated successfully';
            } else {
                $response['message'] = 'Failed to update reservations';
            }
        } elseif ($id) {
            $resData = $reservation->getById($id);
            if (!$resData) {
                http_response_code(404);
                $response['message'] = 'Reservation not found';
                break;
            }
            if (!isAdmin() && (int) $resData['user_id'] !== (int) $_SESSION['user_id']) {
                http_response_code(403);
                $response['message'] = 'Unauthorized';
                break;
            }
            if ($reservation->updateStatus($id, $status)) {
                $bus->recalculateAvailableSeats((int) $resData['bus_id']);
                $response['success'] = true;
                $response['message'] = 'Reservation updated successfully';
            } else {
                $response['message'] = 'Failed to update reservation. The seat may already be booked.';
            }
        } else {
            http_response_code(400);
            $response['message'] = 'Missing required fields';
        }
        break;

    case 'DELETE':
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
        $resData = $id ? $reservation->getById($id) : null;

        if (!$id || !$resData) {
            http_response_code(404);
            $response['message'] = 'Reservation not found';
            break;
        }

        if (!isAdmin() && (int) $resData['user_id'] !== (int) $_SESSION['user_id']) {
            http_response_code(403);
            $response['message'] = 'Unauthorized';
            break;
        }
        if (!isAdmin() && $resData['status'] !== 'cancelled') {
            http_response_code(403);
            $response['message'] = 'Only cancelled reservations can be deleted by users';
            break;
        }

        $busId = (int) $resData['bus_id'];
        if ($reservation->delete($id)) {
            $bus->recalculateAvailableSeats($busId);
            $response['success'] = true;
            $response['message'] = 'Reservation deleted successfully';
        } else {
            $response['message'] = 'Failed to delete reservation';
        }
        break;

    default:
        http_response_code(405);
        $response['message'] = 'Method not allowed';
        break;
}

echo json_encode($response);
?>