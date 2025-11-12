<?php
require_once dirname(dirname(__DIR__)) . '/config/database.php';
startSession();

if (!isAdminLoggedIn()) {
    exit('Unauthorized');
}

try {
    $stmt = $pdo->prepare("SELECT * FROM Operator ORDER BY OperatorID DESC");
    $stmt->execute();
    $operators = $stmt->fetchAll();
} catch (PDOException $e) {
    echo '<div class="alert alert-error">Error: ' . $e->getMessage() . '</div>';
    exit();
}
?>

<style>
    .operators-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }
    
    .operators-table th,
    .operators-table td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid #e9ecef;
    }
    
    .operators-table th {
        background: #f8f9fa;
        font-weight: 600;
        color: #2c3e50;
    }
    
    .operators-table tr:hover {
        background: #f8f9fa;
    }
    
    .status-badge {
        padding: 0.3rem 0.8rem;
        border-radius: 15px;
        font-size: 0.9rem;
        font-weight: 500;
    }
    
    .status-active {
        background: #d5f4e6;
        color: #27ae60;
    }
    
    .no-operators {
        text-align: center;
        padding: 3rem;
        color: #7f8c8d;
        font-size: 1.1rem;
    }
    
    @media (max-width: 768px) {
        .operators-table {
            font-size: 0.9rem;
        }
        
        .operators-table th,
        .operators-table td {
            padding: 0.8rem 0.5rem;
        }
    }
</style>

<?php if (empty($operators)): ?>
    <div class="no-operators">
        <i class="fas fa-users" style="font-size: 3rem; color: #bdc3c7; margin-bottom: 1rem;"></i>
        <p>No operators found. Create the first operator using the form above.</p>
    </div>
<?php else: ?>
    <table class="operators-table">
        <thead>
            <tr>
                <th>Operator ID</th>
                <th>Name</th>
                <th>Shift</th>
                <th>Contact</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($operators as $operator): ?>
                <tr>
                    <td><strong>#<?php echo $operator['OperatorID']; ?></strong></td>
                    <td><?php echo htmlspecialchars($operator['Name']); ?></td>
                    <td><?php echo htmlspecialchars($operator['Shift']); ?></td>
                    <td><?php echo htmlspecialchars($operator['Contact'] ?? 'N/A'); ?></td>
                    <td><span class="status-badge status-active">Active</span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 1rem; padding: 1rem; background: #e8f5e8; border-radius: 10px; color: #27ae60;">
        <i class="fas fa-info-circle"></i> 
        <strong>Total Operators:</strong> <?php echo count($operators); ?>
    </div>
<?php endif; ?>