<?php

// Get notifications using the centralized handler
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

// Function to get status badge class
$usersBadge = static function($status) {
    switch ($status) {
        case 'pending':
            return 'bg-warning';
        case 'approved':
            return 'bg-success';
        case 'rejected':
            return 'bg-danger';
        case 'returned':
            return 'bg-primary';
        case 'to pick-up':
            return 'bg-info';
        case 'overdue':
            return 'bg-danger';
        default:
            return 'bg-secondary';
    }
};

// Get total number of borrowings (excluding those with all books returned)
$total_items = $pdo->query("SELECT COUNT(*) FROM borrowings b WHERE b.status NOT IN ('returned', 'rejected')")->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

// Fetch borrowings with their books (only show borrowings with unreturned books)
$query = "SELECT b.*, s.school_name, s.school_email, s.school_head,
          GROUP_CONCAT(CASE WHEN bb.returned = 0 THEN
                  CONCAT(bk.id, ':', bk.title, ' (', bb.quantity, ' copies)',
                      CASE 
                          WHEN EXISTS (SELECT 1 FROM borrowed_books bb3 
                                     WHERE bb3.borrowing_id = b.id 
                                     AND bb3.book_id = bk.id 
                                     AND bb3.returned = 1) THEN ' - Partially Returned'
                          ELSE ''
                      END)
              END
          {$separator} ', ') as borrowed_books,
          COUNT(DISTINCT CASE WHEN bb.returned = 0 THEN bb.book_id END) as total_books,
          SUM(CASE WHEN bb.returned = 0 THEN bb.quantity ELSE 0 END) as total_copies,
          b.borrower_contact as contact_number,
          CASE
              WHEN b.status = 'approved' AND b.return_date < CURDATE() THEN 'overdue'
              WHEN EXISTS (SELECT 1 FROM borrowed_books bb3 WHERE bb3.borrowing_id = b.id AND bb3.returned = 1) 
                   AND EXISTS (SELECT 1 FROM borrowed_books bb4 WHERE bb4.borrowing_id = b.id AND bb4.returned = 0) 
              THEN 'partially returned'
              ELSE b.status
          END as display_status
          FROM borrowings b
          LEFT JOIN borrowed_books bb ON b.id = bb.borrowing_id
          LEFT JOIN books bk ON bb.book_id = bk.id
          LEFT JOIN schools s ON b.employee_id = s.sdolibhub_id
          WHERE b.status NOT IN ('returned', 'rejected', 'returned overdue')
          AND EXISTS (SELECT 1 FROM borrowed_books bb2 WHERE bb2.borrowing_id = b.id AND bb2.returned = 0)
          GROUP BY b.id
          ORDER BY b.created_at DESC
          LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($query);
$stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$borrowings = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Library Management System</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/users.css']) ?>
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
            <a class="nav-link active" href="users.php">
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
        <div class="w-full px-3">
            <h1 class="page-header">Borrowers Overview</h1>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>BORROWER</th>
                                    <th>SDOLIBHUB ID</th>
                                    <th class="text-center">SCHOOL</th>
                                    <th>BOOKS BORROWED</th>
                                    <th>RETURN DATE</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($borrowings as $borrowing): ?>
                                    <tr>
                                        <td>
                                            <div class="flex flex-col">
                                                <span class="font-bold"><?php echo htmlspecialchars($borrowing['borrower_name']); ?></span>
                                                <small class="text-muted"><?php echo htmlspecialchars($borrowing['borrower_email']); ?></small>
                                                <small class="text-muted"><?php echo htmlspecialchars($borrowing['contact_number']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($borrowing['employee_id']); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($borrowing['school_name']); ?></td>
                                        <td><?php 
                                                    if (!empty($borrowing['borrowed_books'])) {
                                                        $books_raw = explode(', ', htmlspecialchars($borrowing['borrowed_books']));
                                                        $books = array_map(function($book) {
                                                            if (preg_match('/^\d+:(.+?)\s*\((\d+)\s*copies\)\s*-\s*(.+)$/', $book, $matches)) {
                                                                $title = trim($matches[1]);
                                                                $quantity = $matches[2];
                                                                $status = $matches[3];
                                                                $status_class = $status === 'Returned' ? 'text-success' : '';
                                                                return "<strong>{$title}</strong> ({$quantity} " . ($quantity == 1 ? 'copy' : 'copies') . ") <span class='{$status_class}'>{$status}</span>";
                                                            }
                                                            return preg_replace('/^\d+:/', '', $book);
                                                        }, $books_raw);
                                                        echo implode('<br>', $books);
                                                    } else {
                                                        echo '<em class="text-muted">No books borrowed</em>';
                                                    }
                                                ?></span>
                                                <?php if (!empty($borrowing['borrowed_books'])): ?>
                                                <div class="text-muted">
                                                    <small>Total: <?php echo $borrowing['total_copies']; ?> <?php echo $borrowing['total_copies'] == 1 ? 'copy' : 'copies'; ?></small>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo date('F j, Y', strtotime($borrowing['return_date'])); ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?php echo $usersBadge($borrowing['display_status']); ?>">
                                                <?php echo ucfirst($borrowing['display_status']); ?>
                                            </span>
                                        </td>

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
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Return Overdue Books Modal -->
    <div class="modal fade" id="returnOverdueBooksModal" tabindex="-1" aria-labelledby="returnOverdueBooksModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #f0ad4e, #ec971f)">
                    <h5 class="modal-title font-bold text-white" id="returnOverdueBooksModalLabel">
                        <i class="fas fa-exclamation-circle me-2"></i>Return Overdue Books
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h6 class="font-bold m-0">Overdue Books</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllOverdueBooks">
                            <label class="form-check-label" for="selectAllOverdueBooks">
                                Select All Books
                            </label>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">Select</th>
                                    <th>Book Title</th>
                                    <th style="width: 150px;">Return Quantity</th>
                                </tr>
                            </thead>
                            <tbody id="overdueBooksList"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="button" class="btn btn-warning" onclick="confirmOverdueReturn()">
                        <i class="fas fa-check me-2"></i>Return Overdue Books
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Return Books Modal -->
    <div class="modal fade" id="returnBooksModal" tabindex="-1" aria-labelledby="returnBooksModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-green), var(--secondary-green))">
                    <h5 class="modal-title font-bold text-white" id="returnBooksModalLabel">
                        <i class="fas fa-book-reader me-2"></i>Return Books
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h6 class="font-bold m-0">Borrowed Books</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAllBooks">
                            <label class="form-check-label" for="selectAllBooks">
                                Select All Books
                            </label>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">Select</th>
                                    <th>Book Title</th>
                                    <th style="width: 150px;">Return Quantity</th>
                                </tr>
                            </thead>
                            <tbody id="booksList"></tbody>
                        </table>
                    </div>
                    <div class="invalid-feedback block" id="quantityError"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="button" class="btn btn-success" onclick="confirmReturn()">
                        <i class="fas fa-check me-2"></i>Return Selected Books
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    let selectedBorrowingId = null;
    let selectedBooks = [];

    function showReturnModal(borrowingId, books, returnType = 'regular') {
        selectedBorrowingId = borrowingId;
        const modalId = returnType === 'overdue' ? 'overdueBooksList' : 'booksList';
        const selectAllId = returnType === 'overdue' ? 'selectAllOverdueBooks' : 'selectAllBooks';
        populateBooksList(books, modalId, selectAllId);
        const modalElement = returnType === 'overdue' ? 'returnOverdueBooksModal' : 'returnBooksModal';
        const modal = new bootstrap.Modal(document.getElementById(modalElement));
        modal.show();
    }

    function showOverdueReturnModal(borrowingId, books) {
        selectedBorrowingId = borrowingId;
        populateBooksList(books, 'overdueBooksList', 'selectAllOverdueBooks');
        const returnOverdueBooksModal = new bootstrap.Modal(document.getElementById('returnOverdueBooksModal'));
        returnOverdueBooksModal.show();
    }

    function populateBooksList(books, listId, selectAllId) {
        const booksArray = books.split('), ').map(book => book + (book.endsWith(')') ? '' : ')')).filter(book => book.trim());
        const booksListHtml = booksArray.map((book) => {
            const matches = book.match(/^(\d+):(.+?)\s*\((\d+)(?:,(\d+))?\s*cop(?:y|ies)\)$/);
            if (!matches) return '';
            const [, bookId, bookTitle, totalCopies, remainingCopies] = matches;
            const copies = remainingCopies || totalCopies;
            return `
                <tr>
                    <td class="text-center">
                        <div class="form-check">
                            <input class="form-check-input book-checkbox" type="checkbox" value="${bookId}" 
                                data-book-id="${bookId}" data-total-copies="${copies}" id="book${bookId}">
                        </div>
                    </td>
                    <td>
                        <label class="form-check-label w-full" for="book${bookId}">
                            ${bookTitle}
                            <small class="text-muted block">
                                ${remainingCopies ? 
                                    `Remaining: ${copies} out of ${totalCopies} ${totalCopies == 1 ? 'copy' : 'copies'} <span class="badge bg-warning">Partially Returned</span>` : 
                                    `Total: ${copies} ${copies == 1 ? 'copy' : 'copies'}`
                                }
                            </small>
                        </label>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input type="number" class="form-control return-quantity" 
                                id="quantity${bookId}" 
                                min="1" 
                                max="${copies}" 
                                value="${copies}"
                                data-book-id="${bookId}">
                            <span class="input-group-text">copies</span>
                        </div>
                    </td>
                </tr>`;
        }).join('');

        document.getElementById(listId).innerHTML = booksListHtml;
        document.getElementById(selectAllId).checked = false;

        const selectAllCheckbox = document.getElementById(selectAllId);
        const bookCheckboxes = document.querySelectorAll('.book-checkbox');

        selectAllCheckbox.addEventListener('change', function() {
            bookCheckboxes.forEach(checkbox => checkbox.checked = this.checked);
        });
    }

    function confirmReturn() {
        processReturn('regular');
    }

    function confirmOverdueReturn() {
        processReturn('overdue');
    }

    async function processReturn(returnType) {
        const modalId = returnType === 'overdue' ? 'overdueBooksList' : 'booksList';
        const selectedCheckboxes = document.querySelectorAll(`#${modalId} .book-checkbox:checked`);

        if (selectedCheckboxes.length === 0) {
            Swal.fire({
                title: 'Error!',
                text: 'Please select at least one book to return',
                icon: 'error',
                confirmButtonText: 'OK'
            });
            return;
        }

        // Validate return quantities
        let hasInvalidQuantity = false;
        selectedCheckboxes.forEach(checkbox => {
            const bookId = checkbox.dataset.bookId;
            const quantityInput = document.getElementById(`quantity${bookId}`);
            const maxQuantity = parseInt(quantityInput.getAttribute('max'));
            const returnQuantity = parseInt(quantityInput.value);

            if (returnQuantity <= 0 || returnQuantity > maxQuantity) {
                hasInvalidQuantity = true;
                quantityInput.classList.add('is-invalid');
            } else {
                quantityInput.classList.remove('is-invalid');
            }
        });

        if (hasInvalidQuantity) {
            Swal.fire({
                title: 'Error!',
                text: 'Please enter valid return quantities (must be greater than 0 and not exceed borrowed quantity)',
                icon: 'error',
                confirmButtonText: 'OK'
            });
            return;
        }

        selectedBooks = Array.from(selectedCheckboxes).map(checkbox => {
            const bookId = checkbox.dataset.bookId;
            const quantity = document.getElementById(`quantity${bookId}`).value;
            return {
                bookId: bookId,
                quantity: parseInt(quantity)
            };
        });

        const confirmTitle = returnType === 'overdue' ? 'Confirm Overdue Return' : 'Confirm Return';
        const confirmText = returnType === 'overdue' 
            ? 'Are you sure you want to return these overdue books? Any applicable late fees should be collected.'
            : 'Are you sure you want to return the selected books?';

        Swal.fire({
            title: confirmTitle,
            text: confirmText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: returnType === 'overdue' ? '#f0ad4e' : '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes',
            cancelButtonText: 'No'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const formData = new FormData();
                    formData.append('borrowing_id', selectedBorrowingId);
                    formData.append('status', 'returned');
                    formData.append('returned_books', JSON.stringify(selectedBooks));

                    const response = await fetch('update_borrowing_status.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        if (data.warning) {
                            await Swal.fire({
                                title: 'Success with Warning',
                                text: data.warning,
                                icon: 'warning',
                                confirmButtonText: 'OK'
                            });
                        } else {
                            await Swal.fire({
                                title: 'Success!',
                                text: data.message || 'Books returned successfully!',
                                icon: 'success',
                                confirmButtonText: 'OK'
                            });
                        }
                        location.reload();
                    } else {
                        throw new Error(data.message || 'Error updating status');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await Swal.fire({
                        title: 'Error!',
                        text: error.message || 'An error occurred while returning the books',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
                const modal = bootstrap.Modal.getInstance(document.getElementById('returnBooksModal'));
                modal.hide();
            }
        });
    }

    function sendOverdueNotification(borrowingId, borrowerEmail, borrowerName) {
        Swal.fire({
            title: 'Send Overdue Notification',
            text: 'Do you want to send an overdue notification to ' + borrowerName + '?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, send notification'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const formData = new FormData();
                    formData.append('borrowing_id', borrowingId);
                    formData.append('borrower_email', borrowerEmail);
                    formData.append('borrower_name', borrowerName);

                    const response = await fetch('send_overdue_notification.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        await Swal.fire({
                            title: 'Success!',
                            text: 'Overdue notification sent successfully!',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        });
                    } else {
                        throw new Error(data.message || 'Error sending notification');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await Swal.fire({
                        title: 'Error!',
                        text: error.message || 'An error occurred while sending the notification',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            }
        });
    }

    function updateStatus(borrowingId, status, returnedBooks = null) {
        let title, text;

        switch(status) {
            case 'to pick-up':
                title = 'Accept Borrowing Request';
                text = 'Do you want to ACCEPT this borrowing request?';
                break;
            case 'rejected':
                title = 'Reject Borrowing Request';
                text = 'Do you want to REJECT this borrowing request?';
                break;
            case 'approved':
                title = 'Confirm Pick-up';
                text = 'Books/s already been Picked-up?';
                break;
            case 'returned':
                title = 'Return Books';
                text = 'Are you sure you want to mark these books as returned?';
                break;
            default:
                title = 'Update Status';
                text = `Are you sure you want to ${status} this borrowing request?`;
        }

        Swal.fire({
            title: title,
            text: text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes',
            cancelButtonText: 'No'
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const formData = new FormData();
                    formData.append('borrowing_id', borrowingId);
                    formData.append('status', status);
                    if (returnedBooks) {
                        formData.append('returned_books', JSON.stringify(returnedBooks));
                    }

                    const response = await fetch('update_borrowing_status.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        if (data.warning) {
                            await Swal.fire({
                                title: 'Success with Warning',
                                text: data.warning,
                                icon: 'warning',
                                confirmButtonText: 'OK'
                            });
                        } else {
                            await Swal.fire({
                                title: status === 'rejected' ? 'Borrow Rejected' : 'Success!',
                                text: data.message || 'Status updated successfully!',
                                icon: status === 'rejected' ? 'info' : 'success',
                                confirmButtonText: 'OK'
                            });
                        }
                        location.reload();
                    } else {
                        throw new Error(data.message || 'Error updating status');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await Swal.fire({
                        title: 'Error!',
                        text: error.message || 'An error occurred while updating the status',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            }
        });
    }
    </script>
<form hidden method="post" action="logout.php" id="logout-form"><?= csrf_field() ?></form>
</body>
</html>