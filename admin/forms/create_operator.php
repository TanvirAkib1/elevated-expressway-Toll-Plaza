<?php
require_once dirname(dirname(__DIR__)) . '/config/database.php';
startSession();

// Set JSON response header
header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $shift = trim($_POST['shift'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    
    if (empty($name) || empty($password) || empty($shift)) {
        $response['message'] = 'Please fill in all required fields';
    } else {
        try {
            $hashedPassword = hashPassword($password);
            $stmt = $pdo->prepare("INSERT INTO Operator (Name, Password, Shift, Contact) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$name, $hashedPassword, $shift, $contact]);
            
            if ($result) {
                $operatorId = $pdo->lastInsertId();
                $response['success'] = true;
                $response['message'] = 'Operator created successfully! Operator ID: ' . $operatorId;
                $response['operator_id'] = $operatorId;
            } else {
                $response['message'] = 'Failed to create operator';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Database Error: ' . $e->getMessage();
        } catch (Exception $e) {
            $response['message'] = 'Error: ' . $e->getMessage();
        }
    }
} else {
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>