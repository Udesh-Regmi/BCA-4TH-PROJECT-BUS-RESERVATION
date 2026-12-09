<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../models/Reservation.php';

if (!isLoggedIn()) {
    setAlert('Please login first', 'danger');
    redirect(BASE_URL . '/pages/public/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/pages/user/reservations.php');
}

$database = new Database();
$db = $database->getConnection();
$review = new Review($db);
$reservationModel = new Reservation($db);

$action = $_POST['action'] ?? '';
if ($action === 'create_review') {
    $reservationId = (int)($_POST['reservation_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $reviewText = sanitize($_POST['review_text'] ?? '');

    $res = $reservationModel->getById($reservationId);
    if (!$res || (int)$res['user_id'] !== (int)getUserId()) {
        setAlert('Reservation not found', 'danger');
        redirect(BASE_URL . '/pages/user/reservations.php');
    }
    if ($res['status'] !== 'confirmed') {
        setAlert('You can review only confirmed journeys', 'warning');
        redirect(BASE_URL . '/pages/user/reservations.php');
    }
    // Allow review after booking date has passed or on same day
    if (strtotime($res['booking_date']) > strtotime(date('Y-m-d'))) {
        setAlert('You can review after the journey date', 'warning');
        redirect(BASE_URL . '/pages/user/reservations.php');
    }
    if ($rating < 1 || $rating > 5 || $reviewText === '') {
        setAlert('Please provide rating and review', 'danger');
        redirect(BASE_URL . '/pages/user/review.php?reservation_id=' . $reservationId);
    }
    if ($review->getByReservationAndUser($reservationId, (int)getUserId())) {
        setAlert('You already reviewed this journey', 'info');
        redirect(BASE_URL . '/pages/user/reservations.php');
    }

    try {
        $ok = $review->create([
            'reservation_id' => $reservationId,
            'user_id' => (int)getUserId(),
            'bus_id' => (int)$res['bus_id'],
            'rating' => $rating,
            'review_text' => $reviewText,
            'journey_date' => $res['booking_date'],
        ]);
        if ($ok) {
            setAlert('Thank you! Your review was submitted.', 'success');
        } else {
            setAlert('Failed to submit review', 'danger');
        }
    } catch (Throwable $e) {
        error_log('Review create failed: ' . $e->getMessage());
        setAlert('Could not submit review (it may already exist).', 'warning');
    }
    redirect(BASE_URL . '/pages/user/reservations.php');
}

redirect(BASE_URL . '/pages/user/reservations.php');
