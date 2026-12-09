<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../models/Bus.php';

$database = new Database();
$db = $database->getConnection();
$bus = new Bus($db);

// Search functionality
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

if ($from && $to) {
    $buses = $bus->search($from, $to);
} else {
    $buses = $bus->getAll('active');
}

$pageTitle = "View Buses - " . SITE_NAME;
include '../../UI/components/Header.php';
include '../../UI/components/Navbar.php';
include '../../UI/components/Alert.php';
?>

<div class="page-container">
    <div class="container">
        <h1 class="page-title">Available Buses</h1>

        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="from" placeholder="From (e.g., Kathmandu)" value="<?php echo htmlspecialchars($from); ?>">
                <input type="text" name="to" placeholder="To (e.g., Pokhara)" value="<?php echo htmlspecialchars($to); ?>">
                <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>

        <div class="bus-grid">
            <?php if (empty($buses)): ?>
                <p class="no-data">No buses available for this route.</p>
            <?php else: ?>
                <?php foreach ($buses as $busItem): ?>
                    <div class="bus-card">
                        <div class="bus-image">
                            <img src="<?php echo htmlspecialchars(!empty($busItem['image_string']) ? $busItem['image_string'] : BASE_URL . '/UI/gramhin-banner.jpeg'); ?>" alt="<?php echo htmlspecialchars($busItem['bus_name']); ?>">
                        </div>
                        <div class="bus-header">
                            <h3><?php echo htmlspecialchars($busItem['bus_name']); ?></h3>
                            <span class="bus-number"><?php echo htmlspecialchars($busItem['bus_number']); ?></span>
                        </div>
                        <div class="bus-route">
                            <div class="route-point">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($busItem['route_from']); ?></span>
                            </div>
                            <div class="route-arrow"><i class="fas fa-arrow-right"></i></div>
                            <div class="route-point">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($busItem['route_to']); ?></span>
                            </div>
                        </div>
                        <div class="bus-details">
                            <div class="detail-item price">Fare: Rs. <?php echo number_format((float)$busItem['price'], 2); ?></div>
                        </div>
                        <div class="bus-card-actions">
                            <a href="<?php echo BASE_URL; ?>/pages/public/bus_details.php?id=<?php echo (int)$busItem['id']; ?>" class="btn-secondary">View Details</a>
                            <?php if (isLoggedIn()): ?>
                                <a href="<?php echo BASE_URL; ?>/pages/user/makereservation.php?bus_id=<?php echo (int)$busItem['id']; ?>" class="btn-book">Reserve Seat</a>
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>/pages/public/login.php" class="btn-book">Login to Reserve</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../UI/components/Footer.php'; ?>
