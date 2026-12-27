<?php

// Get notifications using the centralized handler
$notifications = \App\Notifications::current();
$show_notifications = ($_COOKIE['show_notifications'] ?? 'true') === 'true';

// Initialize filters
$where_conditions = [];
$params = [];

// Date range filter
$start_date = isset($get['start_date']) ? $get['start_date'] : '';
$end_date = isset($get['end_date']) ? $get['end_date'] : '';

if ($start_date) {
    $where_conditions[] = 'b.created_at >= ?';
    $params[] = $start_date . ' 00:00:00';
}
if ($end_date) {
    $where_conditions[] = 'b.created_at <= ?';
    $params[] = $end_date . ' 23:59:59';
}

// Status filter
$status = isset($get['status']) ? $get['status'] : '';
if ($status) {
    $where_conditions[] = 'b.status = ?';
    $params[] = $status;
}

// Build WHERE clause
$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get borrowing history with pagination
$page = isset($get['page']) ? (int)$get['page'] : 1;
$items_per_page = 20;
$offset = ($page - 1) * $items_per_page;

// Get total number of records for pagination
$count_query = "SELECT COUNT(*) FROM borrowings b $where_clause";
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_items = $stmt->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

// Fetch borrowing history
$query = "SELECT b.*, 
          GROUP_CONCAT(CONCAT(bk.title, ' (', bb.quantity, ' ', CASE WHEN bb.quantity = 1 THEN 'copy' ELSE 'copies' END, ')', CASE WHEN bb.returned = 1 THEN ' - Returned' ELSE '' END) {$separator} '\n') as borrowed_books,
          GROUP_CONCAT(CONCAT(bb.id, ':', bb.book_id, ':', bb.returned) {$separator} ',') as book_details,
          COUNT(DISTINCT bb.book_id) as total_books,
          SUM(bb.quantity) as total_copies,
          SUM(CASE WHEN bb.returned = 1 THEN 1 ELSE 0 END) as returned_books_count,
          CASE 
              WHEN b.return_date < CURDATE() AND b.status IN ('approved', 'to pick-up') THEN 'overdue'
              ELSE b.status
          END as status
          FROM borrowings b
          LEFT JOIN borrowed_books bb ON b.id = bb.borrowing_id
          LEFT JOIN books bk ON bb.book_id = bk.id
          $where_clause
          GROUP BY b.id
          ORDER BY b.created_at DESC
          LIMIT ? OFFSET ?";          
$stmt = $pdo->prepare($query);
// Add all the WHERE clause parameters
foreach ($params as $index => $param) {
    $stmt->bindValue($index + 1, $param);
}
// Then add the pagination parameters
$stmt->bindValue(count($params) + 1, $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();
$borrowings = $stmt->fetchAll();

// Function to get status badge class
$borrowing_historyBadge = static function($status) {
    switch ($status) {
        case 'pending':
            return 'bg-warning';
        case 'approved':
            return 'bg-success';
        case 'rejected':
            return 'bg-danger';
        case 'returned':
            return 'bg-primary';
        case 'returned overdue':
            return 'bg-danger';
        case 'overdue':
            return 'bg-danger';
        default:
            return 'bg-secondary';
    }
};
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowing History - Library Management System</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/borrowing_history.css']) ?>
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
            <?php if (isset($identity['is_super_admin']) && $identity['is_super_admin']): ?>
                <a href="admin.php" class="nav-link">
                    <i class="fas fa-users"></i> Manage Admins
                </a>
            <?php endif; ?>
            <a class="nav-link active" href="borrowing_history.php">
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
        <div class="page-container fluid">
            <h1 class="page-header">Borrowing History</h1>
            <div class="admin-content">
                <!-- Filters -->
                <div class="card mb-6">
                    <div class="card-body">
                        <form method="GET" class="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <div class="md:col-span-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                            </div>
                            <div class="md:col-span-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                            </div>
                            <div class="md:col-span-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="">All</option>
                                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    <option value="to pick-up" <?php echo $status === 'to pick-up' ? 'selected' : ''; ?>>To Pick-up</option>
                                    <option value="overdue" <?php echo $status === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                                    <option value="returned" <?php echo $status === 'returned' ? 'selected' : ''; ?>>Returned</option>
                                    <option value="returned overdue" <?php echo $status === 'returned overdue' ? 'selected' : ''; ?>>Returned Overdue</option>
                                </select>
                            </div>
                            <div class="md:col-span-3 flex items-end">
                                <button type="submit" class="btn btn-primary">Apply Filters</button>
                                <a href="borrowing_history.php" class="btn btn-secondary ms-2">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Borrowing History Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Borrower Name</th>
                                <th class="text-center">School</th>
                                <th>Books</th>
                                <th class="text-center">Total Books</th>
                                <th class="text-center">Pickup Date</th>
                                <th class="text-center">Return Date</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrowings as $borrowing): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($borrowing['borrower_name']); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($borrowing['school_name']); ?></td>
                                <td>
                                    <?php 
                                    $books = explode('\n', $borrowing['borrowed_books']);
                                    $book_details = array_map(function($detail) {
                                        list($bb_id, $book_id, $returned) = explode(':', $detail);
                                        return ['bb_id' => $bb_id, 'book_id' => $book_id, 'returned' => $returned];
                                    }, explode(',', $borrowing['book_details']));

                                    foreach($books as $index => $book): ?>
                                        <div class="book-item mb-2">
                                            <div class="flex justify-between items-start">
                                                <span class="me-2 block wrap-break-word" style="white-space: pre-line"><?php echo htmlspecialchars($book); ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="text-center"><?php echo $borrowing['total_copies']; ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($borrowing['pickup_date']); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($borrowing['return_date']); ?></td>
                                <td class="text-center">
                                    <span class="badge <?php echo $borrowing_historyBadge($borrowing['status']); ?>">
                                        <?php echo ucfirst(htmlspecialchars($borrowing['status'])); ?>
                                    </span>
                                </td>
                                <td class="text-center"><?php echo htmlspecialchars($borrowing['created_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-6">
                    <ul class="pagination justify-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&status=<?php echo $status; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>   
        </div> 
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>