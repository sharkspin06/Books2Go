<?php

$notifications = \App\Notifications::current();
$show_notifications = ($_COOKIE['show_notifications'] ?? 'true') === 'true';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Library Management System</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/notification.css']) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

</head>
<body>
<button class="mobile-toggle md:hidden!">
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
            <a class="nav-link active" href="notification.php">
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

    <main class="admin-main">
        <h1 class="page-header">Notifications</h1>

        <?php if (empty($notifications['new_borrowings']) && empty($notifications['upcoming_returns']) && empty($notifications['overdue_books']) && empty($notifications['to_pickup'])): ?>
            <div class="notification-group">
                <div class="empty-notification">
                    <i class="fas fa-bell-slash fa-3x mb-4"></i>
                    <h3>No New Notifications</h3>
                    <p>You're all caught up! Check back later for new updates.</p>
                </div>
            </div>
        <?php else: ?>
            <!-- New Borrowings -->
            <?php if (!empty($notifications['new_borrowings'])): ?>
            <div class="notification-group">
                <h3>
                    <i class="fas fa-bell text-primary"></i> 
                    New Borrowing Requests
                    <span class="notification-count"><?php echo count($notifications['new_borrowings']); ?></span>
                </h3>
                <?php foreach ($notifications['new_borrowings'] as $borrowing): ?>
                <div class="alert alert-primary">
                    <strong><?php echo htmlspecialchars($borrowing['borrower_name']); ?></strong> has requested to borrow:
                    <?php echo htmlspecialchars($borrowing['book_titles']); ?>
                    <br>
                    <small>Requested on: <?php echo date('F j, Y g:i A', strtotime($borrowing['created_at'])); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Upcoming Returns -->
            <?php if (!empty($notifications['upcoming_returns'])): ?>
            <div class="notification-group">
                <h3>
                    <i class="fas fa-clock text-warning"></i> 
                    Upcoming Returns
                    <span class="notification-count"><?php echo count($notifications['upcoming_returns']); ?></span>
                </h3>
                <?php foreach ($notifications['upcoming_returns'] as $borrowing): ?>
                <div class="alert alert-warning">
                    <strong><?php echo htmlspecialchars($borrowing['borrower_name']); ?></strong> is due to return:
                    <?php echo htmlspecialchars($borrowing['book_titles']); ?>
                    <br>
                    <small>Return Date: <?php echo date('F j, Y', strtotime($borrowing['return_date'])); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Overdue Books -->
            <?php if (!empty($notifications['overdue_books'])): ?>
            <div class="notification-group">
                <h3>
                    <i class="fas fa-exclamation-circle text-danger"></i> 
                    Overdue Books
                    <span class="notification-count"><?php echo count($notifications['overdue_books']); ?></span>
                </h3>
                <?php foreach ($notifications['overdue_books'] as $borrowing): ?>
                <div class="alert alert-danger">
                    <strong><?php echo htmlspecialchars($borrowing['borrower_name']); ?></strong> has overdue books:
                    <?php echo htmlspecialchars($borrowing['book_titles']); ?>
                    <br>
                    <small>Was due: <?php echo date('F j, Y', strtotime($borrowing['return_date'])); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Books to Pick Up -->
            <?php if (!empty($notifications['to_pickup'])): ?>
            <div class="notification-group">
                <h3>
                    <i class="fas fa-hand-holding text-info"></i> 
                    Books Ready for Pickup
                    <span class="notification-count"><?php echo count($notifications['to_pickup']); ?></span>
                </h3>
                <?php foreach ($notifications['to_pickup'] as $borrowing): ?>
                <div class="alert alert-info">
                    <strong><?php echo htmlspecialchars($borrowing['borrower_name']); ?></strong> needs to pick up:
                    <?php echo htmlspecialchars($borrowing['book_titles']); ?>
                    <br>
                    <small>Pickup Date: <?php echo date('F j, Y', strtotime($borrowing['pickup_date'])); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileToggle = document.querySelector('.mobile-toggle');
            const sidebar = document.querySelector('.admin-sidebar');
            const mainContent = document.querySelector('.admin-main');

            // Create overlay element
            const overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            document.body.appendChild(overlay);

            // Toggle sidebar
            function toggleSidebar() {
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
            }

            // Add click events
            mobileToggle.addEventListener('click', toggleSidebar);
            overlay.addEventListener('click', toggleSidebar);

            // Close sidebar on window resize if screen becomes larger
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768 && sidebar.classList.contains('active')) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>