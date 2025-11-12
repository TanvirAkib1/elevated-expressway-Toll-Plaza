<?php
require_once dirname(dirname(__DIR__)) . '/config/database.php';
startSession();

if (!isAdminLoggedIn()) {
    exit('Unauthorized');
}

try {
    $stmt = $pdo->prepare("SELECT * FROM Toll_Rate ORDER BY Amount ASC");
    $stmt->execute();
    $rates = $stmt->fetchAll();
} catch (PDOException $e) {
    echo '<div class="alert alert-error">Error: ' . $e->getMessage() . '</div>';
    exit();
}

// Vehicle type display names
$vehicleTypes = [
    'motorcycle' => 'Motorcycle/CNG',
    'car' => 'Private Car',
    'microbus' => 'Microbus',
    'bus' => 'Bus',
    'truck' => 'Truck',
    'trailer' => 'Trailer/Heavy Vehicle'
];

// Vehicle type icons
$vehicleIcons = [
    'motorcycle' => 'fas fa-motorcycle',
    'car' => 'fas fa-car',
    'microbus' => 'fas fa-bus-alt',
    'bus' => 'fas fa-bus',
    'truck' => 'fas fa-truck',
    'trailer' => 'fas fa-trailer'
];
?>

<style>
    .rates-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-top: 1rem;
    }
    
    .rate-card {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 15px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .rate-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        border-color: #3498db;
    }
    
    .rate-card i {
        font-size: 2.5rem;
        color: #3498db;
        margin-bottom: 1rem;
    }
    
    .rate-card h3 {
        font-size: 1.3rem;
        font-weight: 600;
        margin-bottom: 1rem;
        color: #2c3e50;
    }
    
    .rate-amount {
        font-size: 2.5rem;
        font-weight: 700;
        color: #f39c12;
        margin-bottom: 1rem;
    }
    
    .rate-id {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: #e9ecef;
        color: #6c757d;
        padding: 0.3rem 0.6rem;
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .no-rates {
        text-align: center;
        padding: 3rem;
        color: #7f8c8d;
        font-size: 1.1rem;
    }
    
    .rates-summary {
        margin-top: 2rem;
        padding: 1.5rem;
        background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
        color: white;
        border-radius: 15px;
        text-align: center;
    }
    
    .rates-summary h4 {
        margin-bottom: 1rem;
        font-size: 1.3rem;
    }
    
    .summary-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .summary-stat {
        background: rgba(255,255,255,0.1);
        padding: 1rem;
        border-radius: 10px;
    }
    
    .summary-stat h5 {
        font-size: 1.8rem;
        margin-bottom: 0.5rem;
        color: #f39c12;
    }
    
    @media (max-width: 768px) {
        .rates-grid {
            grid-template-columns: 1fr;
        }
        
        .summary-stats {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php if (empty($rates)): ?>
    <div class="no-rates">
        <i class="fas fa-money-bill-wave" style="font-size: 3rem; color: #bdc3c7; margin-bottom: 1rem;"></i>
        <p>No toll rates configured. Add the first toll rate using the form above.</p>
    </div>
<?php else: ?>
    <div class="rates-grid">
        <?php foreach ($rates as $rate): ?>
            <div class="rate-card">
                <div class="rate-id">#<?php echo $rate['RateID']; ?></div>
                <i class="<?php echo $vehicleIcons[$rate['VehicleType']] ?? 'fas fa-car'; ?>"></i>
                <h3><?php echo $vehicleTypes[$rate['VehicleType']] ?? $rate['VehicleType']; ?></h3>
                <div class="rate-amount">৳<?php echo number_format($rate['Amount']); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php
    // Calculate summary statistics
    $totalRates = count($rates);
    $minRate = min(array_column($rates, 'Amount'));
    $maxRate = max(array_column($rates, 'Amount'));
    $avgRate = array_sum(array_column($rates, 'Amount')) / $totalRates;
    ?>
    
    <div class="rates-summary">
        <h4><i class="fas fa-chart-pie"></i> Toll Rates Summary</h4>
        <div class="summary-stats">
            <div class="summary-stat">
                <h5><?php echo $totalRates; ?></h5>
                <p>Total Vehicle Types</p>
            </div>
            <div class="summary-stat">
                <h5>৳<?php echo number_format($minRate); ?></h5>
                <p>Minimum Rate</p>
            </div>
            <div class="summary-stat">
                <h5>৳<?php echo number_format($maxRate); ?></h5>
                <p>Maximum Rate</p>
            </div>
            <div class="summary-stat">
                <h5>৳<?php echo number_format($avgRate); ?></h5>
                <p>Average Rate</p>
            </div>
        </div>
    </div>
<?php endif; ?>