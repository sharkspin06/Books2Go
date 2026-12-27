<?php




// Only super admin can access admin management


// Set JSON response header
$reply->header('Content-Type','application/json');

// Handle form submission
if (request()->method() === 'POST') {
    $response = ['success' => false];
    $errors = [];
    $admin_id = isset($post['admin_id']) ? $post['admin_id'] : null;
    $username = isset($post['username']) ? trim($post['username']) : '';
    $name = isset($post['name']) ? trim($post['name']) : '';
    $email = isset($post['email']) ? trim($post['email']) : '';
    $password = isset($post['password']) ? trim($post['password']) : '';
    $role = isset($post['role']) ? $post['role'] : '';

    if($admin_id == $identity['user_id'] && $role !== 'super_admin') $errors[]='You cannot remove your own super administrator access.';
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }
    if ($password !== '' && strlen($password)<8) $errors[]='Use at least 8 characters.';
    if (!$admin_id && empty($password)) {
        $errors[] = "Password is required for new administrators";
    }
    if (!in_array($role, ['admin', 'super_admin'])) {
        $errors[] = "Invalid role selected";
    }

    // Check if username already exists
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
    $stmt->execute([$username, $admin_id ?? 0]);
    if ($stmt->fetch()) {
        $errors[] = "Username already exists";
    }

    if (empty($errors)) {
        try {
            if ($admin_id) {
                // Update existing admin
                if (!empty($password)) {
                    $stmt = $pdo->prepare("UPDATE admins SET username = ?, name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->execute([$username, $name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $admin_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE admins SET username = ?, name = ?, email = ?, role = ? WHERE id = ?");
                    $stmt->execute([$username, $name, $email, $role, $admin_id]);
                }
                $response = [
                    'success' => true,
                    'message' => 'Administrator updated successfully'
                ];
            } else {
                // Create new admin
                $stmt = $pdo->prepare("INSERT INTO admins (username, name, email, password, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                $response = [
                    'success' => true,
                    'message' => 'Administrator added successfully'
                ];
            }
        } catch (PDOException $e) {
            error_log('Error updating admin: ' . $e->getMessage());
            $response = [
                'success' => false,
                'message' => 'Error updating administrator. Please try again.'
            ];
            $reply->setStatusCode(500);
        }
    } else {
        $response = [
            'success' => false,
            'message' => implode(', ', $errors)
        ];
        $reply->setStatusCode(400);
    }

    echo json_encode($response);
    return;
} else {
    $reply->setStatusCode(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    return;
}