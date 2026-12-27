<?php

// Fetch classifications from database
$stmt = $pdo->query("SELECT name FROM classifications ORDER BY name ASC");
$classifications = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Function to highlight search terms in text
$highlightSearchTerm = static function($text, $search) {
    if (empty($search)) {
        return htmlspecialchars($text);
    }
    $search = preg_quote($search, '/');
    return preg_replace(
        '/(' . $search . ')/i',
        '<span class="search-highlight">$1</span>',
        htmlspecialchars($text)
    );
};

$notifications = \App\Notifications::current();
$show_notifications = ($_COOKIE['show_notifications'] ?? 'true') === 'true';

// Check if admin is logged in
if (!isset($identity['admin']) || $identity['admin'] !== true) {
    $reply->setStatusCode(302)->header('Location',url('/admin/login.php'));
    return;
}

// Get current page number
$page = isset($get['page']) ? (int)$get['page'] : 1;
$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

// Get search query and classification filter
$search_query = isset($get['search']) ? trim($get['search']) : '';
$classification_filter = isset($get['classification']) ? $get['classification'] : '';

// Get total number of schools with filter and search
$count_query = "SELECT COUNT(*) FROM schools WHERE 1=1";
$params = [];

if ($search_query) {
    $count_query .= " AND (school_id LIKE :search1 OR school_name LIKE :search2 OR school_email LIKE :search3 OR school_head LIKE :search4 OR classification LIKE :search5)";
    for($i=1;$i<=5;$i++) $params[':search'.$i] = "%$search_query%";
}

if ($classification_filter) {
    $count_query .= " AND classification = :classification";
    $params[':classification'] = $classification_filter;
}

$count_stmt = $pdo->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_items = $count_stmt->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

// Fetch schools with d count and book details
$query = "SELECT s.*, 
          GROUP_CONCAT(
              CASE 
                  WHEN b.status NOT IN ('rejected', 'returned') AND bb.returned = 0 THEN
                      CONCAT(bk.title, ' (', bb.quantity, ' copies - ', 
                            CASE 
                                WHEN b.status = 'partially returned' THEN 'Partially Returned'
                                WHEN b.status = 'approved' THEN CONCAT('Due: ',b.return_date)
                                ELSE b.status
                            END, ')')
                  ELSE NULL
              END
              {$separator} '\n'
          ) as borrowed_books_details,
          COUNT(DISTINCT CASE WHEN b.status IN ('approved', 'to pick-up', 'pending', 'partially returned') AND (bb.returned = 0 OR bb.returned IS NULL) THEN bb.book_id ELSE NULL END) as total_books_borrowed
          FROM schools s
          LEFT JOIN borrowings b ON s.sdolibhub_id = b.employee_id
          LEFT JOIN borrowed_books bb ON b.id = bb.borrowing_id
          LEFT JOIN books bk ON bb.book_id = bk.id
          WHERE 1=1";

if ($search_query) {
    $query .= " AND (s.school_id LIKE :search1 OR s.school_name LIKE :search2 OR s.school_email LIKE :search3 OR s.school_head LIKE :search4 OR s.classification LIKE :search5)";
}

if ($classification_filter) {
    $query .= " AND s.classification = :classification";
}

$query .= " GROUP BY s.id
          ORDER BY s.school_name ASC
          LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($query);
$stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
if ($search_query) {
    for($i=1;$i<=5;$i++) $stmt->bindValue(':search'.$i, "%$search_query%");
}
if ($classification_filter) {
    $stmt->bindValue(':classification', $classification_filter);
}
$stmt->execute();
$schools = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Schools - Library Management System</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/schools.css']) ?>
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
            <a class="nav-link active" href="schools.php">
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

    <main class="admin-main">
        <div class="w-full px-3">
            <div class="admin-content">
                <div class="flex justify-between items-center mb-8">
                    <h2 class="page-header">Schools Overview</h2>
                    <div class="flex gap-2 items-center">
                        <form class="flex gap-2" method="GET">
                            <input type="text" name="search" class="form-control" placeholder="Search schools..." value="<?php echo htmlspecialchars($search_query); ?>">
                            <select name="classification" class="form-control">
                                <option value="">All Classifications</option>
                                <?php foreach ($classifications as $classification_name): ?>
                                    <option value="<?php echo htmlspecialchars($classification_name); ?>" <?php echo $classification_filter === $classification_name ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($classification_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary">Search</button>
                            <?php if (!empty($search_query) || $classification_filter !== 'All Classifications'): ?>
                                <a href="schools.php" class="btn btn-secondary">Clear</a>
                            <?php endif; ?>
                        </form>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSchoolModal">
                            <i class="fas fa-plus"></i>
                            Add New School
                        </button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>SDOLIBHUB ID</th>
                                        <th>SCHOOL ID</th>
                                        <th>SCHOOL NAME</th>
                                        <th>SCHOOL EMAIL</th>
                                        <th>SCHOOL HEAD</th>
                                        <th>CLASSIFICATION</th>
                                        <th>BOOKS BORROWED</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($schools as $school): ?>
                                        <tr>
                                            <td><?php echo $school['sdolibhub_id']; ?></td>
                                            <td><?php echo $highlightSearchTerm($school['school_id'], $search_query); ?></td>
                                            <td><?php echo $highlightSearchTerm($school['school_name'], $search_query); ?></td>
                                            <td><?php echo $highlightSearchTerm($school['school_email'], $search_query); ?></td>
                                            <td><?php echo $highlightSearchTerm($school['school_head'], $search_query); ?></td>
                                            <td><?php echo $highlightSearchTerm($school['classification'], $search_query); ?></td>
                                            <td>
                                                <div class="borrowed-books-badge <?php echo strpos($school['borrowed_books_details'], 'Partially Returned') !== false ? 'partially-returned' : ''; ?>" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#borrowedBooksModal"
                                                    data-books="<?php echo htmlspecialchars($school['borrowed_books_details'] ?: 'No books borrowed'); ?>">
                                                    <i class="fas fa-book-reader me-2"></i>
                                                    <span class="badge-text"><?php echo $school['total_books_borrowed'] ? $school['total_books_borrowed'] . ' ' . ($school['total_books_borrowed'] === '1' ? 'book borrowed' : 'books borrowed') : '0 books borrowed'; ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <button class="action-btn edit-btn me-2" 
                                                    data-school-id="<?php echo htmlspecialchars($school['school_id']); ?>" 
                                                    data-school-name="<?php echo htmlspecialchars($school['school_name']); ?>" 
                                                    data-school-email="<?php echo htmlspecialchars($school['school_email']); ?>" 
                                                    data-school-head="<?php echo htmlspecialchars($school['school_head']); ?>" 
                                                    data-classification="<?php echo htmlspecialchars($school['classification']); ?>" 
                                                    onclick="editSchool(this)">
                                                    <i class="fas fa-edit text-primary"></i>
                                                </button>
                                                <button class="action-btn delete-btn" 
                                                    data-school-id="<?php echo htmlspecialchars($school['school_id']); ?>" 
                                                    data-school-name="<?php echo htmlspecialchars($school['school_name']); ?>" 
                                                    onclick="deleteSchool('<?php echo htmlspecialchars($school['school_id']); ?>', '<?php echo htmlspecialchars($school['school_name']); ?>')">
                                                    <i class="fas fa-trash text-danger"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Borrowed Books Modal -->
                        <div class="modal fade" id="borrowedBooksModal" tabindex="-1" aria-labelledby="borrowedBooksModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-green), var(--secondary-green))">
                                        <h5 class="modal-title font-bold text-white" id="borrowedBooksModalLabel">
                                            <i class="fas fa-book-reader me-2"></i>Borrowed Books Details
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-6">
                                        <div class="borrowed-books-container">
                                            <div id="borrowedBooksList" class="borrowed-books-list"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const borrowedBooksModal = document.getElementById('borrowedBooksModal');
                            if (borrowedBooksModal) {
                                borrowedBooksModal.addEventListener('show.bs.modal', function(event) {
                                    const button = event.relatedTarget;
                                    let books = button.getAttribute('data-books');
                                    const modalBody = this.querySelector('#borrowedBooksList');

                                    try {
                                        // Try to parse as JSON first
                                        books = JSON.parse(books);
                                        if (typeof books === 'string') {
                                            if (books === 'No books borrowed') {
                                                modalBody.innerHTML = '<div class="book-item">No books borrowed</div>';
                                                return;
                                            }
                                            books = books.split('\n');
                                        }
                                    } catch (e) {
                                        // If JSON parsing fails, treat as plain text
                                        if (books === 'No books borrowed') {
                                            modalBody.innerHTML = '<div class="book-item">No books borrowed</div>';
                                            return;
                                        }
                                        books = books.split('\n');
                                    }

                                    const bookLines = Array.isArray(books) ? books : [books];
                                    const formattedBooks = bookLines.map(line => {
                                        const bookInfo = line.replace(/^\d+\.\s+/, '');
                                        const updatedInfo = bookInfo.replace(/\((\d+) copies/g, (match, quantity) => {
                                            return `(${quantity} ${quantity === '1' ? 'copy' : 'copies'}`;
                                        });
                                        return `<div class="book-item mb-2 flex items-stretch">
                                            <div class="flex justify-between items-center w-full py-2 px-4">
                                                <span class="me-2 block wrap-break-word my-auto" style="white-space: pre-line">${updatedInfo}</span>
                                            </div>
                                        </div>`;
                                    }).join('');

                                    modalBody.innerHTML = formattedBooks;
                                });
                            }
                        });
                        </script>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation" class="mt-6">
                                <ul class="pagination justify-center">
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $classification_filter ? '&classification=' . urlencode($classification_filter) : ''; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>  
        </div>
    </main>
    <div class="modal fade" id="addSchoolModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-bold">Add New School</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    <form id="addSchoolForm" method="POST" class="needs-validation" novalidate>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School ID</label>
                                <input type="text" name="school_id" class="form-control" required
                                       pattern="^[A-Za-z0-9-]+$"
                                       title="School ID can only contain letters, numbers, and hyphens">
                                <div class="invalid-feedback">Please enter a valid School ID</div>
                                <small class="text-muted">Must be unique, letters and numbers only</small>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School Name</label>
                                <input type="text" name="school_name" class="form-control" required
                                       minlength="3"
                                       title="School name must be at least 3 characters long">
                                <div class="invalid-feedback">Please enter a valid school name (min. 3 characters)</div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School Email</label>
                                <input type="email" name="school_email" class="form-control" required
                                       pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$">
                                <div class="invalid-feedback">Please enter a valid email address</div>
                                <small class="text-muted">Must be unique</small>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School Head</label>
                                <input type="text" name="school_head" class="form-control" required
                                       minlength="3"
                                       title="School head name must be at least 3 characters long">
                                <div class="invalid-feedback">Please enter a valid name (min. 3 characters)</div>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">Classification</label>
                                <select name="classification" class="form-control" required>
                                    <option value="">Select Classification</option>
                                    <?php foreach ($classifications as $classification_name): ?>
                                        <option value="<?php echo htmlspecialchars($classification_name); ?>">
                                            <?php echo htmlspecialchars($classification_name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select a classification</div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 mt-6">
                            <button type="button" class="btn btn-light bg-white px-6" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success px-6" id="submitSchoolBtn">
                                <span class="spinner-border spinner-border-sm hidden" role="status" aria-hidden="true"></span>
                                <span class="btn-text">Add School</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit School Modal -->
    <div class="modal fade" id="editSchoolModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-bold">Edit School</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    <form id="editSchoolForm" method="POST" class="needs-validation" novalidate>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School ID</label>
                                <input type="text" name="school_id" class="form-control" required
                                       pattern="^[A-Za-z0-9-]+$"
                                       title="School ID can only contain letters, numbers, and hyphens">
                                <div class="invalid-feedback">Please enter a valid School ID</div>
                                <small class="text-muted">Must be unique, letters and numbers only</small>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School Name</label>
                                <input type="text" name="school_name" class="form-control" required
                                       minlength="3"
                                       title="School name must be at least 3 characters long">
                                <div class="invalid-feedback">Please enter a valid school name (min. 3 characters)</div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School Email</label>
                                <input type="email" name="school_email" class="form-control" required
                                       pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$">
                                <div class="invalid-feedback">Please enter a valid email address</div>
                                <small class="text-muted">Must be unique</small>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">School Head</label>
                                <input type="text" name="school_head" class="form-control" required
                                       minlength="3"
                                       title="School head name must be at least 3 characters long">
                                <div class="invalid-feedback">Please enter a valid name (min. 3 characters)</div>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label font-semibold">Classification</label>
                                <select name="classification" class="form-control" required>
                                    <option value="">Select Classification</option>
                                    <?php foreach ($classifications as $classification_name): ?>
                                        <option value="<?php echo htmlspecialchars($classification_name); ?>">
                                            <?php echo htmlspecialchars($classification_name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select a classification</div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 mt-6">
                            <button type="button" class="btn btn-light bg-white px-6" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success px-6" id="editSubmitBtn">
                                <span class="spinner-border spinner-border-sm hidden" role="status" aria-hidden="true"></span>
                                <span class="btn-text">Save Changes</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    // Form validation and submission handling for edit school form
    (function() {
        'use strict';

        const editForm = document.getElementById('editSchoolForm');
        const editSubmitBtn = editForm.querySelector('#editSubmitBtn');
        const editSpinnerEl = editSubmitBtn.querySelector('.spinner-border');
        const editBtnTextEl = editSubmitBtn.querySelector('.btn-text');

        // Add hidden input for edit mode
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'edit';
        editForm.appendChild(actionInput);

        editForm.addEventListener('submit', function(event) {
            event.preventDefault();
            event.stopPropagation();

            if (this.checkValidity()) {
                // Show loading state
                editSubmitBtn.disabled = true;
                editSpinnerEl.classList.remove('hidden');
                editBtnTextEl.textContent = 'Saving...';

                // Submit form data with edit action
                const formData = new FormData(this);
                formData.append('original_school_id', this.querySelector('[name="school_id"]').getAttribute('data-original-id'));

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: data.message,
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        throw new Error(data.message);
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: error.message || 'An error occurred while saving the school.'
                    });
                })
                .finally(() => {
                    // Reset loading state
                    editSubmitBtn.disabled = false;
                    editSpinnerEl.classList.add('hidden');
                    editBtnTextEl.textContent = 'Save Changes';
                });
            }

            this.classList.add('was-validated');
        });

    })();

    function updateSearch() {
        const searchQuery = document.getElementById('searchInput').value;
        const classification = document.getElementById('classificationFilter').value;
        let url = '?';

        if (searchQuery) {
            url += 'search=' + encodeURIComponent(searchQuery);
        }

        if (classification) {
            url += (searchQuery ? '&' : '') + 'classification=' + encodeURIComponent(classification);
        }

        window.location.href = url;
    }

    // Form validation and submission handling
    (function() {
        'use strict';

        const form = document.getElementById('addSchoolForm');
        const submitBtn = form.querySelector('#submitSchoolBtn');
        const spinnerEl = submitBtn.querySelector('.spinner-border');
        const btnTextEl = submitBtn.querySelector('.btn-text');

        function editSchool(button) {
            const schoolId = button.dataset.schoolId;
            const schoolName = button.dataset.schoolName;
            const schoolEmail = button.dataset.schoolEmail;
            const schoolHead = button.dataset.schoolHead;
            const classification = button.dataset.classification;

            // Update form fields with school data
            const schoolIdInput = document.querySelector('#editSchoolForm [name="school_id"]');
            schoolIdInput.value = schoolId;
            schoolIdInput.setAttribute('data-original-id', schoolId);
            document.querySelector('#editSchoolForm [name="school_name"]').value = schoolName;
            document.querySelector('#editSchoolForm [name="school_email"]').value = schoolEmail;
            document.querySelector('#editSchoolForm [name="school_head"]').value = schoolHead;
            document.querySelector('#editSchoolForm [name="classification"]').value = classification;

            // Add a hidden input to indicate edit mode
            let actionInput = document.querySelector('#editSchoolForm [name="action"]');
            if (!actionInput) {
                actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                document.getElementById('editSchoolForm').appendChild(actionInput);
            }
            actionInput.value = 'edit';

            // Show modal
            new bootstrap.Modal(document.getElementById('editSchoolModal')).show();
        }
        function deleteSchool(schoolId, schoolName) {
            Swal.fire({
                title: 'Delete School',
                html: `Are you sure you want to delete ${schoolName}? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Send delete request
                    fetch('schools.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete&school_id=${encodeURIComponent(schoolId)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({
                                title: 'Deleted!',
                                text: data.message,
                                icon: 'success',
                                showConfirmButton: false,
                                timer: 1500
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            throw new Error(data.message || 'Failed to delete school');
                        }
                    })
                    .catch(error => {
                        Swal.fire('Error!', error.message, 'error');
                    });
                }
            });
        }

        window.editSchool = editSchool;
        window.deleteSchool = deleteSchool;

        // Real-time validation
        form.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                if (this.checkValidity()) {
                    this.classList.add('is-valid');
                }
            });
        });

        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            // Reset validation states
            this.classList.remove('was-validated');
            this.querySelectorAll('.is-valid').forEach(el => el.classList.remove('is-valid'));

            // Check form validity
            if (!this.checkValidity()) {
                e.stopPropagation();
                this.classList.add('was-validated');
                return;
            }

            // Show loading state
            submitBtn.disabled = true;
            spinnerEl.classList.remove('hidden');
            const isEdit = this.querySelector('[name="action"]')?.value === 'edit';
            btnTextEl.textContent = isEdit ? 'Updating...' : 'Adding...';

            try {
                const response = await fetch('schools.php', {
                    method: 'POST',
                    body: new FormData(this)
                });

                const data = await response.json();

                if (data.status === 'success') {
                    await Swal.fire({
                        title: 'Success!',
                        text: data.message,
                        icon: 'success',
                        showConfirmButton: false,
                        timer: 2500,
                        backdrop: 'rgba(0,0,0,0.4)',
                        customClass: {
                            popup: 'animated fadeInDown faster'
                        }
                    });
                    location.reload();
                } else {
                    throw new Error(data.message || 'An error occurred');
                }
            } catch (error) {
                Swal.fire({
                    title: 'Error!',
                    text: error.message || 'An unexpected error occurred',
                    icon: 'error',
                    confirmButtonColor: '#2E7D32'
                });
            } finally {
                submitBtn.disabled = false;
                spinnerEl.classList.add('hidden');
                btnTextEl.textContent = 'Add School';
            }
        });
    })();
    </script>
<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>
