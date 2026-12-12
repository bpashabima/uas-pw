<?php
session_start();

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if (strtolower($_SESSION['role']) === 'admin') {
        header("Location: admins/index.php");
        exit;
    } elseif (strtolower($_SESSION['role']) === 'sales') {
        header("Location: sales/index.php");
        exit;
    }
}

$error_msg   = $_SESSION['error'] ?? ($_GET['error'] ?? '');
$success_msg = $_SESSION['success'] ?? ($_GET['success'] ?? '');
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Informasi</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="split-wrapper">
        <div class="left-side">
            <div class="top-logo">
                <img src="assets/logo-ts.png" alt="Logo Tiga Serangkai">
            </div>

            <div class="brand-content">
                <h1>Tiga Serangkai Pustaka Mandiri</h1>
                <p>Bersama membangun pendidikan yang semakin baik.</p>
            </div>

            <div class="brand-logo">
                <img src="assets/background.png" alt="Ilustrasi Buku">
            </div>
        </div>

        <div class="right-side">
            <div class="login-container">
                <div class="login-header">
                    <h2>Selamat Datang</h2>
                    <p>Silakan masuk ke akun Anda</p>
                </div>

                <form action="actions/auth_login.php" method="POST" class="login-form">
                    <?php if (!empty($error_msg)): ?>
                        <div class="auth-alert auth-alert-error" role="alert">
                            <?= htmlspecialchars($error_msg) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success_msg)): ?>
                        <div class="auth-alert auth-alert-success" role="status">
                            <?= htmlspecialchars($success_msg) ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="username">Username atau Email</label>
                        <input type="text" id="username" name="username" placeholder="Masukkan username atau email" required autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('password', this)" aria-label="Lihat password">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="remember"> Ingat saya
                        </label>
                        <a href="#" class="forgot-password">Lupa password?</a>
                    </div>

                    <button type="submit" name="login" class="btn-login">Masuk</button>

                    <div class="register-link">
                        Belum punya akun? <a href="register.php">Daftar sekarang</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>Kelompok 1 &copy; 2026. Tiga Serangkai Pustaka Mandiri</p>
    </footer>

    <script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';

        btn.innerHTML = isHidden
            ? `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                   <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                   <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                   <line x1="1" y1="1" x2="23" y2="23"></line>
               </svg>`
            : `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                   <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                   <circle cx="12" cy="12" r="3"></circle>
               </svg>`;
    }
    </script>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const authBox = document.querySelector(".login-container");
        const switchLinks = document.querySelectorAll(".register-link a");

        switchLinks.forEach(function (link) {
            link.addEventListener("click", function (e) {
                const targetUrl = this.getAttribute("href");
                if (!targetUrl || targetUrl === "#") return;

                e.preventDefault();
                if (authBox) {
                    authBox.classList.add("is-leaving");
                }
                setTimeout(function () {
                    window.location.href = targetUrl;
                }, 260);
            });
        });
    });
    </script>

</body>
</html>