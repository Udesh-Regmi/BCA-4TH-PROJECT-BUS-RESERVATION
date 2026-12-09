<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../models/Bus.php';

$busId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($busId <= 0) {
    setAlert('Bus not found', 'danger');
    redirect(BASE_URL . '/pages/public/viewbus.php');
}

$database = new Database();
$db = $database->getConnection();
$busModel = new Bus($db);
$bus = $busModel->getById($busId);
if (!$bus) {
    setAlert('Bus not found', 'danger');
    redirect(BASE_URL . '/pages/public/viewbus.php');
}

$reviews = [];
$avgRating = null;
$reviewCount = 0;
try {
    $stmt = $db->prepare("SELECT br.rating, br.review_text, br.created_at, u.name AS user_name
                          FROM bus_reviews br JOIN users u ON br.user_id = u.id
                          WHERE br.bus_id = :bus_id ORDER BY br.created_at DESC LIMIT 10");
    $stmt->bindValue(':bus_id', $busId, PDO::PARAM_INT);
    $stmt->execute();
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $stmt2 = $db->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as cnt FROM bus_reviews WHERE bus_id = :bus_id");
    $stmt2->bindValue(':bus_id', $busId, PDO::PARAM_INT);
    $stmt2->execute();
    $r = $stmt2->fetch(PDO::FETCH_ASSOC);
    $reviewCount = (int)($r['cnt'] ?? 0);
    if ($r && $reviewCount > 0) $avgRating = round((float)$r['avg_rating'], 1);
} catch (Throwable $e) {
    // table may not exist in older env
}

function split_list_items($text) {
    $items = array_filter(array_map('trim', preg_split('/[\n,]+/', (string)$text)));
    return array_values($items);
}
$stops = split_list_items($bus['route_stops'] ?? '');
$breaks = split_list_items($bus['break_stops'] ?? '');
$attractions = split_list_items($bus['journey_attractions'] ?? '');

$pageTitle = "Bus Details - " . SITE_NAME;
include '../../UI/components/Header.php';
include '../../UI/components/Navbar.php';
include '../../UI/components/Alert.php';
?>

<div class="page-container">
  <div class="container bus-details-page">
    <a href="<?php echo BASE_URL; ?>/pages/public/viewbus.php" class="btn-secondary bus-back-link"><i class="fas fa-arrow-left"></i> Back to Buses</a>

    <div class="bus-details-hero card">
      <div class="bus-details-image">
        <img src="<?php echo htmlspecialchars(!empty($bus['image_string']) ? $bus['image_string'] : BASE_URL . '/UI/gramhin-banner.jpeg'); ?>" alt="<?php echo htmlspecialchars($bus['bus_name']); ?>">
      </div>
      <div class="bus-details-main">
        <div class="bus-header">
          <h1 class="bus-details-title"><?php echo htmlspecialchars($bus['bus_name']); ?></h1>
          <span class="bus-number"><?php echo htmlspecialchars($bus['bus_number']); ?></span>
        </div>

        <div class="bus-route bus-route-detail">
          <div class="route-point">
            <i class="fas fa-map-marker-alt"></i>
            <span><?php echo htmlspecialchars($bus['route_from']); ?></span>
          </div>
          <div class="route-arrow"><i class="fas fa-arrow-right"></i></div>
          <div class="route-point">
            <i class="fas fa-map-marker-alt"></i>
            <span><?php echo htmlspecialchars($bus['route_to']); ?></span>
          </div>
        </div>

        <div class="bus-quick-facts">
          <div class="quick-fact"><span class="label">Fare</span><span class="value">Rs. <?php echo number_format((float)$bus['price'], 2); ?></span></div>
          <div class="quick-fact"><span class="label">Departure</span><span class="value"><?php echo formatTime($bus['departure_time']); ?></span></div>
          <div class="quick-fact"><span class="label">Arrival</span><span class="value"><?php echo formatTime($bus['arrival_time']); ?></span></div>
          <div class="quick-fact"><span class="label">Seats</span><span class="value"><?php echo (int)$bus['total_seats']; ?></span></div>
        </div>

        <div class="bus-details-actions">
          <?php if (isLoggedIn()): ?>
            <a href="<?php echo BASE_URL; ?>/pages/user/makereservation.php?bus_id=<?php echo (int)$bus['id']; ?>" class="btn-book">Reserve Seat</a>
          <?php else: ?>
            <a href="<?php echo BASE_URL; ?>/pages/public/login.php" class="btn-book">Login to Reserve</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="bus-info-grid">
      <div class="info-panel card">
        <h3>Bus Information</h3>
        <ul class="info-list">
          <li><span>Bus No</span><strong><?php echo htmlspecialchars($bus['bus_number']); ?></strong></li>
          <li><span>Bus Name</span><strong><?php echo htmlspecialchars($bus['bus_name']); ?></strong></li>
          <li><span>Company</span><strong><?php echo htmlspecialchars(($bus['company_name'] ?? '') ?: 'N/A'); ?></strong></li>
          <li><span>Model</span><strong><?php echo htmlspecialchars(($bus['bus_model'] ?? '') ?: 'N/A'); ?></strong></li>
          <li><span>Made Year</span><strong><?php echo htmlspecialchars(($bus['bus_made_year'] ?? '') ?: 'N/A'); ?></strong></li>
        </ul>
      </div>

      <div class="info-panel card">
        <h3>Driver & Conductor</h3>
        <ul class="info-list">
          <li><span>Driver</span><strong><?php echo htmlspecialchars(($bus['driver_name'] ?? '') ?: 'N/A'); ?></strong></li>
          <li><span>Driver Contact</span><strong><?php echo htmlspecialchars(($bus['driver_contact'] ?? '') ?: 'N/A'); ?></strong></li>
          <li><span>Conductor</span><strong><?php echo htmlspecialchars(($bus['conductor_name'] ?? '') ?: 'N/A'); ?></strong></li>
          <li><span>Conductor Contact</span><strong><?php echo htmlspecialchars(($bus['conductor_contact'] ?? '') ?: 'N/A'); ?></strong></li>
        </ul>
      </div>
    </div>

    <div class="info-panel card">
      <h3>About This Journey</h3>
      <p class="info-text"><?php echo !empty($bus['description']) ? nl2br(htmlspecialchars($bus['description'])) : 'No description added yet.'; ?></p>
    </div>

    <div class="bus-info-grid">
      <div class="info-panel card">
        <h3><i class="fas fa-map-signs"></i> Route Stops</h3>
        <?php if ($stops): ?>
          <ul class="plain-list"><?php foreach ($stops as $s): ?><li><?php echo htmlspecialchars($s); ?></li><?php endforeach; ?></ul>
        <?php else: ?><p class="info-text muted">N/A</p><?php endif; ?>
      </div>
      <div class="info-panel card">
        <h3><i class="fas fa-coffee"></i> Break / Hotels</h3>
        <?php if ($breaks): ?>
          <ul class="plain-list"><?php foreach ($breaks as $s): ?><li><?php echo htmlspecialchars($s); ?></li><?php endforeach; ?></ul>
        <?php else: ?><p class="info-text muted">N/A</p><?php endif; ?>
      </div>
      <div class="info-panel card">
        <h3><i class="fas fa-mountain"></i> See on the Way</h3>
        <?php if ($attractions): ?>
          <ul class="plain-list"><?php foreach ($attractions as $s): ?><li><?php echo htmlspecialchars($s); ?></li><?php endforeach; ?></ul>
        <?php else: ?><p class="info-text muted">N/A</p><?php endif; ?>
      </div>
    </div>

    <div class="info-panel card">
      <div class="review-head">
        <h3>Passenger Reviews</h3>
        <span class="review-summary"><?php echo $avgRating ? ('★ ' . $avgRating . ' / 5 (' . $reviewCount . ' review' . ($reviewCount > 1 ? 's' : '') . ')') : 'No reviews yet'; ?></span>
      </div>
      <?php if (empty($reviews)): ?>
        <p class="info-text muted">No reviews yet. Reviews appear here after confirmed journeys.</p>
      <?php else: ?>
        <div class="review-list">
          <?php foreach ($reviews as $rv): ?>
            <div class="review-item">
              <div class="review-item-top">
                <strong><?php echo htmlspecialchars($rv['user_name']); ?></strong>
                <span class="review-stars"><?php echo str_repeat('★', (int)$rv['rating']) . str_repeat('☆', 5 - (int)$rv['rating']); ?></span>
              </div>
              <p><?php echo nl2br(htmlspecialchars($rv['review_text'])); ?></p>
              <small><?php echo htmlspecialchars(formatDate($rv['created_at'])); ?></small>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include '../../UI/components/Footer.php'; ?>
