<?php




// Only super admin can access admin management


// Get admin ID and new password from POST data
$admin_id = isset($post['admin_id']) ? $post['admin_id'] : null;
$new_password = isset($post['new_password']) ? trim($post['new_password']) : null;

if (!$admin_id || !$new_password) {
    $reply->setStatusCode(400);
    echo json_encode(['error' => 'Admin ID and new password are required']);
    return;
}

// Validate password strength
if (strlen($new_password) < 8) {
    $reply->setStatusCode(400);
    echo json_encode(['error' => 'Password must be at least 8 characters long']);
    return;
}

try {
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    if (!$stmt->fetch()) {
        $reply->setStatusCode(404);
        echo json_encode(['error' => 'Admin not found']);
        return;
    }

    // Update password
    $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
    $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $admin_id]);

    echo json_encode(['success' => 'Password updated successfully']);
} catch (PDOException $e) {
    error_log('Error resetting admin password: ' . $e->getMessage());
    $reply->setStatusCode(500);
    echo json_encode(['error' => 'Internal server error']);
}