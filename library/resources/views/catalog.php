<?php
$highlight = static function ($text, $search) {
    $escaped = e($text);
    return $search === "" ? $escaped : preg_replace("/(".preg_quote(e($search), "/").")/iu", '<span class="search-highlight">$1</span>', $escaped);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="assets/images/books2go.png">
    <title>Books2Go - SDO San Jose City Library Hub</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/catalog.css']) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

</head>
<body>
<!-- Max Copies Modal -->
<div class="modal fade" id="maxCopiesModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body">
                    <p class="mb-0"></p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <?php require __DIR__.'/partials/navbar.php'; ?>

    <!-- Main content wrapper -->
    <div class="main-content">
        <!-- Welcome section -->
        <div class="welcome-section">
            <div class="page-container">
                <div class="welcome-content">
                    <div class="logo-section">
                        <img src="assets/images/sdosjc.png" alt="Department of Education Logo" class="welcome-logo">
                    </div>
                    <div class="welcome-text">
                        <h1 class="welcome-title">Welcome to SDO San Jose City Library Hub</h1>
                        <h1 class="welcome-title1">Books2Go</h1>
                        <p class="welcome-subtitle">Discover. Borrow. Learn</p>
                        <div class="datetime" id="datetime"></div>

                    </div>
                    <div class="logo-section">
                        <img src="assets/images/libhublogo.png" alt="Library Hub Logo" class="welcome-logo1">
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and books section -->
        <div class="page-container">
            <div class="search-section">
                <form class="search-form" method="GET">
                    <input type="text" name="search" class="search-input" aria-label="Search books" placeholder="Search books?" value="<?php echo htmlspecialchars($search); ?>">
                    <select name="category" aria-label="Category" class="search-select">
                        <option value="All Books">All Books</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo e($category); ?>" <?php echo $selected_category === $category ? 'selected' : ''; ?>>
                                <?php echo e($category); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="flex">
                        <select class="search-select" aria-label="Books per page" name="per_page" onchange="window.location.href='?page=1&per_page=' + this.value + '<?php echo isset($_GET["category"]) ? "&category=" . urlencode($_GET["category"]) : ""; ?><?php echo isset($_GET["search"]) ? "&search=" . urlencode($_GET["search"]) : ""; ?>'">
                            <option value="10" <?php echo $books_per_page == 10 ? 'selected' : ''; ?>>10 | page</option>
                            <option value="20" <?php echo $books_per_page == 20 ? 'selected' : ''; ?>>20 | page</option>
                            <option value="30" <?php echo $books_per_page == 30 ? 'selected' : ''; ?>>30 | page</option>
                            <option value="50" <?php echo $books_per_page == 50 ? 'selected' : ''; ?>>50 | page</option>
                            <option value="100" <?php echo $books_per_page == 100 ? 'selected' : ''; ?>>100 | page</option>
                        </select>
                    </div>
                    <button type="submit" class="search-button"><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>Search</button>
                </form>
            </div>

            <!-- Books Grid -->
            <div class="books-grid mt-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <?php if (count($books) > 0): ?>
                        <?php foreach ($books as $book): ?>
                            <div class="min-w-0 book-item <?php echo ($book['quantity'] <= 0) ? 'unavailable' : ''; ?>">
                                <div class="card h-full">
                                    <div class="card-body p-0 flex flex-col">
                                        <div class="flex">
                                            <div class="cover-frame">
                                                <?php if ($book['cover_image']): ?>
                                                    <img loading="lazy" decoding="async" src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                                         class="object-contain"
                                                         alt="<?php echo htmlspecialchars($book['title']); ?>">
                                                <?php else: ?>
                                                    <div class="no-cover h-full flex items-center justify-center">No Cover Available</div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="book-details">
                                                <h5 class="card-title mb-2">
                                                    <button type="button" class="book-preview-trigger" aria-haspopup="dialog"
                                                            aria-controls="bookPreview" aria-label="View details for <?= e($book['title']) ?>">
                                                        <span class="preview-title"><?= $highlight($book['title'], $search) ?></span>
                                                    </button>
                                                </h5>
                                                <div class="book-author mb-1"><strong>Author:</strong> <?php echo $highlight($book['author'], $search); ?></div>
                                                <div class="book-publisher mb-1"><strong>Publisher:</strong> <?php echo $highlight($book['publisher'] ?: 'Not specified', $search); ?></div>
                                                <div class="book-category mb-1">
                                                    <strong>Category:</strong> <?php echo htmlspecialchars($book['category']); ?>
                                                </div>
                                                <div class="book-accession mb-1"><strong>Accession No.:</strong> <?php echo htmlspecialchars(($book['accession_number'] ?: $book['account_number']) ?: 'Not specified'); ?></div>
                                            </div>
                                        </div>
                                        <div class="synopsis">
                                            <?php if (($book['synopsis'] ?: $book['description'])): ?>
                                                <p class="text-sm leading-relaxed"><?php echo nl2br(htmlspecialchars(($book['synopsis'] ?: $book['description']))); ?></p>
                                            <?php else: ?>
                                                <p class="text-sm leading-relaxed">No synopsis available.</p>
                                            <?php endif; ?>
                                        </div>
                                        <template class="preview-content">
                                            <div class="preview-layout">
                                                <div class="preview-cover">
                                                    <?php if ($book['cover_image']): ?>
                                                        <img src="uploads/covers/<?= e($book['cover_image']) ?>" alt="">
                                                    <?php else: ?>
                                                        <span>No cover available</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="mb-2 text-sm font-semibold text-green-800"><?= e($book['category']) ?></p>
                                                    <h2 id="previewTitle" class="text-2xl font-bold tracking-tight"><?= e($book['title']) ?></h2>
                                                    <p class="text-slate-600">By <?= e($book['author']) ?></p>
                                                    <dl class="preview-facts">
                                                        <dt>Publisher</dt><dd><?= e($book['publisher'] ?: 'Not specified') ?></dd>
                                                        <dt>Accession No.</dt><dd><?= e(($book['accession_number'] ?: $book['account_number']) ?: 'Not specified') ?></dd>
                                                        <dt>Available</dt><dd><?= max(0, (int) $book['available_copies']) ?> of <?= (int) $book['quantity'] ?> copies</dd>
                                                        <dt>Per borrower</dt><dd><?= (int) $book['min_copies_per_user'] ?> minimum, <?= (int) $book['max_copies_per_user'] ?> maximum</dd>
                                                    </dl>
                                                </div>
                                            </div>
                                            <h3 class="mt-5 text-base font-bold">Synopsis</h3>
                                            <p class="m-0 whitespace-pre-line leading-relaxed text-slate-700"><?= e(($book['synopsis'] ?: $book['description']) ?: 'No synopsis available.') ?></p>
                                        </template>
                                        <div class="book-actions p-4 mt-auto">
                                            <div class="copy-status">
                                                <?php if ($book['available_copies'] > 0): ?>
                                                    <span class="copy-count"><strong><?= (int) $book['available_copies'] ?></strong> <?= $book['available_copies'] == 1 ? 'copy' : 'copies' ?> available</span>
                                                <?php else: ?>
                                                    <span class="rounded-lg bg-red-50 px-3 py-2 text-red-800">Currently unavailable</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($book['available_copies'] > 0): ?>
                                                <?php if ($cart_count < $max_books): ?>
                                                    <button type="button" class="book-cart-action add-to-cart-btn"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#quantityModal"
                                                            data-book-id="<?php echo $book['id']; ?>"
                                                            data-book-title="<?php echo htmlspecialchars($book['title']); ?>"
                                                            data-available="<?php echo $book['available_copies']; ?>"
                                                            data-min-copies="<?php echo $book['min_copies_per_user']; ?>"
                                                            data-max-copies="<?php echo $book['max_copies_per_user']; ?>">
                                                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M2 3h3l2.5 12h11l2.5-9h-3M6 6h2m5-3v6m-3-3h6"/>
                                                            <circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>
                                                        </svg>
                                                        Add to Book Cart
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="book-cart-action" disabled>Cart is full</button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-books-found col-span-full">
                            <h2>No books found</h2>
                            <p>Try adjusting your search criteria</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Book navigation" class="mt-6">
                        <ul class="pagination justify-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= e(request()->fullUrlWithQuery(['page'=>($page - 1)])) ?>">Previous</a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?= e(request()->fullUrlWithQuery(['page'=>$i])) ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= e(request()->fullUrlWithQuery(['page'=>($page + 1)])) ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Cart Widget -->
    <aside class="cart-widget" aria-label="Book Cart">
        <button type="button" class="cart-header" aria-expanded="true" aria-controls="cartBody cartFooter">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 3h3l2.5 12h11L21 6H6"/>
                <circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>
            </svg>
            Book Cart
            <span class="cart-count"><?= $cart_count === 0 ? 'Empty' : $cart_count . ($cart_count === 1 ? ' title' : ' titles') ?></span>
            <svg class="cart-toggle" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="m6 9 6 6 6-6"/>
            </svg>
        </button>
        <div class="cart-body" id="cartBody">
            <?php if (empty($cart_books)): ?>
                <div class="cart-empty">
                    <strong>Your cart is empty</strong>
                    <span>Add a book from the catalog to get started.</span>
                </div>
            <?php else: ?>
                <?php foreach ($cart_books as $book): ?>
                    <div class="cart-item">
                        <?php if ($book['cover_image']): ?>
                            <img class="cart-cover" src="uploads/covers/<?= e($book['cover_image']) ?>" alt="">
                        <?php endif; ?>
                        <div class="min-w-0 grow">
                            <div class="font-semibold text-sm leading-snug"><?= e($book['title']) ?></div>
                            <div class="mt-1 text-xs text-slate-600">
                                <?= (int) $book['quantity'] ?> selected &middot; <?= (int) $book['available_copies'] ?> available
                            </div>
                        </div>
                            <div class="flex shrink-0 gap-1">
                                <button type="button" class="cart-edit edit-quantity-btn"
                                        aria-label="Edit quantity for <?= e($book['title']) ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editQuantityModal"
                                        data-book-id="<?php echo $book['id']; ?>"
                                        data-book-title="<?php echo htmlspecialchars($book['title']); ?>"
                                        data-available="<?php echo $book['available_copies']; ?>"
                                        data-min-copies="<?php echo $book['min_copies_per_user']; ?>"
                                        data-max-copies="<?php echo $book['max_copies_per_user']; ?>"
                                        data-current-quantity="<?php echo $book['quantity']; ?>">
                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                </button>
                                <form method="post" action="remove_cart.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                    <button class="cart-remove" aria-label="Remove <?= e($book['title']) ?> from cart">
                                        <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="cart-footer" id="cartFooter">
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <span>Titles selected <strong class="ms-1 tabular-nums"><?= count($cart_books) ?> of <?= (int) $max_books ?></strong></span>
                <?php if ($cart_books): ?>
                    <form method="post" action="clear_cart.php" onsubmit="return confirm('Remove all books from your cart?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-red-800 hover:bg-red-100">Clear cart</button>
                    </form>
                <?php endif; ?>
            </div>
            <progress aria-label="Titles selected" value="<?= count($cart_books) ?>" max="<?= max(1, (int) $max_books) ?>"></progress>
            <?php if (empty($cart_books)): ?>
                <button type="button" class="cart-checkout" disabled>Proceed to Checkout</button>
            <?php else: ?>
                <a href="policies.php" class="cart-checkout">Proceed to Checkout</a>
            <?php endif; ?>
        </div>
    </aside>

    <dialog id="bookPreview" aria-labelledby="previewTitle">
        <form method="dialog" class="flex items-center justify-between border-b px-5 py-3">
            <span class="font-semibold">Book details</span>
            <button type="submit" class="btn-close" autofocus aria-label="Close book details"></button>
        </form>
        <div class="preview-body"></div>
        <div class="flex justify-end border-t px-5 py-3">
            <button type="button" class="book-cart-action">Add to Book Cart</button>
        </div>
    </dialog>
    <script>
        const preview = document.getElementById('bookPreview');
        const previewBody = preview.querySelector('.preview-body');
        const previewCart = preview.querySelector('.book-cart-action');

        document.querySelectorAll('.book-preview-trigger').forEach(trigger => {
            trigger.addEventListener('click', () => {
                const card = trigger.closest('.book-item');
                const content = card.querySelector('.preview-content').content;
                const cartButton = card.querySelector('.book-cart-action');
                previewBody.replaceChildren(document.importNode(content, true));
                previewBody.scrollTop = 0;
                previewCart.disabled = !cartButton || cartButton.disabled;
                previewCart.textContent = cartButton ? cartButton.textContent.trim() : 'Currently unavailable';
                previewCart.onclick = () => {
                    preview.close();
                    cartButton.click();
                };
                preview.showModal();
            });
        });
        preview.addEventListener('click', event => {
            if (event.target === preview) preview.close();
        });
    </script>

    <!-- Quantity Modal -->
    <div class="modal fade quantity-modal" id="quantityModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Select Quantity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="book-title mb-4 font-bold"></div>
                    <div class="available-copies mb-4"></div>
                    <div class="borrowing-limits mb-4 text-muted">
                        <small>Minimum copies required: <span class="min-copies"></span></small><br>
                        <small>Maximum copies allowed: <span class="max-copies"></span></small>
                    </div>
                    <div class="form-group">
                        <div class="input-group" style="max-width: 200px; margin: 0 auto;">
                            <button type="button" class="btn btn-outline-secondary decrease-quantity">-</button>
                            <input type="number" class="form-control text-center quantity-input" value="1" min="1">
                            <button type="button" class="btn btn-outline-secondary increase-quantity">+</button>
                        </div>
                    </div>
                    <input type="hidden" id="book_id">
                    <input type="hidden" id="available_copies">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="addToCartBtn">Add to Cart</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateDateTime() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-US', { 
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true 
            });
            const dateStr = now.toLocaleDateString('en-US', { 
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric'
            });

            document.getElementById('datetime').innerHTML = timeStr + ' • ' + dateStr;
        }

        // Update immediately and then every second
        updateDateTime();
        setInterval(updateDateTime, 1000);

        // Show success modal if success message exists
        <?php if (session()->has('success_message')): ?>
            document.querySelector('#maxCopiesModal .modal-body p').textContent = <?= json_encode(session('success_message'), JSON_HEX_TAG) ?>;
            new bootstrap.Modal(document.getElementById('maxCopiesModal')).show();

        <?php endif; ?>
    </script>

    <!-- Edit Quantity Modal -->
    <div class="modal fade" id="editQuantityModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Quantity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="book-title font-bold mb-4"></div>
                    <div class="available-copies mb-2"></div>
                    <div class="borrowing-limits text-sm text-muted mb-4">
                        Borrowing limits: <span class="min-copies"></span> - <span class="max-copies"></span> copies
                    </div>
                    <div class="form-group">
                        <label for="editQuantityInput" class="form-label">Quantity:</label>
                        <div class="input-group" style="max-width: 200px; margin: 0 auto;">
                            <button type="button" class="btn btn-outline-secondary" id="decreaseQuantity">-</button>
                            <input type="number" class="form-control text-center" id="editQuantityInput">
                            <button type="button" class="btn btn-outline-secondary" id="increaseQuantity">+</button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="updateQuantityBtn">Update</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const quantityModal = document.getElementById('quantityModal');
        const editQuantityModal = document.getElementById('editQuantityModal');
        const quantityInput = quantityModal.querySelector('.quantity-input');
        const editQuantityInput = document.getElementById('editQuantityInput');
        const bookTitleDiv = quantityModal.querySelector('.book-title');
        const availableCopiesDiv = quantityModal.querySelector('.available-copies');
        const bookIdInput = document.getElementById('book_id');
        const availableCopiesInput = document.getElementById('available_copies');
        const addToCartBtn = document.getElementById('addToCartBtn');
        const decreaseBtn = quantityModal.querySelector('.decrease-quantity');
        const increaseBtn = quantityModal.querySelector('.increase-quantity');

        function updateQuantityButtons() {
            const value = parseInt(quantityInput.value);
            const minCopies = parseInt(quantityInput.min);
            const maxCopies = Math.min(
                parseInt(availableCopiesInput.value),
                parseInt(quantityModal.querySelector('.max-copies').textContent)
            );

            decreaseBtn.disabled = value <= minCopies;
            increaseBtn.disabled = value >= maxCopies;
            quantityInput.value = value;
        }

        quantityInput.addEventListener('input', function() {
            let value = parseInt(this.value);
            const minCopies = parseInt(this.min);
            const maxCopies = Math.min(
                parseInt(availableCopiesInput.value),
                parseInt(quantityModal.querySelector('.max-copies').textContent)
            );

            if (isNaN(value) || value < minCopies) value = minCopies;
            if (value > maxCopies) value = maxCopies;

            this.value = value;
            updateQuantityButtons();
        });

        decreaseBtn.addEventListener('click', function() {
            const currentValue = parseInt(quantityInput.value);
            const minCopies = parseInt(quantityInput.min);
            if (currentValue > minCopies) {
                quantityInput.value = currentValue - 1;
                updateQuantityButtons();
            }
        });

        increaseBtn.addEventListener('click', function() {
            const currentValue = parseInt(quantityInput.value);
            const maxCopies = Math.min(
                parseInt(availableCopiesInput.value),
                parseInt(quantityModal.querySelector('.max-copies').textContent)
            );
            if (currentValue < maxCopies) {
                quantityInput.value = currentValue + 1;
                updateQuantityButtons();
            }
        });

        // When modal is about to be shown
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function() {
                const bookId = this.dataset.bookId;
                const bookTitle = this.dataset.bookTitle;
                const available = parseInt(this.dataset.available);
                const minCopies = parseInt(this.dataset.minCopies);
                const maxCopies = parseInt(this.dataset.maxCopies);

                bookIdInput.value = bookId;
                availableCopiesInput.value = available;
                bookTitleDiv.textContent = bookTitle;
                availableCopiesDiv.textContent = `Available copies: ${available}`;

                // Reset quantity to min copies and set limits
                quantityInput.value = minCopies;
                quantityInput.min = minCopies;
                quantityInput.max = Math.min(available, maxCopies);

                // Update borrowing limits display
                quantityModal.querySelector('.min-copies').textContent = minCopies;
                quantityModal.querySelector('.max-copies').textContent = maxCopies;

                // Disable add to cart if no copies available
                updateQuantityButtons();
                if (available < minCopies) {
                    addToCartBtn.disabled = true;
                    quantityInput.disabled = true;
                    availableCopiesDiv.classList.add('text-danger');
                } else {
                    addToCartBtn.disabled = false;
                    quantityInput.disabled = false;
                    availableCopiesDiv.classList.remove('text-danger');
                }
            });
        });

        // Handle add to cart button click
        addToCartBtn.addEventListener('click', function() {
            const bookId = bookIdInput.value;
            const quantity = parseInt(quantityInput.value);
            const available = parseInt(availableCopiesInput.value);

            if (quantity > 0 && quantity <= available) {
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `book_id=${bookId}&quantity=${quantity}`
                })
                .then(response => response.json())
                .then(data => {
                    // Close quantity modal
                    bootstrap.Modal.getInstance(quantityModal).hide();

                    if (data.success) {
                        // Just reload the page to show updated cart
                        location.reload();
                    } else {
                        // Only show error messages
                        document.querySelector('#maxCopiesModal .modal-body p').textContent = data.message;
                        new bootstrap.Modal(document.getElementById('maxCopiesModal')).show();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.querySelector('#maxCopiesModal .modal-body p').textContent = 'An error occurred while adding to cart.';
                    new bootstrap.Modal(document.getElementById('maxCopiesModal')).show();
                });
            }
        });

        // Validate quantity input
        // Handle quantity input changes
        function updateQuantity(newValue) {
            let value = parseInt(newValue);
            const minCopies = parseInt(editQuantityInput.min);
            const maxCopies = parseInt(editQuantityInput.max);

            if (isNaN(value) || value < minCopies) {
                value = minCopies;
            } else if (value > maxCopies) {
                value = maxCopies;
            }

            editQuantityInput.value = value;

            // Update button states
            document.getElementById('decreaseQuantity').disabled = value <= minCopies;
            document.getElementById('increaseQuantity').disabled = value >= maxCopies;
        }

        editQuantityInput.addEventListener('input', function() {
            updateQuantity(this.value);
        });

        // Handle increment/decrement buttons
        document.getElementById('decreaseQuantity').addEventListener('click', function() {
            updateQuantity(parseInt(editQuantityInput.value) - 1);
        });

        document.getElementById('increaseQuantity').addEventListener('click', function() {
            updateQuantity(parseInt(editQuantityInput.value) + 1);
        });

        // Edit quantity modal functionality
        document.querySelectorAll('.edit-quantity-btn').forEach(button => {
            button.addEventListener('click', function() {
                const bookId = this.dataset.bookId;
                const bookTitle = this.dataset.bookTitle;
                const available = parseInt(this.dataset.available);
                const minCopies = parseInt(this.dataset.minCopies);
                const maxCopies = parseInt(this.dataset.maxCopies);
                const currentQuantity = parseInt(this.dataset.currentQuantity);

                editQuantityModal.querySelector('.book-title').textContent = bookTitle;
                editQuantityModal.querySelector('.available-copies').textContent = `Available copies: ${available}`;
                editQuantityModal.querySelector('.min-copies').textContent = minCopies;
                editQuantityModal.querySelector('.max-copies').textContent = maxCopies;

                editQuantityInput.value = currentQuantity;
                editQuantityInput.min = minCopies;
                editQuantityInput.max = Math.min(available, maxCopies);
                updateQuantity(currentQuantity);

                document.getElementById('updateQuantityBtn').onclick = function() {
                    const newQuantity = parseInt(editQuantityInput.value);
                    if (newQuantity >= minCopies && newQuantity <= Math.min(available, maxCopies)) {
                        fetch('update_cart.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: `book_id=${bookId}&quantity=${newQuantity}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                window.location.reload();
                            } else {
                                alert(data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred while updating the cart.');
                        });
                    }
                };
            });
        });
    });
    </script>
    <script>
        // Cart minimize/maximize functionality
        document.addEventListener('DOMContentLoaded', function() {
            const cartWidget = document.querySelector('.cart-widget');
            const cartHeader = document.querySelector('.cart-header');

            // Check if there's a saved state in localStorage
            const saved = localStorage.getItem('cartMinimized');
            const isMinimized = saved === null ? matchMedia('(max-width: 576px)').matches : saved === 'true';
            cartWidget.classList.toggle('minimized', isMinimized);
            cartHeader.setAttribute('aria-expanded', String(!isMinimized));

            cartHeader.addEventListener('click', function() {
                const minimized = cartWidget.classList.toggle('minimized');
                cartHeader.setAttribute('aria-expanded', String(!minimized));
                localStorage.setItem('cartMinimized', minimized);
            });
        });
    </script>
</body>
</html>
