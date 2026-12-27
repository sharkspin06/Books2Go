<?php

// All admin roles have equal access rights
if (!isset($identity['admin']) || $identity['admin'] !== true) {
    $reply->setStatusCode(302)->header('Location',url('/admin/login.php'));
    return;
}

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
    <title>Adjustments - LibHub Admin</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/adjustment.css']) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Load categories when modal opens
        document.getElementById('categoriesModal').addEventListener('show.bs.modal', loadCategories);

        function loadCategories() {
            fetch('update_categories.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const tbody = document.querySelector('#categoriesList');
                        tbody.innerHTML = '';
                        data.categories.forEach(category => {
                            tbody.innerHTML += `
                                <tr>
                                    <td>${category.category}</td>
                                    <td>${category.book_count}</td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-sm btn-primary" onclick="editCategory(${category.id}, this.closest('tr').cells[0].textContent)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteCategory(${category.id}, this.closest('tr').cells[0].textContent)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading categories:', error);
                    Swal.fire('Error', 'Failed to load categories', 'error');
                });
    }
    });
    // Add category form submission
    document.getElementById('addCategoryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('update_categories.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire('Success', data.message, 'success');
                loadCategories();
                bootstrap.Modal.getInstance(document.getElementById('addCategoryModal')).hide();
                this.reset();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            Swal.fire('Error', error.message, 'error');
        });
    });

    // Edit category functionality
    function editCategory(id, category) {
        const form = document.getElementById('editCategoryForm');
        form.querySelector('[name="id"]').value = id;
        form.querySelector('[name="category"]').value = category;
        new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
    }

    // Edit category form submission
    document.getElementById('editCategoryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const id = formData.get('id');
        const category = formData.get('category');

        fetch('update_categories.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `id=${encodeURIComponent(id)}&category=${encodeURIComponent(category)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire('Success', data.message, 'success');
                loadCategories();
                bootstrap.Modal.getInstance(document.getElementById('editCategoryModal')).hide();
                this.reset();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            Swal.fire('Error', error.message, 'error');
        });
    });

    // Delete category functionality
    function deleteCategory(id, category) {
        Swal.fire({
            title: 'Delete Category',
            text: `Are you sure you want to delete ${category}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('update_categories.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${encodeURIComponent(id)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Deleted!', data.message, 'success');
                        loadCategories();
                    } else {
                        throw new Error(data.message);
                    }
                })
                .catch(error => {
                    Swal.fire('Error', error.message, 'error');
                });
            }
        });
    }
    </script>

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
            <a class="nav-link active" href="adjustment.php">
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-container py-6 text-slate-800">
            <h2 class="mb-6 text-center" style="font-size: 2.5rem; font-weight: bold;">System Adjustments</h2>
            <div class="mx-auto grid grid-cols-1 items-center gap-x-6 md:w-5/6 md:grid-cols-2">
                <!-- Acknowledgement Card -->
                <div class="mb-6">
                    <div class="card h-full hover-card" data-bs-toggle="modal" data-bs-target="#acknowledgementModal">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-handshake me-2"></i>Acknowledgement</h5>
                            <p class="card-text">Click to view and edit the library's acknowledgement.</p>
                        </div>
                    </div>
                </div>
                <!-- Terms and Conditions Card -->
                <div class="mb-6">
                    <div class="card h-full hover-card" data-bs-toggle="modal" data-bs-target="#termsModal">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-file-contract me-2"></i>Terms and Conditions</h5>
                            <p class="card-text">Click to view and edit the library's terms and conditions.</p>
                        </div>
                    </div>
                </div>
                <!-- Privacy Notice Card -->
                <div class="mb-6">
                    <div class="card h-full hover-card" data-bs-toggle="modal" data-bs-target="#privacyModal">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-shield-alt me-2"></i>Privacy Notice</h5>
                            <p class="card-text">Click to view and edit the library's privacy notice.</p>
                        </div>
                    </div>
                </div>
                <!-- Categories Card -->
                <div class="mb-6">
                    <div class="card h-full hover-card" data-bs-toggle="modal" data-bs-target="#categoriesModal">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-tags me-2"></i>Categories</h5>
                            <p class="card-text">Manage book categories and view statistics.</p>
                        </div>
                    </div>
                </div>

                <!-- Categories Modal -->
                <div class="modal fade" id="categoriesModal" tabindex="-1" aria-labelledby="categoriesModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="categoriesModalLabel">Manage Categories</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form id="addCategoryForm" class="mb-6">
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="category" placeholder="Enter new category name" required>
                                        <button class="btn btn-primary" type="submit">Add Category</button>
                                    </div>
                                </form>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Category Name</th>
                                                <th>Total Books</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="categoriesList">
                                            <!-- Categories will be loaded here -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add Category Modal -->
                <div class="modal fade" id="addCategoryModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-success">
                                <h5 class="modal-title text-white">Add Category</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-6">
                                <form id="addCategoryForm">
                                    <div class="mb-4">
                                        <label class="form-label font-semibold">Category Name</label>
                                        <input type="text" class="form-control" name="category" required>
                                    </div>
                                    <div class="flex justify-end gap-2 mt-6">
                                        <button type="button" class="btn btn-light bg-white px-6" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success px-6">Add Category</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Category Modal -->
                <div class="modal fade" id="editCategoryModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-success">
                                <h5 class="modal-title text-white">Edit Category</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-6">
                                <form id="editCategoryForm">
                                    <input type="hidden" name="id">
                                    <div class="mb-4">
                                        <label class="form-label font-semibold">Category Name</label>
                                        <input type="text" class="form-control" name="category" required>
                                    </div>
                                    <div class="flex justify-end gap-2 mt-6">
                                        <button type="button" class="btn btn-light bg-white px-6" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success px-6">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Borrowing Limit Card -->
                <div class="mb-6">
                    <div class="card h-full hover-card" data-bs-toggle="modal" data-bs-target="#borrowingLimitModal">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-book-reader me-2"></i>Books to Borrow</h5>
                            <p class="card-text">Adjust the number of books that can be borrowed.</p>
                        </div>
                    </div>
                </div>
                <!-- School Classifications Card -->
                <div class="mb-6">
                    <div class="card h-full hover-card" data-bs-toggle="modal" data-bs-target="#classificationsModal">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-school me-2"></i>School Classifications</h5>
                            <p class="card-text">Manage school classification types.</p>
                        </div>
                    </div>
                </div>
                <!-- Mailer Settings Card -->
                <div class="mb-6">
                    <div class="card h-full hover-card" data-bs-toggle="modal" data-bs-target="#mailerSettingsModal">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-envelope me-2"></i>Mailer Settings</h5>
                            <p class="card-text">Configure email notification settings.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mailer Settings Modal -->
    <div class="modal fade" id="mailerSettingsModal" tabindex="-1" aria-labelledby="mailerSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="mailerSettingsModalLabel">Email Configuration</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="mailerSettingsForm">
                    <div class="modal-body">
                        <div class="mb-4">
                            <label for="appName" class="form-label">Application Name</label>
                            <input type="text" class="form-control" id="appName" name="app_name" required>
                        </div>
                        <div class="mb-4">
                            <label for="smtpHost" class="form-label">SMTP Host</label>
                            <input type="text" class="form-control" id="smtpHost" name="smtp_host" value="smtp.gmail.com" required>
                            <div class="form-text">Default: smtp.gmail.com</div>
                        </div>
                        <div class="mb-4">
                            <label for="smtpPort" class="form-label">SMTP Port</label>
                            <input type="number" class="form-control" id="smtpPort" name="smtp_port" value="587" required>
                            <div class="form-text">Default: 587 (TLS)</div>
                        </div>
                        <div class="mb-4">
                            <label for="smtpUsername" class="form-label">SMTP Username</label>
                            <input type="text" class="form-control" id="smtpUsername" name="smtp_username" required>
                        </div>
                        <div class="mb-4">
                            <div class="alert alert-info" role="alert">
                                <h6 class="alert-heading">Gmail App Password Required</h6>
                                <p class="mb-0">To use Gmail SMTP, you need to generate an App Password:</p>
                                <ol class="mb-0">
                                    <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank">Google Account App Passwords</a></li>
                                    <li>Sign in with your Gmail account</li>
                                    <li>Select "App" as "Mail" and Device as "Windows Computer"</li>
                                    <li>Click Generate and copy the 16-character password</li>
                                    <li>Paste the generated password below</li>
                                </ol>
                            </div>
                            <label for="smtpPassword" class="form-label">SMTP Password (App Password for Gmail)</label>
                            <input type="password" class="form-control" id="smtpPassword" name="smtp_password" required>
                        </div>
                        <div class="mb-4">
                            <label for="senderName" class="form-label">Sender Name</label>
                            <input type="text" class="form-control" id="senderName" name="sender_name" required>
                        </div>
                        <div class="mb-4">
                            <label for="senderEmail" class="form-label">Sender Email</label>
                            <input type="email" class="form-control" id="senderEmail" name="sender_email" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Borrowing Limit Modal -->
    <div class="modal fade" id="borrowingLimitModal" tabindex="-1" aria-labelledby="borrowingLimitModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="borrowingLimitModalLabel">Adjust Book Title Borrowing Limit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="borrowingLimitForm">
                    <div class="modal-body">
                        <div class="mb-4">
                            <label for="maxBooks" class="form-label">Maximum Book Titles Limit</label>
                            <input type="number" class="form-control" id="maxBooks" name="max_books" min="1" max="10" value="3" required>
                            <div class="form-text">Set the maximum number of different book titles a user can borrow at a time. This limit applies to unique books, regardless of the number of copies.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Categories Modal -->
    <div class="modal fade" id="categoriesModal" tabindex="-1" aria-labelledby="categoriesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoriesModalLabel">Manage Categories</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addCategoryForm" class="mb-6">
                        <div class="input-group">
                            <input type="text" class="form-control" id="newCategory" placeholder="Enter new category name" required>
                            <button class="btn btn-primary" type="submit">Add Category</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Category Name</th>
                                    <th>Total Books</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="categoriesList">
                                <!-- Categories will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Acknowledgement Modal -->
    <div class="modal fade" id="acknowledgementModal" tabindex="-1" aria-labelledby="acknowledgementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="acknowledgementModalLabel">Acknowledgement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="acknowledgementForm">
                    <div class="modal-body">
                        <textarea class="form-control" id="acknowledgementContent" rows="15" name="acknowledgement_content"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Terms and Conditions Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="termsModalLabel">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="termsForm">
                    <div class="modal-body">
                        <textarea class="form-control" id="termsContent" rows="15" name="terms_content"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Privacy Notice Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="privacyModalLabel">Privacy Notice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="privacyForm">
                    <div class="modal-body">
                        <textarea class="form-control" id="privacyContent" rows="15" name="privacy_content"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Classifications Modal -->
    <div class="modal fade" id="classificationsModal" tabindex="-1" aria-labelledby="classificationsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="classificationsModalLabel">Manage Classifications</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addClassificationForm" class="mb-6">
                        <div class="input-group">
                            <input type="text" class="form-control" id="newClassification" placeholder="Enter new classification name" required>
                            <button class="btn btn-primary" type="submit">Add Classification</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Classification Name</th>
                                    <th>Total Schools</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="classificationsList">
                                <!-- Classifications will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Acknowledgement Modal -->
    <div class="modal fade" id="acknowledgementModal" tabindex="-1" aria-labelledby="acknowledgementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="acknowledgementModalLabel">Edit Acknowledgement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="acknowledgementForm">
                    <div class="modal-body">
                        <div class="mb-4">
                            <label for="acknowledgementContent" class="form-label">Acknowledgement Content</label>
                            <textarea class="form-control" id="acknowledgementContent" rows="10" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('termsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('type', 'terms');
            formData.append('content', document.getElementById('termsContent').value);
            fetch('update_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Terms and Conditions updated successfully',
                        confirmButtonColor: '#2E7D32'
                    });
                    bootstrap.Modal.getInstance(document.getElementById('termsModal')).hide();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message,
                        confirmButtonColor: '#dc3545'
                    });
                }
            })
            .catch(error => console.error('Error:', error));
        });

        // Handle acknowledgement form submission
        document.getElementById('acknowledgementForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('type', 'acknowledgement');
            formData.append('content', document.getElementById('acknowledgementContent').value);

            fetch('update_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Acknowledgement updated successfully',
                        confirmButtonColor: '#2E7D32'
                    });
                    bootstrap.Modal.getInstance(document.getElementById('acknowledgementModal')).hide();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message,
                        confirmButtonColor: '#dc3545'
                    });
                }
            })
            .catch(error => console.error('Error:', error));
        });

        // Load content when modals are opened
        document.getElementById('acknowledgementModal').addEventListener('show.bs.modal', function () {
            fetch('update_settings.php?type=acknowledgement')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('acknowledgementContent').value = data.content;
                    } else {
                        alert('Error loading acknowledgement: ' + data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        });

        document.getElementById('termsModal').addEventListener('show.bs.modal', function () {
            fetch('update_settings.php?type=terms')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('termsContent').value = data.content;
                    } else {
                        alert('Error loading terms: ' + data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        });

        // Handle form submissions
        document.getElementById('privacyForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('type', 'privacy');
            formData.append('content', document.getElementById('privacyContent').value);

            fetch('update_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Privacy Notice updated successfully',
                        confirmButtonColor: '#2E7D32',
                        titleText: 'Success'
                    });
                    bootstrap.Modal.getInstance(document.getElementById('privacyModal')).hide();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        confirmButtonColor: '#D32F2F'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An unexpected error occurred',
                    confirmButtonColor: '#D32F2F'
                });
            });
        });

        document.getElementById('privacyModal').addEventListener('show.bs.modal', function () {
            fetch('update_settings.php?type=privacy')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('privacyContent').value = data.content;
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error loading privacy notice: ' + data.message
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while loading the privacy notice'
                    });
                });
        });

        // Handle new category form submission
        document.getElementById('addCategoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('category', document.getElementById('newCategory').value);

            fetch('update_categories.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('newCategory').value = '';
                    loadCategories();
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Category added successfully',
                        confirmButtonColor: '#2E7D32'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message,
                        confirmButtonColor: '#dc3545'
                    });
                }
            })
            .catch(error => console.error('Error:', error));
        });

        // Load borrowing limits when modal is opened
        document.getElementById('borrowingLimitModal').addEventListener('show.bs.modal', function () {
            fetch('update_borrowing_limits.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('maxBooks').value = data.max_books || 3;
                    } else {
                        alert('Error loading borrowing limits: ' + data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
        });

        // Handle borrowing limit form submission
        document.getElementById('borrowingLimitForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('max_books', document.getElementById('maxBooks').value);

            fetch('update_borrowing_limits.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Borrowing limits updated successfully',
                        confirmButtonColor: '#2E7D32'
                    });
                    bootstrap.Modal.getInstance(document.getElementById('borrowingLimitModal')).hide();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message,
                        confirmButtonColor: '#dc3545'
                    });
                }
            })
            .catch(error => console.error('Error:', error));
        });

        // Load and display classifications
        document.getElementById('classificationsModal').addEventListener('show.bs.modal', loadClassifications);

        // Function to load and display classifications
        function loadClassifications() {
            fetch('update_classifications.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const classificationsList = document.getElementById('classificationsList');
                        classificationsList.innerHTML = '';
                        data.classifications.forEach(classification => {
                            classificationsList.innerHTML += `
                                <tr>
                                    <td>${classification.name}</td>
                                    <td>${classification.school_count}</td>
                                    <td>
                                        <button class="btn btn-sm btn-primary me-2" onclick="editClassification(${classification.id}, this.closest('tr').cells[0].textContent)"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteClassification(${classification.id}, this.closest('tr').cells[0].textContent)" ${classification.school_count > 0 ? 'disabled' : ''}><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Error loading classifications: ' + data.message,
                            confirmButtonColor: '#dc3545'
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Edit classification modal HTML
        const editClassificationModal = `
        <div class="modal fade" id="editClassificationModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title font-bold">Edit Classification</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-6">
                        <form id="editClassificationForm" class="needs-validation" novalidate>
                            <div class="mb-4">
                                <label class="form-label font-semibold">Classification Name</label>
                                <input type="text" name="classification_name" class="form-control" required
                                       minlength="2"
                                       title="Classification name must be at least 2 characters long">
                                <div class="invalid-feedback">Please enter a valid classification name (min. 2 characters)</div>
                            </div>
                            <div class="flex justify-end gap-2 mt-6">
                                <button type="button" class="btn btn-light bg-white px-6" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success px-6" id="editClassificationBtn">
                                    <span class="spinner-border spinner-border-sm hidden" role="status" aria-hidden="true"></span>
                                    <span class="btn-text">Save Changes</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>`;

        // Append modal to body if it doesn't exist
        if (!document.getElementById('editClassificationModal')) {
            document.body.insertAdjacentHTML('beforeend', editClassificationModal);
        }

        // Edit classification function
        function editClassification(id, name) {
            const modal = new bootstrap.Modal(document.getElementById('editClassificationModal'));
            const form = document.getElementById('editClassificationForm');
            const input = form.querySelector('[name="classification_name"]');
            const submitBtn = document.getElementById('editClassificationBtn');
            const spinnerEl = submitBtn.querySelector('.spinner-border');
            const btnTextEl = submitBtn.querySelector('.btn-text');

            // Set current name
            input.value = name;

            // Show modal
            modal.show();

            // Handle form submission
            form.onsubmit = function(event) {
                event.preventDefault();
                event.stopPropagation();

                if (this.checkValidity()) {
                    const newName = input.value.trim();

                    if (newName && newName !== name) {
                        // Show loading state
                        submitBtn.disabled = true;
                        spinnerEl.classList.remove('hidden');
                        btnTextEl.textContent = 'Saving...';

                        fetch('update_classifications.php', {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `id=${id}&name=${encodeURIComponent(newName)}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                modal.hide();
                                loadClassifications();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: 'Classification updated successfully',
                                    confirmButtonColor: '#2E7D32'
                                });
                            } else {
                                throw new Error(data.message);
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: error.message || 'Failed to update classification',
                                confirmButtonColor: '#dc3545'
                            });
                        })
                        .finally(() => {
                            // Reset loading state
                            submitBtn.disabled = false;
                            spinnerEl.classList.add('hidden');
                            btnTextEl.textContent = 'Save Changes';
                        });
                    }
                }

                this.classList.add('was-validated');
            };
        }

        // Delete classification function
        function deleteClassification(id, name) {
            if (confirm(`Are you sure you want to delete the classification "${name}"?`)) {
                fetch('update_classifications.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadClassifications();
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'Classification deleted successfully',
                            confirmButtonColor: '#2E7D32'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: data.message,
                            confirmButtonColor: '#dc3545'
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        // Load mailer settings when modal is opened
        document.getElementById('mailerSettingsModal').addEventListener('show.bs.modal', function () {
            fetch('update_mailer_settings.php?type=mailer')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('appName').value = data.settings.app_name || '';
                        document.getElementById('smtpUsername').value = data.settings.smtp_username || '';
                        document.getElementById('smtpPassword').value = data.settings.smtp_password || '';
                        document.getElementById('senderName').value = data.settings.sender_name || '';
                        document.getElementById('senderEmail').value = data.settings.sender_email || '';
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error loading mailer settings: ' + data.message,
                            confirmButtonColor: '#dc3545'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while loading mailer settings',
                        confirmButtonColor: '#dc3545'
                    });
                });
        });

        // Handle mailer settings form submission
        document.getElementById('mailerSettingsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('type', 'mailer');

            fetch('update_mailer_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: data.message || 'Mailer settings updated successfully',
                        confirmButtonColor: '#2E7D32'
                    }).then(() => {
                        bootstrap.Modal.getInstance(document.getElementById('mailerSettingsModal')).hide();
                    });
                } else {
                    throw new Error(data.message || 'Failed to update mailer settings');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'An unexpected error occurred',
                    confirmButtonColor: '#dc3545'
                });
            });
        });

        // Delete classification function
        function deleteClassification(id, name) {
            if (confirm(`Are you sure you want to delete the classification "${name}"?`)) {
                fetch('update_classifications.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadClassifications();
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'Classification deleted successfully',
                            confirmButtonColor: '#2E7D32'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: data.message,
                            confirmButtonColor: '#dc3545'
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        // Handle new classification form submission
        document.getElementById('addClassificationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('name', document.getElementById('newClassification').value);

            fetch('update_classifications.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('newClassification').value = '';
                    loadClassifications();
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Classification added successfully',
                        confirmButtonColor: '#2E7D32'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message,
                        confirmButtonColor: '#dc3545'
                    });
                }
            })
            .catch(error => console.error('Error:', error));
        });
    </script>

<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>