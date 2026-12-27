<?php




// Only super admin can access admin management


// Check if ID is provided
if (!isset($post['id'])) {
    $identity['error'] = 'No admin ID provided';
    $reply->setStatusCode(302)->header('Location',url('/admin/admin.php'));
    return;
}

$admin_id = $post['id'];

// Prevent deleting own account
if ($admin_id == $identity['user_id']) {
    $identity['error'] = 'You cannot delete your own account';
    $reply->setStatusCode(302)->header('Location',url('/admin/admin.php'));
    return;
}

try {
    // Get admin info before deletion
    $stmt = $pdo->prepare("SELECT username FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();

    if (!$admin) {
        $identity['error'] = 'Admin not found';
        $reply->setStatusCode(302)->header('Location',url('/admin/admin.php'));
        return;
    }

    // Delete the admin
    $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);

    $identity['success'] = 'Administrator "' . htmlspecialchars($admin['username']) . '" has been deleted successfully';
} catch (PDOException $e) {
    error_log('Error deleting admin: ' . $e->getMessage());
    $identity['error'] = 'Error deleting administrator. Please try again.';
}

$reply->setStatusCode(302)->header('Location',url('/admin/admin.php'));
return;