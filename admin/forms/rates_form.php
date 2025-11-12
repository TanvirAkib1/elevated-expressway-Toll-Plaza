<?php
require_once dirname(dirname(__DIR__)) . '/config/database.php';
startSession();

if (!isAdminLoggedIn()) {
    exit('Unauthorized');
}

$message = '';

if ($_POST) {
    $vehicleType = trim($_POST['vehicle_type']);
    $amount = trim($_POST['amount']);
    
    if (empty($vehicleType) || empty($amount)) {
        $message = '<div class="alert alert-error">Please fill in all fields</div>';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $message = '<div class="alert alert-error">Please enter a valid amount</div>';
    } else {
        try {
            // Check if vehicle type already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Toll_Rate WHERE VehicleType = ?");
            $stmt->execute([$vehicleType]);
            
            if ($stmt->fetchColumn() > 0) {
                // Update existing rate
                $stmt = $pdo->prepare("UPDATE Toll_Rate SET Amount = ? WHERE VehicleType = ?");
                $stmt->execute([$amount, $vehicleType]);
                $message = '<div class="alert alert-success">Toll rate updated successfully!</div>';
            } else {
                // Insert new rate
                $stmt = $pdo->prepare("INSERT INTO Toll_Rate (VehicleType, Amount) VALUES (?, ?)");
                $stmt->execute([$vehicleType, $amount]);
                $message = '<div class="alert alert-success">New toll rate added successfully!</div>';
            }
            
            // Clear form data
            $_POST = [];
        } catch (PDOException $e) {
            $message = '<div class="alert alert-error">Error: ' . $e->getMessage() . '</div>';
        }
    }
}
?>

<style>
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #2c3e50;
        font-weight: 500;
    }
    
    .form-group input,
    .form-group select {
        width: 100%;
        padding: 1rem;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        font-size: 1rem;
        transition: border-color 0.3s ease;
    }
    
    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #f39c12;
    }
    
    .submit-btn {
        padding: 1rem 2rem;
        background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
    }
    
    .alert {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-weight: 500;
    }
    
    .alert-success {
        background: #d5f4e6;
        color: #27ae60;
        border: 1px solid #27ae60;
    }
    
    .alert-error {
        background: #ffeaea;
        color: #e74c3c;
        border: 1px solid #e74c3c;
    }
    
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php echo $message; ?>

<form method="POST">
    <div class="form-grid">
        <div class="form-group">
            <label for="vehicle_type">Vehicle Type *</label>
            <select id="vehicle_type" name="vehicle_type" required>
                <option value="">Select Vehicle Type</option>
                <option value="motorcycle" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'motorcycle') ? 'selected' : ''; ?>>Motorcycle/CNG</option>
                <option value="car" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'car') ? 'selected' : ''; ?>>Private Car</option>
                <option value="microbus" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'microbus') ? 'selected' : ''; ?>>Microbus</option>
                <option value="bus" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'bus') ? 'selected' : ''; ?>>Bus</option>
                <option value="truck" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'truck') ? 'selected' : ''; ?>>Truck</option>
                <option value="trailer" <?php echo (isset($_POST['vehicle_type']) && $_POST['vehicle_type'] == 'trailer') ? 'selected' : ''; ?>>Trailer/Heavy Vehicle</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="amount">Toll Amount (৳) *</label>
            <input type="number" id="amount" name="amount" min="1" step="1" required 
                   placeholder="Enter amount in Taka"
                   value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>">
        </div>
    </div>
    
    <button type="submit" class="submit-btn">
        <i class="fas fa-money-bill-wave"></i> Add/Update Toll Rate
    </button>
</form>

<div style="margin-top: 2rem; padding: 1rem; background: #fff3cd; border: 1px solid #ffc107; border-radius: 10px; color: #856404;">
    <i class="fas fa-info-circle"></i> 
    <strong>Note:</strong> If a toll rate for the selected vehicle type already exists, it will be updated with the new amount.
</div>