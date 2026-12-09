<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../models/Reservation.php';
require_once '../../models/Review.php';
require_once '../../middleware/auth.php';

$reservationId = isset($_GET['reservation_id']) ? (int)$_GET['reservation_id'] : 0;
if ($reservationId <= 0) { setAlert('Invalid reservation', 'danger'); redirect(BASE_URL.'/pages/user/reservations.php'); }

$database = new Database();
$db = $database->getConnection();
$reservationModel = new Reservation($db);
$reviewModel = new Review($db);

$res = $reservationModel->getById($reservationId);
if (!$res || (int)$res['user_id'] !== (int)getUserId()) { setAlert('Reservation not found', 'danger'); redirect(BASE_URL.'/pages/user/reservations.php'); }
if ($res['status'] !== 'confirmed') { setAlert('Only confirmed journeys can be reviewed', 'warning'); redirect(BASE_URL.'/pages/user/reservations.php'); }
$existing = $reviewModel->getByReservationAndUser($reservationId, (int)getUserId());

$pageTitle = 'Review Journey - ' . SITE_NAME;
$additionalCSS = 'user.css';
include '../../UI/components/Header.php';
include '../../UI/components/Navbar.php';
include '../../UI/components/Alert.php';
?>
<div class="dashboard-layout">
  <?php include '../../UI/components/Sidebar.php'; ?>
  <main class="dashboard-content">
    <h1>Review Your Journey</h1>
    <div class="form-card">
      <p><strong>Bus:</strong> <?php echo htmlspecialchars($res['bus_name']); ?> (<?php echo htmlspecialchars($res['bus_number']); ?>)</p>
      <p><strong>Route:</strong> <?php echo htmlspecialchars($res['route_from'].' → '.$res['route_to']); ?> | <strong>Date:</strong> <?php echo formatDate($res['booking_date']); ?></p>
      <?php if ($existing): ?>
        <div class="alert alert-info">You already reviewed this journey.</div>
        <p><strong>Your rating:</strong> <?php echo str_repeat('★', (int)$existing['rating']); ?></p>
        <p><?php echo nl2br(htmlspecialchars($existing['review_text'])); ?></p>
      <?php else: ?>
      <form method="POST" action="<?php echo BASE_URL; ?>/controllers/ReviewController.php">
        <input type="hidden" name="action" value="create_review">
        <input type="hidden" name="reservation_id" value="<?php echo (int)$reservationId; ?>">
        <div class="form-group">
          <label for="rating">Rating</label>
          <select name="rating" id="rating" required>
            <option value="5">5 - Excellent</option>
            <option value="4">4 - Good</option>
            <option value="3">3 - Average</option>
            <option value="2">2 - Poor</option>
            <option value="1">1 - Very Poor</option>
          </select>
        </div>
        <div class="form-group">
          <label for="review_text">Your Review (journey, comfort, driver, stops, scenery)</label>
          <textarea id="review_text" name="review_text" rows="5" required placeholder="Share your journey experience..."></textarea>
        </div>
        <div class="form-actions">
          <a href="<?php echo BASE_URL; ?>/pages/user/reservations.php" class="btn-secondary">Back</a>
          <button type="submit" class="btn-submit">Submit Review</button>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </main>
</div>
<?php include '../../UI/components/Footer.php'; ?>
