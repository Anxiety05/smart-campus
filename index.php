<?php
// ============================================================
// SMART CAMPUS SYSTEM
// File: index.php — Login Page (Premium Design)
// ============================================================

session_start();
require_once 'includes/config.php';

// Jika sudah login, redirect ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    redirectByRole();
}

$error = '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = bersihkan($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $hashed = md5($password);
        $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$hashed' LIMIT 1";
        $result = mysqli_query($koneksi, $sql);

        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            // Simpan info tambahan berdasarkan role
            if ($user['role'] === 'mahasiswa') {
                $mhs = mysqli_fetch_assoc(mysqli_query($koneksi,
                    "SELECT id, nim, prodi, semester FROM mahasiswa WHERE user_id = {$user['id']} LIMIT 1"));
                if ($mhs) {
                    $_SESSION['mahasiswa_id'] = $mhs['id'];
                    $_SESSION['nim'] = $mhs['nim'];
                    $_SESSION['prodi'] = $mhs['prodi'];
                    $_SESSION['semester'] = $mhs['semester'];
                }
            } elseif ($user['role'] === 'dosen') {
                $dsn = mysqli_fetch_assoc(mysqli_query($koneksi,
                    "SELECT id, nidn, prodi, mata_kuliah FROM dosen WHERE user_id = {$user['id']} LIMIT 1"));
                if ($dsn) {
                    $_SESSION['dosen_id'] = $dsn['id'];
                    $_SESSION['nidn'] = $dsn['nidn'];
                    $_SESSION['prodi'] = $dsn['prodi'];
                    $_SESSION['mata_kuliah'] = $dsn['mata_kuliah'];
                }
            }

            redirectByRole();
        } else {
            $error = 'Username atau password salah!';
        }
    } else {
        $error = 'Harap isi username dan password!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #f8fafc;
            color: #0f172a;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Ambient Background Glows */
        .bg-glow {
            position: absolute;
            width: 600px;
            height: 600px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.15;
            z-index: 0;
            pointer-events: none;
        }
        .bg-glow-1 {
            background: #2563eb;
            top: -200px;
            left: -100px;
        }
        .bg-glow-2 {
            background: #8b5cf6;
            bottom: -200px;
            right: -100px;
        }

        /* Header Logo */
        header {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px;
            position: relative;
            z-index: 10;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .logo-icon {
            height: 40px;
            width: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .logo-text {
            font-weight: 800;
            font-size: 20px;
            letter-spacing: -0.5px;
            background: linear-gradient(to right, #2563eb, #4f46e5);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Two-Column Container */
        .main-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px 48px;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 80px;
            flex-grow: 1;
            position: relative;
            z-index: 10;
        }

        /* Left Column: Hero */
        .hero-column {
            flex: 1;
            max-width: 580px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            animation: fadeInUp 0.6s ease both;
        }

        /* Badge */
        .badge-article {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f1f5f9;
            color: #475569;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 24px;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
        }

        .badge-article i {
            font-size: 11px;
            transition: transform 0.2s ease;
        }

        .badge-article:hover {
            background: #e2e8f0;
            color: #334155;
        }

        .badge-article:hover i {
            transform: translateX(3px);
        }

        /* Hero Header with Carousel */
        .hero-title {
            font-size: 56px;
            line-height: 1.1;
            font-weight: 400;
            color: #0f172a;
            letter-spacing: -2px;
            margin-bottom: 24px;
        }

        .hero-title span.prefix {
            color: #0f172a;
        }

        .carousel-container {
            display: block;
            position: relative;
            height: 1.25em;
            overflow: hidden;
            font-weight: 700;
            color: #2563eb;
            margin-top: 6px;
        }

        .carousel-word {
            position: absolute;
            left: 0;
            right: 0;
            width: 100%;
            text-align: inherit;
            opacity: 0;
            transform: translateY(100%);
            transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.6s ease;
        }

        .carousel-word.active {
            opacity: 1;
            transform: translateY(0);
        }

        .carousel-word.exit {
            opacity: 0;
            transform: translateY(-100%);
        }

        /* Hero Description */
        .hero-desc {
            font-size: 17px;
            line-height: 1.6;
            color: #475569;
            margin-bottom: 36px;
            max-width: 500px;
            font-weight: 400;
        }

        /* Hero Buttons */
        .hero-buttons {
            display: flex;
            gap: 12px;
        }

        .btn-hero-outline {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #cbd5e1;
            background: white;
            color: #334155;
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        .btn-hero-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            transform: translateY(-1px);
        }

        .btn-hero-primary {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #2563eb;
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-hero-primary:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
        }

        /* Right Column: Login Card */
        .login-column {
            width: 100%;
            max-width: 440px;
            flex-shrink: 0;
            animation: fadeInUp 0.6s ease 0.1s both;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(24px) saturate(180%);
            -webkit-backdrop-filter: blur(24px) saturate(180%);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 28px;
            padding: 44px 40px;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.05),
                        0 1px 3px rgba(15, 23, 42, 0.02);
        }

        .login-title-section {
            text-align: center;
            margin-bottom: 32px;
        }

        .login-title-section h2 {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .login-title-section p {
            font-size: 14px;
            color: #64748b;
            margin-top: 6px;
        }

        /* Form Controls */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 18px;
            transition: color 0.2s ease;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            color: #0f172a;
            font-size: 14.5px;
            font-family: inherit;
            font-weight: 500;
            transition: all 0.2s ease;
            outline: none;
        }

        .input-wrapper input::placeholder {
            color: #94a3b8;
        }

        .input-wrapper input:focus {
            border-color: #2563eb;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        .input-wrapper input:focus + i {
            color: #2563eb;
        }

        /* Password toggle */
        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 18px;
            cursor: pointer;
            transition: color 0.2s;
            padding: 0;
        }

        .toggle-password:hover { color: #2563eb; }

        /* Submit button */
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #2563eb;
            border: none;
            border-radius: 12px;
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 28px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-login:hover {
            background: #1d4ed8;
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
            transform: translateY(-1px);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        /* Error message */
        .error-msg {
            background: #fef2f2;
            border: 1px solid #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: fadeIn 0.3s ease;
        }

        .error-msg i { font-size: 18px; color: #ef4444; }

        /* Demo credentials section */
        .demo-info {
            margin-top: 28px;
            padding-top: 24px;
            border-top: 1px solid #f1f5f9;
        }

        .demo-info-title {
            font-size: 11px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            text-align: center;
        }

        .demo-creds {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
        }

        .demo-cred {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }

        .demo-cred:hover {
            background: #eff6ff;
            border-color: #bfdbfe;
            transform: translateY(-2px);
        }

        .demo-cred-role {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .demo-cred-role.admin { color: #2563eb; }
        .demo-cred-role.dosen { color: #10b981; }
        .demo-cred-role.mahasiswa { color: #f59e0b; }

        .demo-cred-user {
            font-size: 12px;
            color: #475569;
            font-weight: 600;
        }

        .demo-cred-pass {
            font-size: 10px;
            color: #94a3b8;
            font-family: monospace;
        }

        /* Footer text */
        .login-footer {
            text-align: center;
            padding: 32px 24px;
            color: #94a3b8;
            font-size: 12.5px;
            position: relative;
            z-index: 10;
        }

        .login-footer span { color: #2563eb; font-weight: 600; }

        /* Keyframe Animations */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* DESIGN.md Cinematic Overrides */
        :root {
            --canvas-night: #000000;
            --canvas-night-elevated: #0a0a0a;
            --canvas-light: #ffffff;
            --canvas-cream: #fbfbf5;
            --ink: #000000;
            --on-primary: #ffffff;
            --aloe-10: #c1fbd4;
            --hairline-dark: #1e2c31;
            --shade-40: #a1a1aa;
            --radius-pill: 9999px;
        }

        body {
            background: var(--canvas-night);
            color: var(--on-primary);
            font-feature-settings: "ss03";
        }

        .editorial-grid {
            position: fixed;
            inset: 0;
            pointer-events: none;
            opacity: .35;
            background-image:
                linear-gradient(rgba(255,255,255,.08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.08) 1px, transparent 1px);
            background-size: 64px 64px;
            z-index: 0;
        }

        .bg-glow { display: none; }

        .logo-icon {
            border-radius: var(--radius-pill);
            background: #fff;
            color: #000;
            box-shadow: none;
        }

        .logo-text {
            background: none;
            -webkit-text-fill-color: #fff;
            color: #fff;
            letter-spacing: .22em;
            font-size: 14px;
        }

        .badge-article {
            background: transparent;
            color: rgba(255,255,255,.78);
            border: 1px solid rgba(255,255,255,.2);
            border-radius: var(--radius-pill);
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .hero-title {
            color: #fff;
            font-weight: 330;
            letter-spacing: .04em;
        }

        .hero-title span.prefix { color: #fff; }
        .carousel-container { color: var(--aloe-10); }
        .hero-desc { color: rgba(255,255,255,.7); }

        .btn-hero-outline,
        .btn-hero-primary,
        .btn-login {
            border-radius: var(--radius-pill);
            min-height: 48px;
        }

        .btn-hero-outline {
            background: #000;
            border: 2px solid #fff;
            color: #fff;
            box-shadow: none;
        }

        .btn-hero-primary,
        .btn-login {
            background: var(--aloe-10);
            color: #000;
            box-shadow: none;
        }

        .login-card {
            background: var(--canvas-night-elevated);
            border: 1px solid rgba(255,255,255,.1);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
        }

        .login-title-section h2 { color: #fff; font-weight: 330; }
        .login-title-section p,
        .form-group label,
        .login-footer { color: rgba(255,255,255,.55); }
        .login-footer span { color: var(--aloe-10); }

        .input-wrapper input {
            min-height: 48px;
            background: #000;
            border: 1px solid rgba(255,255,255,.16);
            border-radius: var(--radius-pill);
            color: #fff;
        }

        .input-wrapper input:focus {
            border-color: #fff;
            box-shadow: 0 0 0 3px rgba(255,255,255,.12);
        }

        .demo-info { border-top-color: rgba(255,255,255,.1); }
        .demo-info-title { color: rgba(255,255,255,.45); }
        .demo-cred {
            background: rgba(255,255,255,.04);
            border-color: rgba(255,255,255,.1);
            border-radius: 999px;
        }
        .demo-cred:hover { background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.2); }
        .demo-cred-user { color: #fff; }
        .demo-cred-pass { color: var(--aloe-10); }

        /* Responsive Breakpoints */
        @media (max-width: 991px) {
            .main-container {
                flex-direction: column;
                gap: 48px;
                padding-top: 20px;
                text-align: center;
            }

            .hero-column {
                align-items: center;
                text-align: center;
                max-width: 100%;
            }

            .hero-desc {
                margin-left: auto;
                margin-right: auto;
            }

            .carousel-word {
                text-align: center;
            }
        }
    </style>
</head>
<body>

<div class="editorial-grid"></div>

<header>
    <a href="#" class="logo-container">
        <div class="logo-icon">
            <i class="bi bi-shield-fill"></i>
        </div>
        <span class="logo-text">Smart Campus</span>
    </a>
</header>

<main class="main-container">
    <!-- Left Column: Animated Hero Component from DESIGN.md -->
    <div class="hero-column">
        <a href="#" class="badge-article">
            Platform akademik terpadu <i class="bi bi-arrow-right"></i>
        </a>
        <h1 class="hero-title">
            <span class="prefix">Kampus digital yang</span>
            <span class="carousel-container">
                <span class="carousel-word active">modern</span>
                <span class="carousel-word">terintegrasi</span>
                <span class="carousel-word">pintar</span>
                <span class="carousel-word">cepat</span>
                <span class="carousel-word">efisien</span>
            </span>
        </h1>
        <p class="hero-desc">
            Smart Campus System menyatukan kebutuhan akademik, monitoring UKT, jadwal, kehadiran, absensi, hingga logistik parkir dalam satu dasbor premium.
        </p>
        <div class="hero-buttons">
            <a href="#" class="btn-hero-outline">
                Lihat panduan <i class="bi bi-telephone"></i>
            </a>
            <a href="#" class="btn-hero-primary">
                Mulai masuk <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- Right Column: Login Card -->
    <div class="login-column">
        <div class="login-card">
            <div class="login-title-section">
                <h2>Selamat Datang</h2>
                <p>Silakan masuk menggunakan akun akademik Anda</p>
            </div>

            <?php if ($error): ?>
            <div class="error-msg">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <input type="text" name="username" placeholder="Masukkan username Anda" 
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                        <i class="bi bi-person-fill"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="password" id="password" placeholder="Masukkan password Anda" required>
                        <i class="bi bi-lock-fill"></i>
                        <button type="button" class="toggle-password" onclick="togglePassword()">
                            <i class="bi bi-eye-fill" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Masuk ke Sistem
                </button>
            </form>

            <div class="demo-info">
                <div class="demo-info-title">Kredensial Uji Coba</div>
                <div class="demo-creds">
                    <div class="demo-cred" onclick="fillLogin('admin','admin123')">
                        <div class="demo-cred-role admin">Admin</div>
                        <div class="demo-cred-user">admin</div>
                        <div class="demo-cred-pass">admin123</div>
                    </div>
                    <div class="demo-cred" onclick="fillLogin('dosen001','dosen123')">
                        <div class="demo-cred-role dosen">Dosen</div>
                        <div class="demo-cred-user">dosen001</div>
                        <div class="demo-cred-pass">dosen123</div>
                    </div>
                    <div class="demo-cred" onclick="fillLogin('mhs001','mhs123')">
                        <div class="demo-cred-role mahasiswa">Mahasiswa</div>
                        <div class="demo-cred-user">mhs001</div>
                        <div class="demo-cred-pass">mhs123</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="login-footer">
    &copy; 2026 <span>Smart Campus System</span> &mdash; v<?= APP_VERSION ?>
</footer>

<script>
    // Toggle password visibility
    function togglePassword() {
        const pw = document.getElementById('password');
        const icon = document.getElementById('eyeIcon');
        if (pw.type === 'password') {
            pw.type = 'text';
            icon.className = 'bi bi-eye-slash-fill';
        } else {
            pw.type = 'password';
            icon.className = 'bi bi-eye-fill';
        }
    }

    // Fill login form dynamically
    function fillLogin(user, pass) {
        document.querySelector('input[name="username"]').value = user;
        document.getElementById('password').value = pass;
    }

    // Animated Word Carousel logic (slide up/down)
    document.addEventListener("DOMContentLoaded", () => {
        const words = document.querySelectorAll(".carousel-word");
        let activeIndex = 0;
        
        setInterval(() => {
            const current = words[activeIndex];
            current.classList.remove("active");
            current.classList.add("exit");
            
            activeIndex = (activeIndex + 1) % words.length;
            
            const next = words[activeIndex];
            next.classList.remove("exit");
            next.classList.add("active");
            
            // Cleanup exit state after transition completes
            setTimeout(() => {
                current.classList.remove("exit");
            }, 600);
        }, 2000);
    });
</script>

</body>
</html>