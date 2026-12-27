<?php

// Only super admin can access admin management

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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - LibHub Admin</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/admin.css']) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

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
                <a href="admin.php" class="nav-link active">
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
        <div class="w-full px-3">
            <div class="admin-content">
                <div class="flex justify-between items-center mb-8">
                    <h2 class="page-header">Administrators Management</h2>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                        <i class="fas fa-plus"></i>
                        Add New Admin
                    </button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>USERNAME</th>
                                        <th>NAME</th>
                                        <th>EMAIL</th>
                                        <th>ROLE</th>
                                        <th>LAST LOGIN</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC");
                                    $admins = $stmt->fetchAll();
                                    foreach ($admins as $admin): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                                            <td><?php echo htmlspecialchars($admin['name']); ?></td>
                                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $admin['role'] === 'super_admin' ? 'bg-danger' : 'bg-primary'; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $admin['role'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $admin['last_login'] ? date('Y-m-d H:i:s', strtotime($admin['last_login'])) : 'Never'; ?></td>
                                            <td>
                                                <button class="action-btn edit-btn me-2" 
                                                    data-admin-id="<?php echo $admin['id']; ?>"
                                                    data-username="<?php echo htmlspecialchars($admin['username']); ?>"
                                                    data-name="<?php echo htmlspecialchars($admin['name']); ?>"
                                                    data-email="<?php echo htmlspecialchars($admin['email']); ?>"
                                                    data-role="<?php echo htmlspecialchars($admin['role']); ?>"
                                                    onclick="editAdmin(this)">
                                                    <i class="fas fa-edit text-primary"></i>
                                                </button>
                                                <?php if ($admin['id'] !== $identity['user_id']): ?>
                                                    <button class="action-btn reset-btn me-2"
                                                        data-admin-id="<?php echo $admin['id']; ?>"
                                                        data-username="<?php echo htmlspecialchars($admin['username']); ?>"
                                                        onclick="resetPassword(this)">
                                                        <i class="fas fa-key text-warning"></i>
                                                    </button>
                                                    <button class="action-btn delete-btn"
                                                        data-admin-id="<?php echo $admin['id']; ?>"
                                                        data-username="<?php echo htmlspecialchars($admin['username']); ?>"
                                                        onclick="deleteAdmin(this)">
                                                        <i class="fas fa-trash text-danger"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reset Password Modal -->
        <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="resetPasswordModalLabel">Reset Administrator Password</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="resetPasswordForm">
                            <input type="hidden" id="reset_admin_id" name="admin_id">
                            <div class="mb-4">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8">
                                <div class="form-text">Password must be at least 8 characters long.</div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" form="resetPasswordForm" class="btn btn-warning">Reset Password</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Admin Modal -->
        <div class="modal fade" id="addAdminModal" tabindex="-1" aria-labelledby="addAdminModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addAdminModalLabel">Add New Administrator</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addAdminForm" method="POST" action="update_admin.php">
                            <div class="mb-4">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-4">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="mb-4">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-4">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-control" id="role" name="role" required>
                                    <option value="admin">Admin</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" form="addAdminForm" class="btn btn-success">Add Administrator</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Admin Modal -->
        <div class="modal fade" id="editAdminModal" tabindex="-1" aria-labelledby="editAdminModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editAdminModalLabel">Edit Administrator</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="editAdminForm" method="POST">
                            <input type="hidden" id="edit_admin_id" name="admin_id">
                            <div class="mb-4">
                                <label for="edit_username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="edit_username" name="username" required>
                            </div>
                            <div class="mb-4">
                                <label for="edit_name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                            <div class="mb-4">
                                <label for="edit_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>

                            <div class="mb-4">
                                <label for="edit_password" class="form-label">New Password (leave blank to keep current)</label>
                                <input type="password" class="form-control" id="edit_password" name="new_password">
                            </div>
                            <div class="mb-4">
                                <label for="edit_role" class="form-label">Role</label>
                                <select class="form-control" id="edit_role" name="role" required>
                                    <option value="admin">Admin</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" form="editAdminForm" class="btn btn-primary">Update Administrator</button>
                    </div>
                    <script>
                    function editAdmin(button) {
                        const adminId = button.getAttribute('data-admin-id');
                        const username = button.getAttribute('data-username');
                        const name = button.getAttribute('data-name');
                        const email = button.getAttribute('data-email');
                        const role = button.getAttribute('data-role');

                        // Set form values
                        document.getElementById('edit_admin_id').value = adminId;
                        document.getElementById('edit_username').value = username;
                        document.getElementById('edit_name').value = name;
                        document.getElementById('edit_email').value = email;
                        document.getElementById('edit_role').value = role;

                        // Show modal
                        const editModal = new bootstrap.Modal(document.getElementById('editAdminModal'));
                        editModal.show();
                    }
                    let deleteId;
function deleteAdmin(button) {
    deleteId = button.dataset.adminId;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteAdminModal')).show();
}
async function confirmDelete() {
    const response = await fetch('delete_admin.php', {method:'POST', body:new URLSearchParams({id:deleteId})});
    if(response.ok) location.reload();
}
function resetPassword(button) {
    const form = document.getElementById('resetPasswordForm');
    form.reset();
    form.elements.admin_id.value = button.dataset.adminId;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('resetPasswordModal')).show();
}
for (const [formId, url] of [['addAdminForm','update_admin.php'],['editAdminForm','update_admin.php'],['resetPasswordForm','reset_admin_password.php']]) {
    document.getElementById(formId).addEventListener('submit', async event => {
        event.preventDefault();
        const data = new FormData(event.target);
        if (formId === 'editAdminForm') data.set('password',data.get('new_password'));
        const result = await fetch(url,{method:'POST',body:data}).then(r=>r.json());
        if(result.success) location.reload();
        else Swal.fire({icon:'error',text:result.message || result.error || 'Unable to save changes.'});
    });
}
</script>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div class="modal fade" id="deleteAdminModal" tabindex="-1" aria-labelledby="deleteAdminModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteAdminModalLabel">Confirm Delete</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to delete this administrator?
                        <p class="text-danger mb-0 mt-2">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" onclick="confirmDelete()">Delete</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>