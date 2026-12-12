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

$error_msg = $_SESSION['error'] ?? ($_GET['error'] ?? '');
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Sistem Informasi</title>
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
                    <h2>Buat Akun Baru</h2>
                    <p>Silakan lengkapi data untuk mendaftar</p>
                </div>

                <form action="actions/user_save.php" method="POST" class="login-form">
                    <?php if (!empty($error_msg)): ?>
                        <div class="auth-alert auth-alert-error" role="alert">
                            <?= htmlspecialchars($error_msg) ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" required autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="username">Email</label>
                        <input type="email" id="username" name="username" placeholder="Masukkan email" required autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="role">Role / Jabatan</label>
                        <select id="role" name="role" required>
                            <option value="" disabled selected>Pilih role akun</option>
                            <option value="admin">Admin</option>
                            <option value="sales">Sales</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="Buat password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('password', this)" aria-label="Lihat password">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password</label>
                        <div class="password-wrapper">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', this)" aria-label="Lihat konfirmasi password">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" name="register" class="btn-login">Daftar</button>

                    <div class="register-link">
                        Sudah punya akun? <a href="login.php">Masuk di sini</a>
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