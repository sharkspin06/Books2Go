<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Manual - SDO San Jose City Library Hub</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/help.css']) ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

</head>
<body>
    <?php require __DIR__.'/partials/navbar.php'; ?>

    <div class="page-container help-container">
        <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
            <!-- Side Navigation -->
            <div class="md:col-span-3">
                <div class="help-nav">
                    <h4 class="mb-4">Quick Navigation</h4>
                    <nav class="nav flex-col">
                        <a class="nav-link" href="#getting-started">Getting Started</a>
                        <a class="nav-link" href="#searching-books">Searching Books</a>
                        <a class="nav-link" href="#borrowing-process">Borrowing Process</a>
                        <a class="nav-link" href="#cart-management">Cart Management</a>
                        <a class="nav-link" href="#account-management">Account Management</a>
                        <a class="nav-link" href="#policies">Library Policies</a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="md:col-span-9">
                <h1 class="mb-6">SDO San Jose City Library Hub - User Manual</h1>

                <!-- Getting Started Section -->
                <div id="getting-started" class="help-section">
                    <h2>Getting Started</h2>
                    <p>Welcome to the SDO San Jose City Library Hub! This user manual will guide you through the features and functionalities of our digital library system.</p>

                    <h3>System Requirements</h3>
                    <ul>
                        <li>A modern web browser (Chrome, Firefox, Safari, or Edge)</li>
                        <li>Internet connection</li>
                        <li>Valid library account credentials</li>
                    </ul>
                </div>

                <!-- Searching Books Section -->
                <div id="searching-books" class="help-section">
                    <h2>Searching Books</h2>
                    <div class="step-box">
                        <h3>Basic Search</h3>
                        <ol>
                            <li>Use the search bar at the top of the homepage</li>
                            <li>Enter keywords, title, author, or publisher</li>
                            <li>Click the search button or press Enter</li>
                        </ol>
                    </div>

                    <div class="step-box">
                        <h3>Advanced Search</h3>
                        <p>Filter your search results by:</p>
                        <ul>
                            <li>Category</li>
                            <li>Availability status</li>
                            <li>Tags</li>
                        </ul>
                    </div>
                </div>

                <!-- Borrowing Process Section -->
                <div id="borrowing-process" class="help-section">
                    <h2>Borrowing Process</h2>
                    <div class="step-box">
                        <h3>How to Borrow Books</h3>
                        <ol>
                            <li>Find the book you want to borrow</li>
                            <li>Click "Add to Cart"</li>
                            <li>Review your cart</li>
                            <li>Proceed to checkout</li>
                            <li>Confirm your borrowing details</li>
                            <li>Wait for approval from the librarian</li>
                        </ol>
                    </div>

                    <div class="step-box">
                        <h3>Borrowing Limits</h3>
                        <ul>
                            <li>Maximum number of books allowed per borrowing</li>
                            <li>Loan duration</li>
                            <li>Renewal policies</li>
                        </ul>
                    </div>
                </div>

                <!-- Cart Management Section -->
                <div id="cart-management" class="help-section">
                    <h2>Cart Management</h2>
                    <div class="step-box">
                        <h3>Managing Your Cart</h3>
                        <ul>
                            <li>Add/remove books from cart</li>
                            <li>Update book quantities</li>
                            <li>Clear cart</li>
                            <li>Save cart for later</li>
                        </ul>
                    </div>
                </div>

                <!-- Account Management Section -->
                <div id="account-management" class="help-section">
                    <h2>Account Management</h2>
                    <div class="step-box">
                        <h3>Your Account Features</h3>
                        <ul>
                            <li>View borrowed books</li>
                            <li>Check due dates</li>
                            <li>View borrowing history</li>
                            <li>Update profile information</li>
                        </ul>
                    </div>
                </div>

                <!-- Library Policies Section -->
                <div id="policies" class="help-section">
                    <h2>Library Policies</h2>
                    <div class="step-box">
                        <h3>Important Policies</h3>
                        <ul>
                            <li>Late return penalties</li>
                            <li>Book handling guidelines</li>
                            <li>Replacement policies</li>
                            <li>Borrowing privileges</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth scrolling to all links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Add active class to nav links on scroll
        window.addEventListener('scroll', function() {
            let sections = document.querySelectorAll('.help-section');
            let navLinks = document.querySelectorAll('.help-nav .nav-link');

            sections.forEach(section => {
                let top = section.offsetTop - 100;
                let bottom = top + section.offsetHeight;
                let scroll = window.scrollY;
                let id = section.getAttribute('id');

                if (scroll >= top && scroll < bottom) {
                    navLinks.forEach(link => {
                        link.classList.remove('active');
                        if (link.getAttribute('href') === '#' + id) {
                            link.classList.add('active');
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>