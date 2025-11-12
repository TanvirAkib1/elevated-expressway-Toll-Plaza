<?php
require_once '../config/database.php';
startSession();

if (!isOperatorLoggedIn()) {
    header('Location: login.php');
    exit();
}

$operator_id = $_SESSION['operator_id'];

// Get operator details
try {
    $stmt = $pdo->prepare("SELECT * FROM Operator WHERE OperatorID = ?");
    $stmt->execute([$operator_id]);
    $operator = $stmt->fetch();
    
    if (!$operator) {
        session_destroy();
        header('Location: login.php');
        exit();
    }
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

// Get today's statistics for this operator
try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as today_transactions,
            COALESCE(SUM(Amount), 0) as today_revenue
        FROM Toll_Transaction 
        WHERE OperatorID = ? AND DATE(TxnDateTime) = CURDATE()
    ");
    $stmt->execute([$operator_id]);
    $today_stats = $stmt->fetch();
    
    // Get total statistics for this operator
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            COALESCE(SUM(Amount), 0) as total_revenue
        FROM Toll_Transaction 
        WHERE OperatorID = ?
    ");
    $stmt->execute([$operator_id]);
    $total_stats = $stmt->fetch();
    
    // Get toll rates
    $stmt = $pdo->query("SELECT * FROM Toll_Rate ORDER BY VehicleType");
    $toll_rates = $stmt->fetchAll();
    
    // Get recent transactions
    $stmt = $pdo->prepare("
        SELECT 
            tt.TransactionID,
            tt.TxnDateTime,
            tt.Amount,
            v.VehicleNumber,
            v.Type as VehicleType,
            tr.VehicleType as RateType
        FROM Toll_Transaction tt
        JOIN Vehicle v ON tt.VehicleID = v.VehicleID
        JOIN Toll_Rate tr ON tt.RateID = tr.RateID
        WHERE tt.OperatorID = ?
        ORDER BY tt.TxnDateTime DESC
        LIMIT 5
    ");
    $stmt->execute([$operator_id]);
    $recent_transactions = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

// Vehicle type display names
$vehicleTypeNames = [
    'motorcycle' => 'Motorcycle/CNG',
    'car' => 'Private Car',
    'microbus' => 'Microbus',
    'bus' => 'Bus',
    'truck' => 'Truck',
    'trailer' => 'Trailer/Heavy Vehicle'
];

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_number = trim($_POST['vehicle_number'] ?? '');
    $vehicle_type = $_POST['vehicle_type'] ?? '';
    $owner_name = trim($_POST['owner_name'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'Cash';
    $rate_id = $_POST['rate_id'] ?? '';

    if (empty($vehicle_number) || empty($vehicle_type) || empty($owner_name) || empty($rate_id)) {
        $error_message = 'All fields are required.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Check if vehicle exists
            $stmt = $pdo->prepare("SELECT VehicleID FROM Vehicle WHERE VehicleNumber = ?");
            $stmt->execute([$vehicle_number]);
            $existing_vehicle = $stmt->fetch();
            
            if ($existing_vehicle) {
                $vehicle_id = $existing_vehicle['VehicleID'];
            } else {
                // Insert new vehicle
                $stmt = $pdo->prepare("
                    INSERT INTO Vehicle (VehicleNumber, Type, OwnerName) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$vehicle_number, $vehicle_type, $owner_name]);
                $vehicle_id = $pdo->lastInsertId();
            }
            
            // Get toll rate amount
            $stmt = $pdo->prepare("SELECT Amount FROM Toll_Rate WHERE RateID = ?");
            $stmt->execute([$rate_id]);
            $rate = $stmt->fetch();
            
            if (!$rate) {
                throw new Exception('Invalid toll rate selected.');
            }
            
            // Insert toll transaction
            $stmt = $pdo->prepare("
                INSERT INTO Toll_Transaction (VehicleID, OperatorID, RateID, Amount, PaymentMethod, TxnDateTime) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$vehicle_id, $operator_id, $rate_id, $rate['Amount'], $payment_method]);
            
            $pdo->commit();
            $success_message = 'Transaction recorded successfully! Amount: ৳' . number_format($rate['Amount']);
            
            // Refresh statistics
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as today_transactions,
                    COALESCE(SUM(Amount), 0) as today_revenue
                FROM Toll_Transaction 
                WHERE OperatorID = ? AND DATE(TxnDateTime) = CURDATE()
            ");
            $stmt->execute([$operator_id]);
            $today_stats = $stmt->fetch();
            
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_transactions,
                    COALESCE(SUM(Amount), 0) as total_revenue
                FROM Toll_Transaction 
                WHERE OperatorID = ?
            ");
            $stmt->execute([$operator_id]);
            $total_stats = $stmt->fetch();
            
            // Refresh recent transactions
            $stmt = $pdo->prepare("
                SELECT 
                    tt.TransactionID,
                    tt.TxnDateTime,
                    tt.Amount,
                    v.VehicleNumber,
                    v.Type as VehicleType,
                    tr.VehicleType as RateType
                FROM Toll_Transaction tt
                JOIN Vehicle v ON tt.VehicleID = v.VehicleID
                JOIN Toll_Rate tr ON tt.RateID = tr.RateID
                WHERE tt.OperatorID = ?
                ORDER BY tt.TxnDateTime DESC
                LIMIT 5
            ");
            $stmt->execute([$operator_id]);
            $recent_transactions = $stmt->fetchAll();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = 'Error processing transaction: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operator Dashboard - Elevated Express</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff6b35;
            --secondary-color: #f7931e;
            --accent-color: #ff8c42;
            --dark-color: #2c3e50;
            --light-color: #ffffff;
            --gray-color: #7f8c8d;
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            min-height: 100vh;
            padding: 2rem;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .operator-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .operator-avatar {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .operator-details h2 {
            margin: 0;
            font-size: 1.5rem;
        }

        .operator-details p {
            margin: 0.2rem 0 0 0;
            opacity: 0.9;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .dashboard-content {
            padding: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            border-top: 4px solid var(--primary-color);
        }

        .stat-card:nth-child(2) { border-top-color: var(--secondary-color); }
        .stat-card:nth-child(3) { border-top-color: var(--accent-color); }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            color: var(--gray-color);
            font-weight: 500;
        }

        .main-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            color: var(--dark-color);
        }

        .section-header h3 {
            margin: 0;
            font-size: 1.5rem;
        }

        .vehicle-entry-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark-color);
        }

        .form-group input,
        .form-group select {
            padding: 1rem;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .amount-display {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            margin: 1rem 0;
        }

        .amount-display h4 {
            margin: 0 0 0.5rem 0;
            font-size: 1.2rem;
        }

        .amount-display .amount {
            font-size: 2rem;
            font-weight: 700;
        }

        .submit-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
            width: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .recent-transactions {
            margin-top: 2rem;
        }

        .transaction-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .transaction-table th,
        .transaction-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        .transaction-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: var(--dark-color);
        }

        .transaction-table tr:hover {
            background: #f8f9fa;
        }

        .success-message,
        .error-message {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .dashboard-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }

            .vehicle-entry-form {
                grid-template-columns: 1fr;
            }

            .transaction-table {
                font-size: 0.9rem;
            }

            .transaction-table th,
            .transaction-table td {
                padding: 0.8rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div class="operator-info">
                <div class="operator-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="operator-details">
                    <h2><?php echo htmlspecialchars($operator['Name']); ?></h2>
                    <p>Operator ID: #<?php echo $operator['OperatorID']; ?></p>
                    <p><?php echo htmlspecialchars($operator['Position'] ?? 'Toll Operator'); ?></p>
                </div>
            </div>
            <button class="logout-btn" onclick="logout()">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>

        <div class="dashboard-content">
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo number_format($today_stats['today_transactions']); ?></h3>
                    <p>Today's Transactions</p>
                </div>
                <div class="stat-card">
                    <h3>৳<?php echo number_format($today_stats['today_revenue']); ?></h3>
                    <p>Today's Revenue</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo number_format($total_stats['total_transactions']); ?></h3>
                    <p>Total Transactions</p>
                </div>
            </div>

            <!-- Vehicle Entry Form -->
            <div class="main-section">
                <div class="section-header">
                    <i class="fas fa-car" style="font-size: 1.5rem; color: var(--primary-color);"></i>
                    <h3>Vehicle Entry & Toll Collection</h3>
                </div>

                <?php if ($success_message): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="vehicle-form">
                    <div class="vehicle-entry-form">
                        <div class="form-group">
                            <label for="vehicle_number">Vehicle Number</label>
                            <input type="text" id="vehicle_number" name="vehicle_number" required 
                                   placeholder="e.g., DHA-GA-11-1234" style="text-transform: uppercase;">
                        </div>
                        <div class="form-group">
                            <label for="vehicle_type">Vehicle Type</label>
                            <select id="vehicle_type" name="vehicle_type" required onchange="updateTollRates()">
                                <option value="">Select Vehicle Type</option>
                                <option value="motorcycle">Motorcycle/CNG</option>
                                <option value="car">Private Car</option>
                                <option value="microbus">Microbus</option>
                                <option value="bus">Bus</option>
                                <option value="truck">Truck</option>
                                <option value="trailer">Trailer/Heavy Vehicle</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="owner_name">Owner Name</label>
                            <input type="text" id="owner_name" name="owner_name" required 
                                   placeholder="Vehicle owner's name">
                        </div>
                        <div class="form-group">
                            <label for="payment_method">Payment Method</label>
                            <select id="payment_method" name="payment_method">
                                <option value="Cash">Cash</option>
                                <option value="Card">Card</option>
                                <option value="Mobile Banking">Mobile Banking</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label for="rate_id">Toll Rate</label>
                            <select id="rate_id" name="rate_id" required onchange="updateAmount()">
                                <option value="">Select toll rate</option>
                                <?php foreach ($toll_rates as $rate): ?>
                                    <option value="<?php echo $rate['RateID']; ?>" 
                                            data-amount="<?php echo $rate['Amount']; ?>"
                                            data-type="<?php echo $rate['VehicleType']; ?>">
                                        <?php echo $vehicleTypeNames[$rate['VehicleType']] ?? $rate['VehicleType']; ?> - 
                                        ৳<?php echo number_format($rate['Amount']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="amount-display" id="amount-display" style="display: none;">
                        <h4>Toll Amount</h4>
                        <div class="amount" id="toll-amount">৳0</div>
                    </div>

                    <button type="submit" class="submit-btn" id="submit-btn" disabled>
                        <i class="fas fa-money-bill-wave"></i> Process Toll Payment
                    </button>
                </form>
            </div>

            <!-- Recent Transactions -->
            <div class="main-section recent-transactions">
                <div class="section-header">
                    <i class="fas fa-history" style="font-size: 1.5rem; color: var(--primary-color);"></i>
                    <h3>Recent Transactions</h3>
                </div>

                <?php if (empty($recent_transactions)): ?>
                    <p style="text-align: center; color: var(--gray-color); padding: 2rem;">
                        No transactions yet. Start processing toll payments to see them here.
                    </p>
                <?php else: ?>
                    <table class="transaction-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Time</th>
                                <th>Vehicle Number</th>
                                <th>Vehicle Type</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_transactions as $transaction): ?>
                                <tr>
                                    <td><strong>#<?php echo $transaction['TransactionID']; ?></strong></td>
                                    <td><?php echo date('H:i:s', strtotime($transaction['TxnDateTime'])); ?></td>
                                    <td><?php echo htmlspecialchars($transaction['VehicleNumber']); ?></td>
                                    <td><?php echo $vehicleTypeNames[$transaction['RateType']] ?? $transaction['RateType']; ?></td>
                                    <td><strong>৳<?php echo number_format($transaction['Amount']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function updateTollRates() {
            const vehicleType = document.getElementById('vehicle_type').value;
            const rateSelect = document.getElementById('rate_id');
            
            // Reset rate selection
            rateSelect.value = '';
            
            // Hide/show rate options based on vehicle type
            Array.from(rateSelect.options).forEach(option => {
                if (option.value === '') return;
                
                const rateType = option.dataset.type;
                if (vehicleType === '' || vehicleType === rateType) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
            
            updateAmount();
        }
        
        function updateAmount() {
            const rateSelect = document.getElementById('rate_id');
            const selectedOption = rateSelect.options[rateSelect.selectedIndex];
            const amountDisplay = document.getElementById('amount-display');
            const tollAmount = document.getElementById('toll-amount');
            const submitBtn = document.getElementById('submit-btn');
            
            if (selectedOption && selectedOption.dataset.amount) {
                const amount = parseInt(selectedOption.dataset.amount);
                tollAmount.textContent = '৳' + amount.toLocaleString();
                amountDisplay.style.display = 'block';
                
                // Check if all required fields are filled
                checkFormValidity();
            } else {
                amountDisplay.style.display = 'none';
                submitBtn.disabled = true;
            }
        }
        
        function checkFormValidity() {
            const form = document.getElementById('vehicle-form');
            const submitBtn = document.getElementById('submit-btn');
            const requiredFields = form.querySelectorAll('[required]');
            
            let isValid = true;
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                }
            });
            
            submitBtn.disabled = !isValid;
        }
        
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../index.html';
            }
        }
        
        // Add event listeners for form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('vehicle-form');
            const inputs = form.querySelectorAll('input, select');
            
            inputs.forEach(input => {
                input.addEventListener('input', checkFormValidity);
                input.addEventListener('change', checkFormValidity);
            });
            
            // Auto-uppercase vehicle number
            document.getElementById('vehicle_number').addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        });
    </script>
</body>
</html>