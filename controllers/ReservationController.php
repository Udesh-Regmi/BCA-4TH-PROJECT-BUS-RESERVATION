<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/Bus.php';

if (!isLoggedIn()) {
    setAlert('Please login first', 'danger');
    redirect(BASE_URL . '/pages/public/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$reservation = new Reservation($db);
$bus = new Bus($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? '');
    $rawBody = file_get_contents('php://input');
    $input = $_POST;

    if (stripos($contentType, 'application/json') !== false && $rawBody) {
        $decoded = json_decode($rawBody, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $input = $decoded;
        }
    }

    $action = $input['action'] ?? '';

    if ($action === 'create_multiple') {
        $busId = (int) ($input['bus_id'] ?? 0);
        $seatNumbers = $input['seat_numbers'] ?? '';
        $bookingDate = sanitize($input['booking_date'] ?? '');
        $passengerName = sanitize($input['passenger_name'] ?? '');
        $passengerPhone = sanitize($input['passenger_phone'] ?? '');
        $paymentMethod = strtolower(sanitize($input['payment_method'] ?? 'cash'));
        $transactionId = sanitize($input['transaction_id'] ?? '');
        if ($transactionId === '') {
            $transactionId = 'TXN' . bin2hex(random_bytes(8));
        }

        $seatNumbersArray = array_filter(array_map('intval', explode(',', (string) $seatNumbers)), function ($n) { return $n > 0; });
        $seatNumbersArray = array_values(array_unique($seatNumbersArray));
        sort($seatNumbersArray);

        $respond = function ($success, $message, $redirectUrl = null) use ($contentType, $busId) {
            if (stripos($contentType, 'application/json') !== false) {
                header('Content-Type: application/json');
                echo json_encode(['success' => $success, 'message' => $message]);
                exit();
            }
            setAlert($message, $success ? 'success' : 'danger');
            redirect($redirectUrl ?: (BASE_URL . '/pages/user/makereservation.php?bus_id=' . $busId));
            exit();
        };

        if (empty($seatNumbersArray)) {
            $respond(false, 'No seats selected');
        }
        if ($busId <= 0 || empty($bookingDate) || empty($passengerName) || empty($passengerPhone)) {
            $respond(false, 'Missing required reservation details');
        }
        if (!isValidBookingDate($bookingDate)) {
            $respond(false, 'Invalid or past booking date');
        }
        if (!in_array($paymentMethod, ['cash', 'esewa'], true)) {
            $respond(false, 'Invalid payment method');
        }
        if ($paymentMethod === 'esewa') {
            $respond(false, 'eSewa reservations must be completed through the payment gateway.');
        }

        $busData = $bus->getById($busId);
        if (!$busData) {
            $respond(false, 'Bus not found', BASE_URL . '/pages/public/viewbus.php');
        }

        try {
            // Atomic reservation: locks seats, rechecks availability, inserts, commits.
            $created = $reservation->createMultipleAtomic(
                $busId,
                $_SESSION['user_id'],
                $seatNumbersArray,
                $bookingDate,
                $passengerName,
                $passengerPhone,
                $busData['price'],
                $transactionId,
                $paymentMethod
            );

            if ($created) {
                // Seat count is decremented atomically inside createMultipleAtomic().
                $respond(true, 'Reservations successful!', BASE_URL . '/pages/user/reservations.php');
            }

            $respond(false, 'Reservations failed - please try again');
        } catch (Throwable $e) {
            // Return safe, user-friendly message (no internal details leaked).
            $message = $e instanceof RuntimeException ? $e->getMessage() : 'Reservation failed. Please try again.';
            $respond(false, $message);
        }
    }

    if ($action === 'create') {
        $busId = (int) ($input['bus_id'] ?? 0);
        $seatNumber = (int) ($input['seat_number'] ?? 0);
        $bookingDate = sanitize($input['booking_date'] ?? '');
        $passengerName = sanitize($input['passenger_name'] ?? '');
        $passengerPhone = sanitize($input['passenger_phone'] ?? '');
        $paymentMethod = strtolower(sanitize($input['payment_method'] ?? 'cash'));
        $transactionId = sanitize($input['transaction_id'] ?? '');
        if ($transactionId === '') {
            $transactionId = 'TXN' . bin2hex(random_bytes(8));
        }

        $respond = function ($success, $message, $redirectUrl = null) use ($contentType, $busId) {
            if (stripos($contentType, 'application/json') !== false) {
                header('Content-Type: application/json');
                echo json_encode(['success' => $success, 'message' => $message]);
                exit();
            }
            setAlert($message, $success ? 'success' : 'danger');
            redirect($redirectUrl ?: (BASE_URL . '/pages/user/makereservation.php?bus_id=' . $busId));
            exit();
        };

        if ($busId <= 0 || $seatNumber <= 0 || empty($bookingDate) || empty($passengerName) || empty($passengerPhone)) {
            $respond(false, 'Missing required reservation details');
        }
        if (!isValidBookingDate($bookingDate)) {
            $respond(false, 'Invalid or past booking date');
        }
        if (!in_array($paymentMethod, ['cash', 'esewa'], true)) {
            $respond(false, 'Invalid payment method');
        }
        if ($paymentMethod === 'esewa') {
            $respond(false, 'eSewa reservations must be completed through the payment gateway.');
        }

        $busData = $bus->getById($busId);
        if (!$busData) {
            $respond(false, 'Bus not found', BASE_URL . '/pages/public/viewbus.php');
        }

        try {
            $created = $reservation->createSingleAtomic(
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

            if ($created) {
                // Seat count is decremented atomically inside createSingleAtomic().
                $respond(true, 'Reservation successful!', BASE_URL . '/pages/user/reservations.php');
            }

            $respond(false, 'Reservation failed');
        } catch (Throwable $e) {
            $message = $e instanceof RuntimeException ? $e->getMessage() : 'Reservation failed. Please try again.';
            $respond(false, $message);
        }
    }

    if ($action === 'update_reservation') {
        $id = (int) ($input['id'] ?? 0);
        $bookingDate = sanitize($input['booking_date'] ?? '');
        $seatNumber = (int) ($input['seat_number'] ?? 0);
        $passengerName = sanitize($input['passenger_name'] ?? '');
        $passengerPhone = sanitize($input['passenger_phone'] ?? '');
        $source = sanitize($input['source'] ?? 'user');

        $reservationData = $reservation->getById($id);

        if (!$reservationData) {
            setAlert('Reservation not found', 'danger');
        } elseif ($reservationData['status'] === 'cancelled') {
            setAlert('Cancelled reservations cannot be edited', 'warning');
        } elseif (!isAdmin() && $reservationData['user_id'] != $_SESSION['user_id']) {
            setAlert('Unauthorized action', 'danger');
        } else {
            $isAdminUser = isAdmin();
            $withinEditWindow = $reservation->canUserEditWithinHours($reservationData['created_at'], 4);

            $busForUpdate = $bus->getById($reservationData['bus_id']);
            $totalSeatsForUpdate = $busForUpdate ? (int) $busForUpdate['total_seats'] : 0;

            if (!$isAdminUser && !$withinEditWindow) {
                setAlert('You can update reservation details only within 4 hours of booking', 'warning');
            } elseif (empty($passengerName) || empty($passengerPhone)) {
                setAlert('Passenger name and phone are required', 'danger');
            } elseif (!isValidBookingDate($bookingDate, true)) {
                setAlert('Invalid booking date', 'danger');
            } elseif ($seatNumber <= 0 || $seatNumber > $totalSeatsForUpdate) {
                setAlert('Invalid seat number selected', 'danger');
            } elseif (!$reservation->isSeatAvailableForUpdate($id, $reservationData['bus_id'], $seatNumber, $bookingDate)) {
                setAlert('Selected seat is already reserved for this date', 'danger');
            } elseif ($reservation->updateReservationDetails($id, $bookingDate, $seatNumber, $passengerName, $passengerPhone)) {
                setAlert('Reservation updated successfully', 'success');
            } else {
                setAlert('Failed to update reservation', 'danger');
            }
        }

        if (isAdmin() || $source === 'admin') {
            redirect(BASE_URL . '/pages/admin/reservations/edit.php?id=' . $id);
        } else {
            redirect(BASE_URL . '/pages/user/edit_reservation.php?id=' . $id);
        }
        exit();
    }

    if ($action === 'cancel') {
        $id = (int) ($input['id'] ?? 0);
        $resData = $reservation->getById($id);

        if (!$resData) {
            setAlert('Reservation not found', 'danger');
        } elseif ($resData['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
            setAlert('Unauthorized action', 'danger');
        } elseif ($reservation->updateStatus($id, 'cancelled')) {
            // Keep seat count consistent (handles deployments with/without DB triggers).
            $bus->recalculateAvailableSeats($resData['bus_id']);
            setAlert('Reservation cancelled successfully', 'success');
        } else {
            setAlert('Failed to cancel reservation', 'danger');
        }

        if (isAdmin()) {
            redirect(BASE_URL . '/pages/admin/reservations/index.php');
        } else {
            redirect(BASE_URL . '/pages/user/reservations.php');
        }
        exit();
    }

    if ($action === 'cancel_by_transaction') {
        $transactionId = sanitize($input['transaction_id'] ?? '');

        $reservations = $reservation->getAllByTransactionId($transactionId);

        if (!$reservations || count($reservations) === 0) {
            setAlert('Reservations not found', 'danger');
        } else {
            $firstRes = $reservations[0];

            if ($firstRes['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
                setAlert('Unauthorized action', 'danger');
            } elseif ($reservation->updateStatusByTransactionId($transactionId, 'cancelled')) {
                $bus->recalculateAvailableSeats($firstRes['bus_id']);
                setAlert(count($reservations) . ' reservation(s) cancelled successfully', 'success');
            } else {
                setAlert('Failed to cancel reservations', 'danger');
            }
        }

        redirect(BASE_URL . '/pages/user/reservations.php');
        exit();
    }

    if ($action === 'delete' || $action === 'delete_reservation_by_user') {
        $id = (int) ($input['id'] ?? 0);
        $resData = $reservation->getById($id);

        if (!$resData) {
            setAlert('Reservation not found', 'danger');
        } elseif ($resData['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
            setAlert('Unauthorized action', 'danger');
        } else {
            $canDelete = isAdmin() || ($resData['user_id'] == $_SESSION['user_id'] && $resData['status'] === 'cancelled');

            if (!$canDelete) {
                setAlert('Only cancelled reservations can be deleted from user account', 'warning');
            } else {
                $busIdForRecalc = $resData['bus_id'];
                $wasActive = ($resData['status'] !== 'cancelled');
                if ($reservation->delete($id)) {
                    if ($wasActive) {
                        $bus->recalculateAvailableSeats($busIdForRecalc);
                    }
                    setAlert('Reservation deleted successfully', 'success');
                } else {
                    setAlert('Failed to delete reservation', 'danger');
                }
            }
        }

        if (isAdmin()) {
            redirect(BASE_URL . '/pages/admin/reservations/index.php');
        } else {
            redirect(BASE_URL . '/pages/user/reservations.php');
        }
        exit();
    }

    if ($action === 'update_status' && isAdmin()) {
        $id = (int) ($input['id'] ?? 0);
        $status = sanitize($input['status'] ?? '');

        $resData = $reservation->getById($id);
        if (!$resData) {
            setAlert('Reservation not found', 'danger');
        } elseif (!in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
            setAlert('Invalid reservation status', 'danger');
        } elseif ($reservation->updateStatus($id, $status)) {
            $bus->recalculateAvailableSeats($resData['bus_id']);
            setAlert('Status updated successfully!', 'success');
        } else {
            setAlert('Failed to update status. The seat may already be booked.', 'danger');
        }
        redirect(BASE_URL . '/pages/admin/reservations/index.php');
        exit();
    }
} else {
    redirect(BASE_URL . '/index.php');
}
?>