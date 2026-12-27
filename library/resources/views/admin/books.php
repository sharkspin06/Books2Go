<?php

// Initialize notifications array
$notifications = \App\Notifications::current();
$show_notifications = ($_COOKIE['show_notifications'] ?? 'true') === 'true';

// Check if admin is logged in
if (!isset($identity['admin']) || $identity['admin'] !== true) {
    $reply->setStatusCode(302)->header('Location',url('/admin/login.php'));
    return;
}

// Get current page number
// Get search parameters
$search = isset($get['search']) ? trim($get['search']) : '';
$search_category = isset($get['category']) ? trim($get['category']) : '';

$page = isset($get['page']) ? (int)$get['page'] : 1;
$books_per_page = 30;
$offset = ($page - 1) * $books_per_page;

// Prepare WHERE clause for search
$where_clause = "1=1";
$params = [];

if (!empty($search)) {
    $where_clause .= " AND (b.title LIKE :search1 OR b.author LIKE :search2 OR b.publisher LIKE :search3 OR b.tags LIKE :search4)";
    $search_param = "%$search%";
    $params[':search1'] = $search_param;
    $params[':search2'] = $search_param;
    $params[':search3'] = $search_param;
    $params[':search4'] = $search_param;
}

if (!empty($search_category) && $search_category !== 'All Books') {
    $where_clause .= " AND b.category = :category";
    $params[':category'] = $search_category;
}

// Get total number of books for pagination with search
$count_query = "SELECT COUNT(*) FROM books b WHERE $where_clause";
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_books = $stmt->fetchColumn();
$total_pages = ceil($total_books / $books_per_page);

// Fetch all books with their borrowing status
$query = "SELECT b.*, 
          b.quantity as total_quantity,
          (SELECT COALESCE(SUM(bb2.quantity), 0)
           FROM borrowed_books bb2 
           JOIN borrowings br2 ON bb2.borrowing_id = br2.id 
           WHERE bb2.book_id = b.id 
           AND bb2.returned = 0
           AND br2.status IN ('approved', 'to pick-up', 'partially returned')) as currently_borrowed,
          b.quantity as original_quantity,
          (b.quantity - COALESCE((SELECT SUM(bb3.quantity) 
                                 FROM borrowed_books bb3 
                                 JOIN borrowings br3 ON bb3.borrowing_id = br3.id 
                                 WHERE bb3.book_id = b.id 
                                 AND bb3.returned = 0
                                 AND br3.status IN ('approved', 'to pick-up', 'partially returned')), 0)) as available_copies
          FROM books b
          WHERE $where_clause
          GROUP BY b.id
          ORDER BY b.title
          LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $books_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$books = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Books Management - Library Admin</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/books.css']) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>
<body>
    <!-- Mobile Menu Toggle -->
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
            <a class="nav-link active" href="books.php">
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

    <!-- Main Content -->
    <main class="admin-main">
        <div class="page-container fluid">
            <div class="admin-content">
                <div class="flex justify-between items-center mb-8">
                    <h1 class="page-header">Books Overview</h1>
                    <div class="flex gap-2 items-center">
                        <form class="flex gap-2" method="GET">
                            <input type="text" name="search" class="form-control" placeholder="Search books..." value="<?php echo htmlspecialchars($search); ?>">
                            <?php
                            // Fetch categories from database
                            $stmt = $pdo->query("SELECT category FROM categories ORDER BY category ASC");
                            $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
                            ?>
                            <select name="category" class="form-control">
                                <option value="All Books">All Books</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo htmlspecialchars($category); ?>" <?php echo $search_category === $category ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary">Search</button>
                            <?php if (!empty($search) || $search_category !== 'All Books'): ?>
                                <a href="books.php" class="btn btn-secondary">Clear</a>
                            <?php endif; ?>
                        </form>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addBookModal">
                            <i class="fas fa-plus"></i>
                            Add New Book
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>TITLE</th>
                                <th>AUTHOR</th>
                                <th>PUBLISHER</th>
                                <th>CATEGORY</th>
                                <th>Total Quantity</th>
                                <th>Currently Borrowed</th>
                                <th>Available Copies</th>
                                <th>STATUS</th>
                                <th style="width: 80px;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($books)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-6">
                                        <div class="text-muted">
                                            <i class="fas fa-book fa-2x mb-4"></i>
                                            <p class="mb-0">No books found in the library.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($books as $book): ?>
                                <tr>
                                    <td class="align-middle text-start">
                                        <div class="flex items-center">
                                            <?php if (!empty($book['cover_image'])): ?>
                                                <img src="../uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                                     alt="Cover of <?php echo htmlspecialchars($book['title']); ?>"
                                                     class="book-cover-thumb me-2" style="width: 50px; height: auto;">
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($book['title']); ?>
                                        </div>
                                    </td>
                                    <td class="align-middle"><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td class="align-middle"><?php echo htmlspecialchars($book['publisher']); ?></td>
                                    <td class="align-middle"><?php echo htmlspecialchars($book['category']); ?></td>
                                    <td class="align-middle">
                                        <span class="badge bg-secondary"><?php echo isset($book['original_quantity']) ? htmlspecialchars($book['original_quantity']) : '1'; ?> copies</span>
                                    </td>
                                    <td class="align-middle"><?php echo $book['currently_borrowed']; ?></td>
                                    <td class="align-middle"><?php echo $book['available_copies']; ?></td>
                                    <td class="align-middle">
                                        <?php 
                                        $available_copies = isset($book['available_copies']) ? (int)$book['available_copies'] : 0;
                                        if ($available_copies > 0): 
                                        ?>
                                            <span class="badge bg-success">AVAILABLE</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">NOT AVAILABLE</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle text-end">
                                        <div class="flex justify-end gap-1">
                                            <button class="action-btn edit-btn" onclick="editBook(<?php echo $book['id']; ?>)">
                                                <i class="fas fa-edit text-primary"></i>
                                            </button>
                                            <button class="action-btn delete-btn" onclick="deleteBook(<?php echo $book['id']; ?>)">
                                                <i class="fas fa-trash text-danger"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Book navigation" class="mt-6">
                        <ul class="pagination justify-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo ($page - 1); ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php
                            // Show limited page numbers with ellipsis
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);

                            if ($start > 1) {
                                echo '<li class="page-item"><a class="page-link" href="?page=1">1</a></li>';
                                if ($start > 2) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                            }

                            for ($i = $start; $i <= $end; $i++) {
                                echo '<li class="page-item ' . ($i === $page ? 'active' : '') . '">';
                                echo '<a class="page-link" href="?page=' . $i . '">' . $i . '</a>';
                                echo '</li>';
                            }

                            if ($end < $total_pages) {
                                if ($end < $total_pages - 1) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                                echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '">' . $total_pages . '</a></li>';
                            }
                            ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo ($page + 1); ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add Book Modal -->
    <div class="modal fade" id="addBookModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addBookForm" method="POST" enctype="multipart/form-data">
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Title</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Author</label>
                                <input type="text" name="author" class="form-control" required>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Publisher</label>
                                <input type="text" name="publisher" class="form-control" required>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Category</label>
                                <select name="category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category); ?>">
                                            <?php echo htmlspecialchars($category); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Accession Number</label>
                            <input type="text" name="accession_number" class="form-control" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Synopsis</label>
                            <textarea name="synopsis" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Tags</label>
                            <input type="text" name="tags" class="form-control" placeholder="Enter tags separated by commas (e.g. fiction, adventure, mystery)">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Max Copies Per User</label>
                                <input type="number" name="max_copies_per_user" class="form-control" min="1" value="1" required>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Min Copies Per User</label>
                                <input type="number" name="min_copies_per_user" class="form-control" min="1" value="1" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Cover Image</label>
                            <input type="file" name="cover_image" class="form-control" accept="image/*">
                            <div class="mt-2">
                                <img id="coverPreview" class="img-thumbnail" style="max-width: 150px; display: none;">
                            </div>
                        </div>
                        <div class="modal-footer px-0 pb-0">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Add Book</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Book Modal -->
    <div class="modal fade" id="editBookModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editBookForm" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="book_id" id="edit_book_id">
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Title</label>
                                <input type="text" name="title" id="edit_title" class="form-control" required>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Author</label>
                                <input type="text" name="author" id="edit_author" class="form-control" required>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Publisher</label>
                                <input type="text" name="publisher" id="edit_publisher" class="form-control" required>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Category</label>
                                <select name="category" id="edit_category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category); ?>">
                                            <?php echo htmlspecialchars($category); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Accession Number</label>
                            <input type="text" name="accession_number" id="edit_accession_number" class="form-control" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Synopsis</label>
                            <textarea name="synopsis" id="edit_synopsis" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Tags</label>
                            <input type="text" name="tags" id="edit_tags" class="form-control" placeholder="Enter tags separated by commas (e.g. fiction, adventure, mystery)">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" id="edit_quantity" class="form-control" min="1" required>
                        </div>
                        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Max Copies Per User</label>
                                <input type="number" name="max_copies_per_user" id="edit_max_copies" class="form-control" min="1" required>
                            </div>
                            <div class="md:col-span-6 mb-4">
                                <label class="form-label">Min Copies Per User</label>
                                <input type="number" name="min_copies_per_user" id="edit_min_copies" class="form-control" min="1" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Cover Image</label>
                            <input type="file" name="cover_image" id="edit_cover_image" class="form-control" accept="image/*">
                            <small class="text-muted">Leave empty to keep current image</small>
                            <div class="mt-2">
                                <img id="editCoverPreview" class="img-thumbnail" style="max-width: 150px; display: none;">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal fade" id="successModal" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
            <div class="modal-content border-0 shadow">
                <div class="modal-body p-6 text-center">
                    <i class="fas fa-check-circle text-success" style="font-size: 48px;"></i>
                    <p class="mt-4 mb-0" id="successMessage">Successfully Updated</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Success Modal -->
    <div class="modal fade" id="deleteSuccessModal" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
            <div class="modal-content border-0 shadow">
                <div class="modal-body p-6 text-center">
                    <i class="fas fa-trash-alt text-danger mb-4" style="font-size: 48px;"></i>
                    <h5 class="mb-4">Book Deleted Successfully</h5>
                    <p class="text-muted mb-0">The book has been permanently removed from the library.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Message Modal -->
    <div class="modal fade" id="messageModal" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
            <div class="modal-content border-0 shadow">
                <div class="modal-body p-6 text-center">
                    <p class="mb-6">Are you sure you want to delete this book? This action cannot be undone.</p>
                    <div class="flex justify-center gap-4">
                        <button type="button" class="btn btn-light px-6" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success px-6" id="confirmDeleteBtn">OK</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.querySelector('.admin-sidebar').classList.toggle('active');
        }

        let bookToDelete = null;

        function deleteBook(bookId) {
            bookToDelete = bookId;
            new bootstrap.Modal(document.getElementById('messageModal')).show();
        }

        // Handle delete confirmation
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (!bookToDelete) return;

            // Show loading state
            const btn = this;
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Deleting...';

            const formData = new FormData();
            formData.append('book_id', bookToDelete);

            fetch('delete_book.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.status === 'success') {
                    // Close the message modal first
                    bootstrap.Modal.getInstance(document.getElementById('messageModal')).hide();
                    // Then show the success modal
                    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                    document.getElementById('successMessage').textContent = 'Book Deleted Successfully';
                    successModal.show();
                    setTimeout(() => {
                        successModal.hide();
                        window.location.reload();
                    }, 2000);
                } else if (result.status === 'error') {
                    // Show error message in the message modal
                    const messageModal = document.getElementById('messageModal');
                    messageModal.querySelector('.modal-body p').textContent = result.message;
                    messageModal.querySelector('#confirmDeleteBtn').style.display = 'none';
                    messageModal.querySelector('.btn-light').textContent = 'Close';
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                } else {
                    alert('Error deleting book: ' + result);
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                    bootstrap.Modal.getInstance(document.getElementById('messageModal')).hide();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting book');
                btn.disabled = false;
                btn.innerHTML = originalText;
                bootstrap.Modal.getInstance(document.getElementById('messageModal')).hide();
            });
        });

        // Handle edit book
        function editBook(bookId) {
            fetch('get_book.php?id=' + bookId)
                .then(response => response.json())
                .then(book => {
                    document.getElementById('edit_book_id').value = book.id;
                    document.getElementById('edit_title').value = book.title;
                    document.getElementById('edit_author').value = book.author;
                    document.getElementById('edit_publisher').value = book.publisher;
                    document.getElementById('edit_category').value = book.category;
                    document.getElementById('edit_synopsis').value = book.synopsis || '';
                    document.getElementById('edit_quantity').value = book.quantity;
                    document.getElementById('edit_max_copies').value = book.max_copies_per_user;
                    document.getElementById('edit_min_copies').value = book.min_copies_per_user;
                    document.getElementById('edit_tags').value = book.tags || '';
                    document.getElementById('edit_accession_number').value = book.accession_number || '';

                    // Show cover preview if exists
                    const preview = document.getElementById('editCoverPreview');
                    if (book.cover_image) {
                        preview.src = public_path('uploads/covers/') + book.cover_image;
                        preview.style.display = 'block';
                    } else {
                        preview.style.display = 'none';
                    }

                    // Show the modal
                    new bootstrap.Modal(document.getElementById('editBookModal')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading book data');
                });
        }

        // Handle edit book form submission
        document.getElementById('editBookForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';

            fetch('update_book.php', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Close the edit modal first
                    bootstrap.Modal.getInstance(document.getElementById('editBookModal')).hide();
                    // Then show the success modal
                    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                    document.getElementById('successMessage').textContent = result.message;
                    successModal.show();
                    setTimeout(() => {
                        successModal.hide();
                        window.location.reload();
                    }, 1500);
                } else if (result.message && result.message.includes('Accession Number already exists')) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Duplicate Accession Number',
                        text: result.message,
                        confirmButtonColor: '#3085d6'
                    });
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error updating book: ' + result.message,
                        confirmButtonColor: '#3085d6'
                    });
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating book');
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        });

        // Handle add book form submission
        document.getElementById('addBookForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Adding...';

            fetch('add_book.php', {
                method: 'POST',
                body: new FormData(this)
            })
            .then(response => response.json())
            .then(result => {
                if (result.status === 'success') {
                    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                    document.getElementById('successMessage').textContent = 'Book Added Successfully';
                    successModal.show();
                    setTimeout(() => {
                        successModal.hide();
                        window.location.reload();
                    }, 1500);
                } else if (result.error && result.error.includes('Accession Number already exists')) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Duplicate Accession Number',
                        text: result.error,
                        confirmButtonColor: '#3085d6'
                    });
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error adding book: ' + (result.error || 'Unknown error'),
                        confirmButtonColor: '#3085d6'
                    });
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding book');
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        });

        // Preview image before upload
        function previewImage(input, previewId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                const preview = document.getElementById(previewId);

                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        // Add event listeners for image preview
        document.querySelector('input[name="cover_image"]').addEventListener('change', function() {
            previewImage(this, 'coverPreview');
        });

        document.getElementById('edit_cover_image').addEventListener('change', function() {
            previewImage(this, 'editCoverPreview');
        });
    </script>

    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center py-6">
                    <i class="fas fa-check-circle text-success mb-4" style="font-size: 3rem;"></i>
                    <p class="mb-0" id="successMessage"></p>
                </div>
            </div>
        </div>
    </div>
<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>
