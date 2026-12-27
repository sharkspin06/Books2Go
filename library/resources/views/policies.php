<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Policies</title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/checkout.css']) ?>
    <link rel="icon" type="image/png" href="assets/images/books2go.png">
</head>
<body class="bg-light">
<main class="checkout-container" aria-labelledby="policyTitle">
    <header class="checkout-header">
        <h2 id="policyTitle">Library Policies</h2>
        <p class="text-muted">Review the policies before continuing to your cart.</p>
    </header>

    <div class="checkout-content">
        <div class="progress-container">
            <div class="progress">
                <div class="progress-bar" id="agreementProgress" role="progressbar" aria-label="Agreements selected"
                     aria-valuemin="0" aria-valuemax="2" aria-valuenow="0"></div>
            </div>
            <div class="step-indicators gap-3">
                <span class="step" id="termsStatus">1. Terms and Conditions</span>
                <span class="step text-right" id="privacyStatus">2. Privacy Notice</span>
            </div>
        </div>

        <div class="step">
            <section class="selected-book-item mb-4 rounded border p-4">
                <h3 class="mb-1 text-base">Acknowledgement</h3>
                <p class="text-muted m-0 whitespace-pre-line wrap-anywhere"><?= e($settings['acknowledgement'] ?? 'Acknowledgement content not available.') ?></p>
            </section>
            <section class="selected-book-item mb-4 rounded border p-4">
                <h3 class="mb-1 text-base">Terms and Conditions</h3>
                <p class="text-muted m-0 whitespace-pre-line wrap-anywhere"><?= e($settings['terms'] ?? 'Terms and conditions not available.') ?></p>
            </section>
            <section class="selected-book-item mb-6 rounded border p-4">
                <h3 class="mb-1 text-base">Privacy Notice</h3>
                <p class="text-muted m-0 whitespace-pre-line wrap-anywhere"><?= e($settings['privacy'] ?? 'Privacy notice not available.') ?></p>
            </section>

            <div class="grid gap-2">
                    <label class="flex cursor-pointer items-start gap-2">
                        <input class="mt-0.5 size-4 shrink-0 accent-success" type="checkbox" id="termsCheck" required>
                        <span>I have read and agree to the Terms and Conditions</span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-2">
                        <input class="mt-0.5 size-4 shrink-0 accent-success" type="checkbox" id="privacyCheck" required>
                        <span>I have read and agree to the Privacy Notice</span>
                    </label>
            </div>
        </div>
    </div>

    <div class="checkout-actions mt-6 flex justify-between gap-2">
        <a href="index.php">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
            Back to Books
        </a>
        <button type="button" onclick="nextPhase(2)" id="policiesNextBtn" disabled>
            Next: Review Cart
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
        </button>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const termsCheck = document.getElementById('termsCheck');
    const privacyCheck = document.getElementById('privacyCheck');
    const policiesNextBtn = document.getElementById('policiesNextBtn');

    // Load checkbox states from sessionStorage
    termsCheck.checked = sessionStorage.getItem('termsAccepted') === 'true';
    privacyCheck.checked = sessionStorage.getItem('privacyAccepted') === 'true';

    function updateNextButtonState() {
        const selected = Number(termsCheck.checked) + Number(privacyCheck.checked);
        const progress = document.getElementById('agreementProgress');
        progress.style.width = (selected * 50) + '%';
        progress.setAttribute('aria-valuenow', selected);
        document.getElementById('termsStatus').classList.toggle('active', termsCheck.checked);
        document.getElementById('privacyStatus').classList.toggle('active', privacyCheck.checked);
        policiesNextBtn.disabled = selected !== 2;
    }

    function saveCheckboxStates() {
        sessionStorage.setItem('termsAccepted', termsCheck.checked);
        sessionStorage.setItem('privacyAccepted', privacyCheck.checked);
        updateNextButtonState();
    }

    termsCheck.addEventListener('change', saveCheckboxStates);
    privacyCheck.addEventListener('change', saveCheckboxStates);

    // Initial button state update
    updateNextButtonState();
});

function nextPhase(phase) {
    if (phase === 2) {
        // Verify policy acceptance before proceeding
        if (sessionStorage.getItem('termsAccepted') === 'true' && sessionStorage.getItem('privacyAccepted') === 'true') {
            window.location.href = 'checkout.php';
        } else {
            alert('Please accept all policies before proceeding.');
            return false;
        }
    }
}
</script>
</body>
</html>
