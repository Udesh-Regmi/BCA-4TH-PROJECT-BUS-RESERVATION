<?php
// PAGES/ADMIN/BUSES/CREATE.PHP
require_once '../../../config/database.php';
require_once '../../../config/constants.php';
require_once '../../../includes/session.php';
require_once '../../../includes/functions.php';
require_once '../../../middleware/admin.php';

$pageTitle = "Add Bus - " . SITE_NAME;
$additionalCSS = "admin.css";
include '../../../UI/components/Header.php';
include '../../../UI/components/Navbar.php';
include '../../../UI/components/Alert.php';
?>

<div class="dashboard-layout">
    <?php include '../../../UI/components/Sidebar.php'; ?>
    
    <main class="dashboard-content">
        <h1 >Add New Bus</h1>
        
        <div class="form-card">
            <form method="POST" action="<?php echo BASE_URL; ?>/controllers/BusController.php">
                <input type="hidden" name="action" value="create">
                <div class="form-row">
                    <div class="form-group">
                        <label for="bus_number">Bus Number</label>
                        <input type="text" id="bus_number" name="bus_number" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bus_name">Bus Name</label>
                        <input type="text" id="bus_name" name="bus_name" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="route_from">Route From</label>
                        <input type="text" id="route_from" name="route_from" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="route_to">Route To</label>
                        <input type="text" id="route_to" name="route_to" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_time">Departure Time</label>
                        <input type="time" id="departure_time" name="departure_time" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_time">Arrival Time</label>
                        <input type="time" id="arrival_time" name="arrival_time" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="total_seats">Total Seats</label>
                        <input type="number" id="total_seats" name="total_seats" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price (Rs)</label>
                        <input type="number" id="price" name="price" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="image_string">Image URL</label>
                        <input type="text" id="image_string" name="image_string" placeholder="https://...">
                    </div>
                    <div class="form-group">
                        <label for="company_name">Bus Company (e.g., Tata, Toyota)</label>
                        <input type="text" id="company_name" name="company_name">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="bus_model">Bus Model</label>
                        <input type="text" id="bus_model" name="bus_model">
                    </div>
                    <div class="form-group">
                        <label for="bus_made_year">Made Year</label>
                        <input type="number" id="bus_made_year" name="bus_made_year" min="1980" max="2100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="driver_name">Driver Name</label>
                        <input type="text" id="driver_name" name="driver_name">
                    </div>
                    <div class="form-group">
                        <label for="driver_contact">Driver Contact</label>
                        <input type="text" id="driver_contact" name="driver_contact">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="conductor_name">Conductor Name</label>
                        <input type="text" id="conductor_name" name="conductor_name">
                    </div>
                    <div class="form-group">
                        <label for="conductor_contact">Conductor Contact</label>
                        <input type="text" id="conductor_contact" name="conductor_contact">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Bus Description / Catalog Info</label>
                    <textarea id="description" name="description" rows="3" placeholder="Comfort, facilities, AC, luggage, etc."></textarea>
                </div>
                <div class="form-group">
                    <label for="route_stops">Route Stops (comma separated)</label>
                    <textarea id="route_stops" name="route_stops" rows="2" placeholder="Kalanki, Mugling, ..."></textarea>
                </div>
                <div class="form-group">
                    <label for="break_stops">Break Stops / Hotels</label>
                    <textarea id="break_stops" name="break_stops" rows="2" placeholder="Highway hotel at Mugling, tea stop at..."></textarea>
                </div>
                <div class="form-group">
                    <label for="journey_attractions">Journey Attractions / Recommendations</label>
                    <textarea id="journey_attractions" name="journey_attractions" rows="2" placeholder="Hiking trails, temples, river views, scenic spots..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit-admin">Add Bus</button>
                    <a href="index.php" class="btn-secondary-admin">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>

<?php include '../../../UI/components/Footer.php'; ?>
