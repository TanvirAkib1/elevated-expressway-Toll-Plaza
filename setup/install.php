<?php
// Database setup script
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Create connection without selecting database
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected successfully<br>";
    
    // Create database
    $sql = "CREATE DATABASE IF NOT EXISTS toll_db";
    $pdo->exec($sql);
    echo "Database 'toll_db' created successfully<br>";
    
    // Select the database
    $pdo->exec("USE toll_db");
    
    // Create Admin_User table
    $sql = "CREATE TABLE IF NOT EXISTS Admin_User (
        AdminID INT AUTO_INCREMENT PRIMARY KEY,
        Name VARCHAR(100) NOT NULL,
        Username VARCHAR(50) NOT NULL UNIQUE,
        PasswordHash VARCHAR(200) NOT NULL,
        Role VARCHAR(30) NOT NULL
    )";
    $pdo->exec($sql);
    echo "Admin_User table created successfully<br>";
    
    // Create Operator table
    $sql = "CREATE TABLE IF NOT EXISTS Operator (
        OperatorID INT AUTO_INCREMENT PRIMARY KEY,
        Password VARCHAR(200),
        Name VARCHAR(100) NOT NULL,
        Shift VARCHAR(50),
        Contact VARCHAR(20)
    )";
    $pdo->exec($sql);
    echo "Operator table created successfully<br>";
    
    // Create Vehicle table
    $sql = "CREATE TABLE IF NOT EXISTS Vehicle (
        VehicleID INT AUTO_INCREMENT PRIMARY KEY,
        VehicleNumber VARCHAR(20) NOT NULL UNIQUE,
        Type VARCHAR(50) NOT NULL,
        OwnerName VARCHAR(100)
    )";
    $pdo->exec($sql);
    echo "Vehicle table created successfully<br>";
    
    // Create Toll_Rate table
    $sql = "CREATE TABLE IF NOT EXISTS Toll_Rate (
        RateID INT AUTO_INCREMENT PRIMARY KEY,
        VehicleType VARCHAR(50) NOT NULL,
        Amount INT NOT NULL
    )";
    $pdo->exec($sql);
    echo "Toll_Rate table created successfully<br>";
    
    // Create Toll_Transaction table
    $sql = "CREATE TABLE IF NOT EXISTS Toll_Transaction (
        TransactionID INT AUTO_INCREMENT PRIMARY KEY,
        VehicleID INT NOT NULL,
        RateID INT NOT NULL,
        OperatorID INT NOT NULL,
        PaymentMethod VARCHAR(50),
        TxnDateTime DATETIME DEFAULT CURRENT_TIMESTAMP,
        Amount INT NOT NULL,
        
        CONSTRAINT fk_vehicle FOREIGN KEY (VehicleID) REFERENCES Vehicle(VehicleID),
        CONSTRAINT fk_rate FOREIGN KEY (RateID) REFERENCES Toll_Rate(RateID),
        CONSTRAINT fk_operator FOREIGN KEY (OperatorID) REFERENCES Operator(OperatorID)
    )";
    $pdo->exec($sql);
    echo "Toll_Transaction table created successfully<br>";
    
    // Insert default admin user
    $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT IGNORE INTO Admin_User (Name, Username, PasswordHash, Role) VALUES 
            ('Super Admin', 'admin', ?, 'Super Admin')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$defaultPassword]);
    echo "Default admin user created (Username: admin, Password: admin123)<br>";
    
    // Insert default toll rates
    $sql = "INSERT IGNORE INTO Toll_Rate (VehicleType, Amount) VALUES 
            ('motorcycle', 30),
            ('car', 120),
            ('microbus', 200),
            ('bus', 200),
            ('truck', 300),
            ('trailer', 500)";
    $pdo->exec($sql);
    echo "Default toll rates inserted successfully<br>";
    
    echo "<br><strong>Database setup completed successfully!</strong><br>";
    echo "<a href='../admin/login.php'>Go to Admin Login</a> | ";
    echo "<a href='../operator/login.php'>Go to Operator Login</a>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>