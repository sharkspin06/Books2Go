<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <script src="/assets/request.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Books2Go</title>
    <link rel="icon" type="image/png" href="../assets/images/books2go.png">
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/login.css']) ?>
</head>
<body>
    <main class="login-form" aria-labelledby="loginTitle">
        <header class="login-brand">
            <a href="../index.php" class="library-brand">
                <img src="../assets/images/books2go.png" alt="" class="size-12 object-contain">
                <span>Books<span class="brand-number">2</span>Go</span>
            </a>
        </header>

        <div class="px-6 py-7 sm:px-10 sm:py-8">
            <h1 id="loginTitle" class="mb-6 text-2xl font-bold tracking-tight">Admin Login</h1>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger text-sm" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST" class="grid gap-5">
                <?= csrf_field() ?>
                <div>
                    <label for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username"
                           autocomplete="username" autocapitalize="none" spellcheck="false" required>
                </div>
                <div>
                    <label for="password">Password</label>
                    <div class="relative">
                        <input type="password" class="form-control pr-16" id="password" name="password"
                               autocomplete="current-password" required>
                        <button type="button" id="togglePassword" aria-controls="password" aria-label="Show password" hidden>Show</button>
                    </div>
                </div>
                <button type="submit" class="btn-login mt-1 min-h-12">Sign in</button>
            </form>
            <a href="../index.php" class="back-link">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 12H4m7-7-7 7 7 7"/>
                </svg>
                Back to Library
            </a>
        </div>
    </main>
    <footer class="login-footer">
        <img src="../assets/images/libhublogo.png" alt="" class="size-9 object-contain">
        SDO San Jose City Library Hub
    </footer>
    <script>
        const password = document.getElementById('password');
        const toggle = document.getElementById('togglePassword');
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Hide' : 'Show';
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    </script>
</body>
</html>
