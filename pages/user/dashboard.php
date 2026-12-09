<?php
// PAGES/USER/DASHBOARD.PHP
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/session.php';
require_once '../../includes/functions.php';
require_once '../../models/Reservation.php';
require_once '../../algorithm/BusRecommendation.php';
require_once '../../middleware/auth.php';

$database = new Database();
$db = $database->getConnection();
$reservation = new Reservation($db);

$userReservations = $reservation->getByUserId($_SESSION['user_id']);
$totalReservations = count($userReservations);
$activeReservations = count(array_filter($userReservations, fn($r) => $r['status'] === 'confirmed'));

$recommendedBuses = [];
try {
    $recommendationEngine = new BusRecommendation($db);
    $recommendedBuses = $recommendationEngine->recommendForUser((int) $_SESSION['user_id'], 4);
} catch (Throwable $e) {
    error_log('Dashboard recommendation error: ' . $e->getMessage());
    $recommendedBuses = [];
}

$pageTitle = "User Dashboard - " . SITE_NAME;
$additionalCSS = "user.css";  // Loads UI/css/user.css
include '../../UI/components/Header.php';
include '../../UI/components/Navbar.php';
include '../../UI/components/Alert.php';
?>

<div class="dashboard-layout">
    <?php include '../../UI/components/Sidebar.php'; ?>
    
    <main class="dashboard-content">
        <h1 class="user-welcome-message">Welcome, <?php echo $_SESSION['user_name']; ?>!</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-ticket-alt"></i>
                <div class="stat-info">
                    <h3><?php echo $totalReservations; ?></h3>
                    <p>Total Reservations</p>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <div class="stat-info">
                    <h3><?php echo $activeReservations; ?></h3>
                    <p>Active Bookings</p>
                </div>
            </div>
        </div>
        
        <div class="recent-section">
            <h2>Recommended For You</h2>
            <hr>
            <div class="bus-grid">
                <?php if (empty($recommendedBuses)): ?>
                    <p class="no-data">No recommendations yet. Book a trip to get personalized suggestions.</p>
                <?php else: ?>
                    <?php foreach ($recommendedBuses as $rec): ?>
                        <div class="bus-card">
                            <div class="bus-header">
                                <h3><?php echo htmlspecialchars($rec['bus_name']); ?></h3>
                                <span class="bus-number"><?php echo htmlspecialchars($rec['bus_number']); ?></span>
                            </div>
                            <div class="bus-route">
                                <div class="route-point">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($rec['route_from']); ?></span>
                                </div>
                                <div class="route-arrow">→</div>
                                <div class="route-point">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($rec['route_to']); ?></span>
                                </div>
                            </div>
                            <div class="detail-box">
                                <div class="bus-details">
                                    <div class="detail-item">
                                        <i class="fas fa-clock"></i>
                                        <span><?php echo formatTime($rec['departure_time']); ?></span>
                                    </div>
                                    <div class="detail-item price">
                                        Rs. <span><?php echo number_format((float) $rec['price'], 2); ?></span>
                                    </div>
                                </div>
                                <div class="bus-details">
                                    <div class="detail-item">
                                        <i class="fas fa-star"></i>
                                        <span><?php echo htmlspecialchars(implode(' • ', array_slice($rec['reasons'], 0, 2))); ?></span>
                                    </div>
                                </div>
                            </div>
                            <a href="<?php echo BASE_URL; ?>/pages/user/makereservation.php?bus_id=<?php echo (int) $rec['id']; ?>" class="btn-book">Book Now</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="recent-section">
            <h2>Recent Reservations</h2>
            <hr>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Bus No:</th>
                            <th>Bus</th>
                            <th>Route</th>
                            <th>Date</th>
                            <th>Seat No.</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($userReservations)): ?>
                            <tr><td colspan="6" class="text-center">No reservations found</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($userReservations, 0, 5) as $res): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($res['bus_number']); ?></td>
                                    <td><?php echo htmlspecialchars($res['bus_name']); ?></td>
                                    <td><?php echo htmlspecialchars($res['route_from']) . ' → ' . htmlspecialchars($res['route_to']); ?></td>
                                    <td><?php echo formatDate($res['booking_date']); ?></td>
                                    <td><?php echo htmlspecialchars($res['seat_number']); ?></td>
                                    <td><span class="badge badge-<?php echo htmlspecialchars($res['status']); ?>"><?php echo ucfirst(htmlspecialchars($res['status'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include '../../UI/components/Footer.php'; ?>