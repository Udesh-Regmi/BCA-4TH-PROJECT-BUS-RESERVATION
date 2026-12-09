<?php
// PAGES/ADMIN/BUSES/EDIT.PHP
require_once '../../../config/database.php';
require_once '../../../config/constants.php';
require_once '../../../includes/session.php';
require_once '../../../includes/functions.php';
require_once '../../../models/Bus.php';
require_once '../../../middleware/admin.php';

$busId = $_GET['id'] ?? null;
if (!$busId) {
    redirect(BASE_URL . '/pages/admin/buses/index.php');
}

$database = new Database();
$db = $database->getConnection();
$bus = new Bus($db);

$busData = $bus->getById($busId);
if (!$busData) {
    redirect(BASE_URL . '/pages/admin/buses/index.php');
}

$pageTitle = "Edit Bus - " . SITE_NAME;
$additionalCSS = "admin.css";
include '../../../UI/components/Header.php';
include '../../../UI/components/Navbar.php';
include '../../../UI/components/Alert.php';
?>

<div class="dashboard-layout">
    <?php include '../../../UI/components/Sidebar.php'; ?>
    
    <main class="dashboard-content">
        <h1>Edit Bus</h1>
        
        <div class="form-card">
            <form method="POST" action="<?php echo BASE_URL; ?>/controllers/BusController.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo $busData['id']; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="bus_number">Bus Number</label>
                        <input type="text" id="bus_number" name="bus_number" value="<?php echo $busData['bus_number']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bus_name">Bus Name</label>
                        <input type="text" id="bus_name" name="bus_name" value="<?php echo $busData['bus_name']; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="route_from">Route From</label>
                        <input type="text" id="route_from" name="route_from" value="<?php echo $busData['route_from']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="route_to">Route To</label>
                        <input type="text" id="route_to" name="route_to" value="<?php echo $busData['route_to']; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_time">Departure Time</label>
                        <input type="time" id="departure_time" name="departure_time" value="<?php echo $busData['departure_time']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_time">Arrival Time</label>
                        <input type="time" id="arrival_time" name="arrival_time" value="<?php echo $busData['arrival_time']; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="total_seats">Total Seats</label>
                        <input type="number" id="total_seats" name="total_seats" value="<?php echo $busData['total_seats']; ?>" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="available_seats">Available Seats</label>
                        <input type="number" id="available_seats" name="available_seats" value="<?php echo $busData['available_seats']; ?>" min="0" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Price (Rs)</label>
                        <input type="number" id="price" name="price" step="0.01" value="<?php echo $busData['price']; ?>" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="active" <?php echo $busData['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $busData['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="image_string">Image URL</label>
                        <input type="text" id="image_string" name="image_string" value="<?php echo htmlspecialchars($busData['image_string'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="company_name">Bus Company (e.g., Tata, Toyota)</label>
                        <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($busData['company_name'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="bus_model">Bus Model</label>
                        <input type="text" id="bus_model" name="bus_model" value="<?php echo htmlspecialchars($busData['bus_model'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="bus_made_year">Made Year</label>
                        <input type="number" id="bus_made_year" name="bus_made_year" min="1980" max="2100" value="<?php echo htmlspecialchars($busData['bus_made_year'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="driver_name">Driver Name</label>
                        <input type="text" id="driver_name" name="driver_name" value="<?php echo htmlspecialchars($busData['driver_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="driver_contact">Driver Contact</label>
                        <input type="text" id="driver_contact" name="driver_contact" value="<?php echo htmlspecialchars($busData['driver_contact'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="conductor_name">Conductor Name</label>
                        <input type="text" id="conductor_name" name="conductor_name" value="<?php echo htmlspecialchars($busData['conductor_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="conductor_contact">Conductor Contact</label>
                        <input type="text" id="conductor_contact" name="conductor_contact" value="<?php echo htmlspecialchars($busData['conductor_contact'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Bus Description / Catalog Info</label>
                    <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($busData['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="route_stops">Route Stops (comma separated)</label>
                    <textarea id="route_stops" name="route_stops" rows="2"><?php echo htmlspecialchars($busData['route_stops'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="break_stops">Break Stops / Hotels</label>
                    <textarea id="break_stops" name="break_stops" rows="2"><?php echo htmlspecialchars($busData['break_stops'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="journey_attractions">Journey Attractions / Recommendations</label>
                    <textarea id="journey_attractions" name="journey_attractions" rows="2"><?php echo htmlspecialchars($busData['journey_attractions'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Update Bus</button>
                    <a href="index.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>

<?php include '../../../UI/components/Footer.php'; ?>
