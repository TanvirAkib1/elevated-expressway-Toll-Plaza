<?php
require_once dirname(dirname(__DIR__)) . '/config/database.php';
startSession();

if (!isAdminLoggedIn()) {
    exit('Unauthorized');
}

// Get date filter
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

try {
    // Today's transactions with details
    $stmt = $pdo->prepare("
        SELECT 
            tt.TransactionID,
            tt.TxnDateTime,
            tt.Amount,
            tt.PaymentMethod,
            v.VehicleNumber,
            v.Type as VehicleType,
            v.OwnerName,
            o.Name as OperatorName,
            tr.VehicleType as RateType
        FROM Toll_Transaction tt
        JOIN Vehicle v ON tt.VehicleID = v.VehicleID
        JOIN Operator o ON tt.OperatorID = o.OperatorID
        JOIN Toll_Rate tr ON tt.RateID = tr.RateID
        WHERE DATE(tt.TxnDateTime) = ?
        ORDER BY tt.TxnDateTime DESC
    ");
    $stmt->execute([$date_filter]);
    $transactions = $stmt->fetchAll();
    
    // Summary statistics for the selected date
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(Amount) as total_revenue,
            AVG(Amount) as avg_amount,
            MIN(Amount) as min_amount,
            MAX(Amount) as max_amount
        FROM Toll_Transaction 
        WHERE DATE(TxnDateTime) = ?
    ");
    $stmt->execute([$date_filter]);
    $summary = $stmt->fetch();
    
    // Vehicle type breakdown
    $stmt = $pdo->prepare("
        SELECT 
            tr.VehicleType,
            COUNT(*) as count,
            SUM(tt.Amount) as revenue
        FROM Toll_Transaction tt
        JOIN Toll_Rate tr ON tt.RateID = tr.RateID
        WHERE DATE(tt.TxnDateTime) = ?
        GROUP BY tr.VehicleType
        ORDER BY revenue DESC
    ");
    $stmt->execute([$date_filter]);
    $vehicle_breakdown = $stmt->fetchAll();
    
    // Hourly breakdown
    $stmt = $pdo->prepare("
        SELECT 
            HOUR(TxnDateTime) as hour,
            COUNT(*) as count,
            SUM(Amount) as revenue
        FROM Toll_Transaction 
        WHERE DATE(TxnDateTime) = ?
        GROUP BY HOUR(TxnDateTime)
        ORDER BY hour
    ");
    $stmt->execute([$date_filter]);
    $hourly_breakdown = $stmt->fetchAll();
    
    // Operator performance
    $stmt = $pdo->prepare("
        SELECT 
            o.Name as operator_name,
            o.OperatorID,
            COUNT(*) as transactions,
            SUM(tt.Amount) as revenue
        FROM Toll_Transaction tt
        JOIN Operator o ON tt.OperatorID = o.OperatorID
        WHERE DATE(tt.TxnDateTime) = ?
        GROUP BY o.OperatorID
        ORDER BY revenue DESC
    ");
    $stmt->execute([$date_filter]);
    $operator_performance = $stmt->fetchAll();
    
} catch (PDOException $e) {
    echo '<div class="alert alert-error">Error: ' . $e->getMessage() . '</div>';
    exit();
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
?>

<style>
    .reports-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .date-filter {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .date-filter input {
        padding: 0.8rem;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        font-size: 1rem;
    }
    
    .date-filter button {
        padding: 0.8rem 1.5rem;
        background: #3498db;
        color: white;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 500;
    }
    
    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3rem;
    }
    
    .summary-card {
        background: white;
        padding: 1.5rem;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        text-align: center;
        border-top: 4px solid #3498db;
    }
    
    .summary-card:nth-child(2) { border-top-color: #27ae60; }
    .summary-card:nth-child(3) { border-top-color: #f39c12; }
    .summary-card:nth-child(4) { border-top-color: #e74c3c; }
    .summary-card:nth-child(5) { border-top-color: #9b59b6; }
    
    .summary-card h3 {
        font-size: 2rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 0.5rem;
    }
    
    .summary-card p {
        color: #7f8c8d;
        font-weight: 500;
    }
    
    .reports-sections {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }
    
    .report-section {
        background: white;
        padding: 1.5rem;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    
    .report-section h3 {
        color: #2c3e50;
        margin-bottom: 1.5rem;
        font-size: 1.3rem;
    }
    
    .breakdown-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.8rem;
        background: #f8f9fa;
        border-radius: 10px;
        margin-bottom: 0.8rem;
    }
    
    .breakdown-item:last-child {
        margin-bottom: 0;
    }
    
    .breakdown-name {
        font-weight: 500;
        color: #2c3e50;
    }
    
    .breakdown-stats {
        text-align: right;
    }
    
    .breakdown-count {
        font-size: 0.9rem;
        color: #7f8c8d;
    }
    
    .breakdown-revenue {
        font-weight: 600;
        color: #27ae60;
    }
    
    .transactions-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }
    
    .transactions-table th,
    .transactions-table td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid #e9ecef;
    }
    
    .transactions-table th {
        background: #f8f9fa;
        font-weight: 600;
        color: #2c3e50;
    }
    
    .transactions-table tr:hover {
        background: #f8f9fa;
    }
    
    .no-data {
        text-align: center;
        padding: 3rem;
        color: #7f8c8d;
        font-size: 1.1rem;
    }
    
    @media (max-width: 768px) {
        .reports-sections {
            grid-template-columns: 1fr;
        }
        
        .reports-header {
            flex-direction: column;
            text-align: center;
        }
        
        .transactions-table {
            font-size: 0.9rem;
        }
        
        .transactions-table th,
        .transactions-table td {
            padding: 0.8rem 0.5rem;
        }
    }
</style>

<div class="reports-header">
    <h2><i class="fas fa-chart-bar"></i> Transaction Reports</h2>
    <div class="date-filter">
        <label for="report-date">Date:</label>
        <input type="date" id="report-date" value="<?php echo $date_filter; ?>">
        <button onclick="loadReportForDate()">Load Report</button>
    </div>
</div>

<?php if ($summary['total_transactions'] == 0): ?>
    <div class="no-data">
        <i class="fas fa-chart-bar" style="font-size: 3rem; color: #bdc3c7; margin-bottom: 1rem;"></i>
        <p>No transactions found for <?php echo date('F j, Y', strtotime($date_filter)); ?></p>
    </div>
<?php else: ?>
    <!-- Summary Statistics -->
    <div class="summary-grid">
        <div class="summary-card">
            <h3><?php echo number_format($summary['total_transactions']); ?></h3>
            <p>Total Transactions</p>
        </div>
        <div class="summary-card">
            <h3>৳<?php echo number_format($summary['total_revenue']); ?></h3>
            <p>Total Revenue</p>
        </div>
        <div class="summary-card">
            <h3>৳<?php echo number_format($summary['avg_amount']); ?></h3>
            <p>Average Amount</p>
        </div>
        <div class="summary-card">
            <h3>৳<?php echo number_format($summary['min_amount']); ?></h3>
            <p>Minimum Amount</p>
        </div>
        <div class="summary-card">
            <h3>৳<?php echo number_format($summary['max_amount']); ?></h3>
            <p>Maximum Amount</p>
        </div>
    </div>
    
    <!-- Breakdown Sections -->
    <div class="reports-sections">
        <!-- Vehicle Type Breakdown -->
        <div class="report-section">
            <h3><i class="fas fa-car"></i> Vehicle Type Breakdown</h3>
            <?php foreach ($vehicle_breakdown as $item): ?>
                <div class="breakdown-item">
                    <div class="breakdown-name">
                        <?php echo $vehicleTypeNames[$item['VehicleType']] ?? $item['VehicleType']; ?>
                    </div>
                    <div class="breakdown-stats">
                        <div class="breakdown-count"><?php echo $item['count']; ?> vehicles</div>
                        <div class="breakdown-revenue">৳<?php echo number_format($item['revenue']); ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Operator Performance -->
        <div class="report-section">
            <h3><i class="fas fa-users"></i> Operator Performance</h3>
            <?php if (empty($operator_performance)): ?>
                <div style="text-align: center; color: #7f8c8d; padding: 2rem;">
                    No operator data available
                </div>
            <?php else: ?>
                <?php foreach ($operator_performance as $item): ?>
                    <div class="breakdown-item">
                        <div class="breakdown-name">
                            <?php echo htmlspecialchars($item['operator_name']); ?> (#<?php echo $item['OperatorID']; ?>)
                        </div>
                        <div class="breakdown-stats">
                            <div class="breakdown-count"><?php echo $item['transactions']; ?> transactions</div>
                            <div class="breakdown-revenue">৳<?php echo number_format($item['revenue']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Detailed Transactions Table -->
    <div class="report-section" style="grid-column: 1 / -1;">
        <h3><i class="fas fa-list"></i> Detailed Transactions</h3>
        <table class="transactions-table">
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Time</th>
                    <th>Vehicle Number</th>
                    <th>Vehicle Type</th>
                    <th>Amount</th>
                    <th>Operator</th>
                    <th>Payment Method</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><strong>#<?php echo $transaction['TransactionID']; ?></strong></td>
                        <td><?php echo date('H:i:s', strtotime($transaction['TxnDateTime'])); ?></td>
                        <td><?php echo htmlspecialchars($transaction['VehicleNumber']); ?></td>
                        <td><?php echo $vehicleTypeNames[$transaction['RateType']] ?? $transaction['RateType']; ?></td>
                        <td><strong>৳<?php echo number_format($transaction['Amount']); ?></strong></td>
                        <td><?php echo htmlspecialchars($transaction['OperatorName']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['PaymentMethod'] ?? 'Cash'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script>
function loadReportForDate() {
    const date = document.getElementById('report-date').value;
    if (date) {
        // Reload the reports tab with new date
        fetch(`forms/reports.php?date=${date}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('reports-container').innerHTML = html;
            });
    }
}
</script>