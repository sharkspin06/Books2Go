<?php



// Check if admin is logged in and has super admin privileges
if (!isset($identity['admin']) || $identity['admin'] !== true || !isset($identity['is_super_admin']) || $identity['is_super_admin'] !== true) {
    $reply->setStatusCode(403);
    echo json_encode(['error' => 'Unauthorized']);
    return;
}

// Get admin ID from query parameter
$admin_id = isset($get['id']) ? $get['id'] : null;

if (!$admin_id) {
    $reply->setStatusCode(400);
    echo json_encode(['error' => 'Admin ID is required']);
    return;
}

try {
    // Fetch admin data including password hash
    $stmt = $pdo->prepare("SELECT id, username, name, email, role FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {
        echo json_encode($admin);
    } else {
        $reply->setStatusCode(404);
        echo json_encode(['error' => 'Admin not found']);
    }
} catch (PDOException $e) {
    error_log('Error fetching admin data: ' . $e->getMessage());
    $reply->setStatusCode(500);
    echo json_encode(['error' => 'Internal server error']);
}