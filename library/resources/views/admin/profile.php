<?php

// Initialize notifications array
$notifications = \App\Notifications::current();
$show_notifications = ($_COOKIE['show_notifications'] ?? 'true') === 'true';

// Check if admin is logged in
if (!isset($identity['admin']) || $identity['admin'] !== true) {
    $reply->setStatusCode(302)->header('Location',url('/admin/login.php'));
    return;
}

// Get admin information
$admin_id = $identity['user_id'];
$stmt = $pdo->prepare("SELECT username, name, role, email FROM admins WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Handle form submission
if (request()->method() === 'POST') {
    $username = trim($post['username']);
    $name = trim($post['name']);
    $email = trim($post['email']);
    $current_password = $post['current_password'];
    $new_password = $post['new_password'];
    $confirm_password = $post['confirm_password'];

    $errors = [];

    // Validate inputs
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    // If changing password (optional)
    if (!empty($new_password)) {
        $hash = \Illuminate\Support\Facades\DB::table('admins')->where('id',$admin_id)->value('password');
        if (!password_verify((string)$current_password,$hash)) $errors[] = 'Incorrect current password.';
        if (strlen($new_password)<8) $errors[] = 'Use at least 8 characters.';
        if ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        }
    }

    // Check if username already exists for a different admin
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
    $stmt->execute([$username, $admin_id]);
    if ($stmt->fetch()) {
        echo json_encode(['error' => 'Username already exists']);
        return;
    }

    // If no errors, update the admin information
    if (empty($errors)) {
        if (!empty($new_password)) {
            // Update with new password
            $stmt = $pdo->prepare("UPDATE admins SET username = ?, name = ?, email = ?, password = ? WHERE id = ?");
            $stmt->execute([$username, $name, $email, password_hash($new_password, PASSWORD_DEFAULT), $admin_id]);
        } else {
            // Update without changing password
            $stmt = $pdo->prepare("UPDATE admins SET username = ?, name = ?, email = ? WHERE id = ?");
            $stmt->execute([$username, $name, $email, $admin_id]);
        }

        // Update session variables
        $identity['username'] = $username;
        $identity['admin_name'] = $name;
        $identity['admin_email'] = $email;

        // Redirect to refresh the page
        $reply->setStatusCode(302)->header('Location',url('/admin/profile.php?success=1'));
        return;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - LibHub Admin</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/profile.css']) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>
<body>
<button class="mobile-toggle md:hidden!" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Navigation -->
    <nav class="admin-sidebar">
        <a class="navbar-brand" href="dashboard.php" style="text-align: center; font-weight: bold; color: #2E7D32; font-size: 1.75rem; display: flex; align-items: center; text-shadow: 0 2px px rgba(0,0,0,0.3), -1px -1px 1px rgba(255,255,255,0.2">
            <img src="../assets/images/books2go.png" alt="Books2Go Logo" style="vertical-align: middle; height: 50px; width: auto; margin-right: 4px;">
            Books<span style="font-size: 1.75rem; color:rgb(255, 222, 90); font-weight: bold; text-shadow: -1px -1px 0 rgb(0, 87, 0), 1px -1px 0 rgb(0, 87, 0), -1px 1px 0 rgb(0, 87, 0), 1px 1px 0 rgb(0, 87, 0);">2</span>Go
        </a>
        <div class="nav flex-col">
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a class="nav-link" href="notification.php">
                <i class="fas fa-bell"></i>
                Notification
                <?php
                $total_notifications = count($notifications['new_borrowings']) + 
                                    count($notifications['upcoming_returns']) + 
                                    count($notifications['overdue_books']) +
                                    count($notifications['to_pickup']);
                if ($total_notifications > 0): ?>
                    <span class="notification-count ms-auto"><?php echo $total_notifications; ?></span>
                <?php endif; ?>
            </a>
            <a class="nav-link" href="books.php">
                <i class="fas fa-book"></i>
                Books
            </a>
            <a class="nav-link" href="users.php">
                <i class="fas fa-book-reader"></i>
                Manage Borrowers
            </a>
            <a class="nav-link" href="schools.php">
                <i class="fas fa-school"></i>
                Manage Schools
            </a>
            <?php if ($identity['is_super_admin']): ?>
                <a href="admin.php" class="nav-link">
                    <i class="fas fa-users"></i> Manage Admins
                </a>
            <?php endif; ?>
            <a class="nav-link" href="borrowing_history.php">
                <i class="fas fa-history"></i>
                Borrowing History
            </a>
            <a class="nav-link" href="adjustment.php">
                <i class="fas fa-cog"></i>
                Adjustment
            </a>
            <li class="nav-item">
                <a class="nav-link flex items-center <?php echo basename(request()->getPathInfo()) === 'profile.php' ? 'active' : ''; ?>" 
                   href="profile.php">
                    <i class="fas fa-user-cog me-2"></i>
                    <span>My Profile</span>
                </a>
            </li>
            <a class="nav-link text-danger" href="#" onclick="event.preventDefault();document.getElementById('logout-form').submit()">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
            <div style="margin-top: auto; padding-top: 25px solid #eee;">
                <a class="nav-link" href="../index.php">
                    <i class="fas fa-home"></i>
                    Main Site
                </a>
            </div>
        </div>
    </nav>

    <div class="admin-main">
        <h1 class="page-header">Admin Profile</h1>

        <div class="page-container">
            <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12 justify-center">
                <div class="md:col-span-8 md:col-start-3">
                    <div class="profile-form">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success">
                                <?php echo htmlspecialchars($success_message); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="profileForm">
                            <script>
                            <?php if (isset($get['success']) && $get['success'] == '1'): ?>
                                Swal.fire({
                                    title: 'Success!',
                                    text: 'Profile updated successfully!',
                                    icon: 'success',
                                    confirmButtonColor: '#2E7D32'
                                });
                            <?php endif; ?>
                            </script>

                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($admin['username']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="name">Name</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($admin['name'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($admin['email'] ?? ''); ?>">
                            </div>

                            <div class="password-section">
                                <h4 class="mb-4">Change Password</h4>
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password">
                                </div>

                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password">
                                </div>

                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Update Profile</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>