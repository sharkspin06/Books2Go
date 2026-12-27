<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Library Management System</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/checkout.css']) ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">

</head>
<body class="bg-light">
    <div class="checkout-container">
        <div class="checkout-header">
            <h2>Checkout</h2>
            <p class="text-muted">Review your book selection</p>
        </div>

        <div class="checkout-content">
            <!-- Progress bar -->
            <div class="progress-container">
                <div class="progress">
                    <div class="progress-bar" role="progressbar" style="width: 33%"></div>
                </div>
                <div class="step-indicators">
                    <div class="step active">1. Review Cart</div>
                    <div class="step">2. Enter Details</div>
                    <div class="step">3. Confirm</div>
                </div>
            </div>

            <form id="borrowerForm" method="POST" action="process_checkout.php"><?= csrf_field() ?>

                <!-- Step 1: Review Cart -->
                <div class="step" id="step1">
                    <h3 class="mb-6">Review Your Book Selection</h3>
                    <?php if (!empty(session('error_message'))): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars(session('error_message')); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>

                        </div>
                    <?php endif; ?>
                    <?php if (!empty(session('success_message'))): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars(session('success_message')); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>

                        </div>
                    <?php endif; ?>

                    <div class="selected-books mb-6">
                        <?php foreach ($cart_books as $book): ?>
                            <div class="selected-book-item mb-4 p-4 border rounded">
                                <div class="flex items-center">
                                    <?php if ($book['cover_image']): ?>
                                        <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                             class="book-thumb me-4" alt="<?php echo htmlspecialchars($book['title']); ?>"
                                             style="width: 60px; height: 85px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($book['title']); ?></h6>
                                        <div class="text-muted text-sm">By: <?php echo htmlspecialchars($book['author']); ?></div>
                                        <div class="text-muted text-sm">Category: <?php echo htmlspecialchars($book['category']); ?></div>
                                        <div class="text-success text-sm">Copies: <?php echo $book['quantity']; ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mb-4">
                        <div>
                            <div>Total Books: <?php echo count($cart_books); ?> different titles</div>
                            <div>Total Copies: <?php echo $total_books; ?></div>
                        </div>
                    </div>
                    <div class="checkout-actions mt-6 flex justify-between gap-2 text-sm sm:text-base">
                        <a href="index.php">
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                            Browse Books
                        </a>
                        <button type="button" onclick="nextPhase(2)">
                            Next: Borrower Details
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Borrowing Request Form -->
                <div class="step" id="step2" style="display: none;">
                    <h3 class="mb-6">School Information</h3>
                    <div class="mb-4">
                        <label for="libhubId" class="form-label">SDOLIBHUB ID</label>
                        <input type="text" class="form-control" id="libhubId" name="libhubId" 
                               placeholder="Enter your SDOLIBHUB ID" required>
                        <div id="libhubIdFeedback" class="invalid-feedback" style="display: none;"></div>
                        <div id="borrowingStatus" class="mt-2" style="display: none;">
                            <div class="borrowed-books-badge">
                                <i class="fas fa-book-reader me-2"></i>
                                <span id="activeBooksCount"></span>
                            </div>
                            <div class="text-info mt-1">
                                <span id="remainingBooksInfo"></span>
                            </div>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="schoolName" class="form-label">School Name</label>
                        <input type="text" class="form-control" id="schoolName" name="schoolName" 
                               placeholder="Enter SDOLIBHUB ID to show School Name" required>
                    </div>
                    <div class="mb-4">
                        <label for="borrowerEmail" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="borrowerEmail" name="borrowerEmail" 
                               placeholder="Enter SDOLIBHUB ID to show email address" required>
                    </div>
                    <div class="mb-4">
                        <label for="schoolHead" class="form-label">School Head</label>
                        <input type="text" class="form-control" id="schoolHead" name="schoolHead" 
                               placeholder="Enter SDOLIBHUB ID to show School Head" readonly disabled>
                    </div>
                    <h3 class="mb-6">Borrower's Information</h3>
                    <div class="mb-4">
                        <label for="borrowerName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="borrowerName" name="fullName" 
                               placeholder="Enter your full name" required>
                    </div>
                    <div class="mb-4">
                        <label for="borrowerContact" class="form-label">Contact Number</label>
                        <input type="tel" class="form-control" id="borrowerContact" name="contactNumber" 
                               placeholder="Enter your contact number" 
                               pattern="^09[0-9]{9}$" 
                               title="Please write the correct phone number! (Must start with 09 and be 11 digits long)"
                               required>
                        <div class="form-text">Format: 09XXXXXXXXX (11 digits)</div>
                    </div>
                    <div class="mb-4">
                        <label for="pickupDate" class="form-label">Pickup Date</label>
                        <input type="date" class="form-control" id="pickupDate" name="pickupDate" 
                               value="<?php echo date('Y-m-d'); ?>" 
                               min="<?php echo date('Y-m-d'); ?>"
                               required>
                    </div>
                    <div class="mb-4">
                        <label for="pickupTime" class="form-label">Pickup Time</label>
                        <select class="form-control" id="pickupTime" name="pickupTime" required>
                            <option value="">Select time</option>
                            <?php
                            // Generate time slots from 8 AM to 5 PM
                            for ($hour = 8; $hour <= 17; $hour++) {
                                $time = sprintf("%02d:00", $hour);
                                echo "<option value=\"$time\">$time</option>";
                            }
                            ?>
                        </select>
                        <div class="form-text">Available from 8:00 AM to 5:00 PM</div>
                    </div>
                    <div class="mb-4">
                        <label for="returnDate" class="form-label">Return Date</label>
                        <input type="date" class="form-control" id="returnDate" name="returnDate" 
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                               max="<?php echo date('Y-m-d', strtotime('+2 months')); ?>"
                               required>
                        <div class="form-text">Maximum borrowing period is 2 months</div>
                    </div>
                    <div class="checkout-actions mt-6 flex justify-between gap-2 text-sm sm:text-base">
                        <button type="button" class="checkout-back" onclick="previousPhase(1)">
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                            Back to Review Cart
                        </button>
                        <button type="button" onclick="nextPhase(3)">
                            Next: Review All
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Step 3: Final Confirmation -->
                <div class="step" id="step3" style="display: none;">
                    <h3 class="mb-6">Final Confirmation</h3>

                    <div class="alert alert-info mb-6">
                        <i class="fas fa-info-circle me-2"></i>
                        After submitting your request, you will receive a confirmation email at your email address. Please wait for the approval before picking up the books.
                    </div>

                    <div class="confirmation-section mb-6">
                        <h6 class="mb-4">Selected Books</h6>
                        <div class="selected-books">
                            <?php foreach ($cart_books as $book): ?>
                                <div class="book-item mb-2">
                                    <?php echo htmlspecialchars($book['title']); ?> (<?php echo $book['quantity']; ?> <?php echo $book['quantity'] == 1 ? 'copy' : 'copies'; ?>)
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="confirmation-section mb-6">
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <h6 class="mb-0">Borrower Details</h6>
                            <button type="button" class="text-sm text-success underline" onclick="previousPhase(2)">Edit details</button>
                        </div>
                        <div class="confirmation-details">
                            <div class="detail-item">
                                <strong>Name:</strong> <span id="confirm-name"></span>
                            </div>

                            <div class="detail-item">
                                <strong>School:</strong> <span id="confirm-school"></span>
                            </div>
                            <div class="detail-item">
                                <strong>Contact:</strong> <span id="confirm-contact"></span>
                            </div>
                            <div class="detail-item">
                                <strong>Email:</strong> <span id="confirm-email"></span>
                            </div>
                            <div class="detail-item">
                                <strong>Pickup:</strong> <span id="confirm-pickup"></span>
                            </div>
                            <div class="detail-item">
                                <strong>Return Date:</strong> <span id="confirm-return"></span>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="fullName" id="hiddenName">

                    <input type="hidden" name="schoolName" id="hiddenSchool">
                    <input type="hidden" name="contactNumber" id="hiddenContact">
                    <input type="hidden" name="borrowerEmail" id="hiddenEmail">
                    <input type="hidden" name="pickupDate" id="hiddenPickupDate">
                    <input type="hidden" name="pickupTime" id="hiddenPickupTime">
                    <input type="hidden" name="returnDate" id="hiddenReturnDate">

                    <div class="checkout-actions mt-6 flex justify-between gap-2 text-sm sm:text-base">
                        <button type="button" class="checkout-back" onclick="previousPhase(1)">
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                            Back to Review Cart
                        </button>
                        <button type="submit" id="confirmBorrowing">
                            Confirm Borrowing
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function nextPhase(phase) {
            if (phase === 3) {
                // Validate all required fields
                const requiredFields = [
                    'borrowerName',
                    'borrowerContact',
                    'pickupDate',
                    'pickupTime',
                    'returnDate'
                ];

                for (const fieldId of requiredFields) {
                    const field = document.getElementById(fieldId);
                    if (!field.value.trim()) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Required Fields',
                            text: 'Please fill in all required fields before proceeding.'
                        });
                        return;
                    }
                }

                // Get form values
                const name = document.getElementById('borrowerName').value;

                const school = document.getElementById('schoolName').value;
                const contact = document.getElementById('borrowerContact').value;
                const email = document.getElementById('borrowerEmail').value;
                const pickupDate = document.getElementById('pickupDate').value;
                const pickupTime = document.getElementById('pickupTime').value;
                const returnDate = document.getElementById('returnDate').value;

                // Format dates
                const formattedPickupDate = new Date(pickupDate);
                const formattedReturnDate = new Date(returnDate);
                const pickupDateTime = formattedPickupDate.toLocaleDateString('en-US', { 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric'
                }) + ' at ' + pickupTime;
                const returnDateTime = formattedReturnDate.toLocaleDateString('en-US', { 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric'
                });

                // Update confirmation display
                document.getElementById('confirm-name').textContent = name;
                document.getElementById('confirm-school').textContent = school;
                document.getElementById('confirm-contact').textContent = contact;
                document.getElementById('confirm-email').textContent = email;
                document.getElementById('confirm-pickup').textContent = pickupDateTime;
                document.getElementById('confirm-return').textContent = returnDateTime;

                // Update hidden fields
                document.getElementById('hiddenName').value = name;
                document.getElementById('hiddenSchool').value = school;
                document.getElementById('hiddenContact').value = contact;
                document.getElementById('hiddenEmail').value = email;
                document.getElementById('hiddenPickupDate').value = pickupDate;
                document.getElementById('hiddenPickupTime').value = pickupTime;
                document.getElementById('hiddenReturnDate').value = returnDate;
            }

            // Hide all step content sections
            document.querySelectorAll('[id^="step"]').forEach(el => el.style.display = 'none');

            // Show selected step content
            document.getElementById('step' + phase).style.display = 'block';

            // Update progress bar
            const progressBar = document.querySelector('.progress-bar');
            progressBar.style.width = (phase * 33.33) + '%';

            // Update step indicators
            document.querySelectorAll('.step-indicators .step').forEach((el, index) => {
                if (index < phase) {
                    el.classList.add('active');
                } else {
                    el.classList.remove('active');
                }
            });
        }

        function previousPhase(phase) {
            nextPhase(phase);
            document.querySelector('.checkout-header').scrollIntoView({block: 'start'});
        }

        // Validate pickup and return dates
        document.getElementById('pickupDate').addEventListener('change', function() {
            const pickupDate = new Date(this.value);
            const returnDate = document.getElementById('returnDate');
            const minReturn = new Date(pickupDate);
            minReturn.setDate(minReturn.getDate() + 1);
            returnDate.min = minReturn.toISOString().split('T')[0];

            if (new Date(returnDate.value) <= pickupDate) {
                returnDate.value = minReturn.toISOString().split('T')[0];
            }
        });

        document.getElementById('returnDate').addEventListener('change', function() {
            const pickupDate = new Date(document.getElementById('pickupDate').value);
            const returnDate = new Date(this.value);
            const maxDate = new Date(pickupDate);
            maxDate.setMonth(maxDate.getMonth() + 2);

            if (returnDate <= pickupDate) {
                alert('Return date must be after pickup date');
                this.value = document.getElementById('pickupDate').value;
            } else if (returnDate > maxDate) {
                alert('Maximum borrowing period is 2 months');
                this.value = maxDate.toISOString().split('T')[0];
            }
        });

        // Email validation
        function validateEmail(email) {
            const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            return emailRegex.test(email);
        }

        // Form submission
        // SDOLIBHUB ID validation
        // Disable all form fields except SDOLIBHUB ID initially
        const formFields = ['schoolName', 'borrowerEmail', 'borrowerName', 'borrowerContact', 'pickupDate', 'pickupTime', 'returnDate'];
        formFields.forEach(fieldId => {
            document.getElementById(fieldId).disabled = true;
        });

        document.getElementById('libhubId').addEventListener('blur', async function() {
            const libhubId = this.value.trim();
            const input = document.getElementById('libhubId');
            const feedback = document.getElementById('libhubIdFeedback');

            if (!libhubId) {
                input.classList.remove('is-valid');
                input.classList.add('is-invalid');
                feedback.style.display = 'block';
                feedback.textContent = 'SDOLIBHUB ID is required';
                formFields.forEach(fieldId => {
                    const field = document.getElementById(fieldId);
                    field.disabled = true;
                    field.value = '';
                });
                return;
            }

            try {
                const response = await fetch('validate_libhub_id.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `libhub_id=${encodeURIComponent(libhubId)}`
                });

                const data = await response.json();

                if (data.success) {
                    input.classList.remove('is-invalid');
                    input.classList.add('is-valid');
                    feedback.style.display = 'none';
                    // Auto-populate fields with school information
                    document.getElementById('schoolName').value = data.data.school_name;
                    document.getElementById('borrowerEmail').value = data.data.email;
                    document.getElementById('schoolHead').value = data.data.school_head;
                    // Enable editable fields
                    ['borrowerName', 'borrowerContact', 'pickupDate', 'pickupTime', 'returnDate'].forEach(fieldId => {
                        const field = document.getElementById(fieldId);
                        field.disabled = false;
                        field.classList.remove('bg-light');
                    });

                    // Make school-related fields readonly
                    ['schoolName', 'borrowerEmail', 'schoolHead'].forEach(fieldId => {
                        const field = document.getElementById(fieldId);
                        field.readOnly = true;
                        field.disabled = false;
                        field.classList.add('bg-light');
                    });
                } else {
                    input.classList.remove('is-valid');
                    input.classList.add('is-invalid');
                    feedback.style.display = 'block';
                    feedback.textContent = data.message || 'The provided SDOLIBHUB ID was not found in our records. Please check and try again.';

                    // Clear and disable all fields
                    formFields.forEach(fieldId => {
                        const field = document.getElementById(fieldId);
                        field.disabled = true;
                        field.value = '';
                        field.classList.remove('bg-light');
                    });
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred while validating SDOLIBHUB ID'
                });
            }
        });

        document.getElementById('borrowerForm').addEventListener('submit', function(e) {
            e.preventDefault();

            // Validate form
            if (!validateEmail(document.getElementById('borrowerEmail').value)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Email',
                    text: 'Please enter a valid email address',
                    confirmButtonColor: '#28a745'
                });
                return;
            }

            // Show loading state
            const confirmButton = document.getElementById('confirmBorrowing');
            const originalText = confirmButton.innerHTML;
            confirmButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            confirmButton.disabled = true;

            // Submit form
            fetch('process_checkout.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(this)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message,
                        confirmButtonText: 'OK'
                    }).then((result) => {
                        if (result.isConfirmed && data.redirect) {
                            window.location.href = data.redirect;
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message
                    });
                    confirmButton.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An unexpected error occurred. Please try again.'
                });
                confirmButton.disabled = false;
            });
        });
    </script>
</body>
</html>
