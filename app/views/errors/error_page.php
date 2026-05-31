<?php

if (isset($redirect_status)) {
    $code = $redirect_status;
} else {
    require __DIR__ . '/../../config/mainconfig.php';
    $code = $_SERVER['REDIRECT_STATUS'];
}

if ($code == "403") {
    $title = "Error 403";
    $sub_title = "Akses Ditolak";
    $msg = "Maaf, Anda tidak memiliki izin untuk mengakses halaman ini.";
} elseif ($code == "404") {
    $title = "Error 404";
    $sub_title = "Halaman Tidak Ditemukan";
    $msg = "Halaman yang Anda cari tidak dapat ditemukan. Mungkin sudah dipindahkan atau dihapus.";
} elseif ($code == "505") {
    $title = "Error 505";
    $sub_title = "HTTP Version Not Supported";
    $msg = "Server tidak mendukung versi protokol HTTP yang digunakan dalam permintaan.";
} else {
    exit(header("Location: " . base_url()));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= $config['meta']['description'] ?? ''; ?>">
    <meta name="keywords" content="<?= $config['meta']['keyword'] ?? ''; ?>">
    <title><?= base_title(); ?> - <?= $title; ?></title>
    <link rel="apple-touch-icon" href="<?= base_url('app-assets/images/ico/apple-icon-120.png'); ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= base_url('app-assets/images/ico/favicon-32.png'); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.0.0/fonts/remixicon.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .error-container {
            max-width: 480px;
            width: 100%;
            text-align: center;
        }

        /* Animated Error Icon */
        .error-icon-wrapper {
            margin-bottom: 32px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .error-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            position: relative;
        }

        .error-icon::before {
            content: '';
            position: absolute;
            width: 140px;
            height: 140px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            animation: pulse 2s ease-out infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }
            100% {
                transform: scale(1.3);
                opacity: 0;
            }
        }

        .error-icon i {
            font-size: 60px;
            color: #0d9488;
        }

        /* Error Code */
        .error-code {
            font-size: 72px;
            font-weight: 900;
            color: white;
            margin-bottom: 16px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.2);
            letter-spacing: -2px;
        }

        /* Error Title */
        .error-title {
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin-bottom: 12px;
        }

        /* Error Message */
        .error-message {
            font-size: 15px;
            color: rgba(255,255,255,0.9);
            line-height: 1.6;
            margin-bottom: 32px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Card Container */
        .error-card {
            background: white;
            border-radius: 20px;
            padding: 32px 24px;
            margin-top: 32px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
        }

        /* Action Buttons */
        .error-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn {
            padding: 16px 24px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(13,148,136,0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13,148,136,0.4);
        }

        .btn-secondary {
            background: #f7fafc;
            color: #2d3748;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        /* Help Links */
        .help-links {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 24px;
        }

        .help-link {
            background: #f7fafc;
            padding: 16px 12px;
            border-radius: 12px;
            text-decoration: none;
            color: #2d3748;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .help-link:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        .help-link i {
            font-size: 24px;
            color: #0d9488;
        }

        /* Footer */
        .error-footer {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.8);
            font-size: 13px;
        }

        .error-footer a {
            color: white;
            text-decoration: none;
            font-weight: 600;
        }

        /* Decorative Elements */
        .decoration {
            position: fixed;
            opacity: 0.1;
            pointer-events: none;
        }

        .decoration-1 {
            top: 10%;
            left: 10%;
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
        }

        .decoration-2 {
            bottom: 15%;
            right: 15%;
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
        }

        .decoration-3 {
            top: 50%;
            right: 5%;
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .error-code {
                font-size: 56px;
            }

            .error-title {
                font-size: 20px;
            }

            .error-message {
                font-size: 14px;
            }

            .error-icon {
                width: 100px;
                height: 100px;
            }

            .error-icon i {
                font-size: 50px;
            }
        }
    </style>
</head>
<body>
    <!-- Decorative Elements -->
    <div class="decoration decoration-1"></div>
    <div class="decoration decoration-2"></div>
    <div class="decoration decoration-3"></div>

    <div class="error-container">
        <!-- Error Icon -->
        <div class="error-icon-wrapper">
            <div class="error-icon">
                <i class="ri-error-warning-line"></i>
            </div>
        </div>

        <!-- Error Code -->
        <div class="error-code"><?= $code; ?></div>

        <!-- Error Title -->
        <h1 class="error-title"><?= $sub_title; ?></h1>

        <!-- Error Message -->
        <p class="error-message"><?= $msg; ?></p>

        <!-- Error Card -->
        <div class="error-card">
            <!-- Primary Actions -->
            <div class="error-actions">
                <a href="<?= base_url(); ?>" class="btn btn-primary">
                    <i class="ri-home-4-line"></i>
                    Kembali ke Beranda
                </a>
                <button onclick="window.history.back()" class="btn btn-secondary">
                    <i class="ri-arrow-left-line"></i>
                    Kembali ke Halaman Sebelumnya
                </button>
            </div>

    
        </div>

        <!-- Footer -->
        <div class="error-footer">
            <p>© <span id="year"></span> <a href="<?= base_url(); ?>"><?= base_title(); ?></a>. All rights reserved.</p>
        </div>
    </div>

    <script>
        // Set current year
        document.getElementById('year').textContent = new Date().getFullYear();

        // Add floating animation with slight variation
        const errorIcon = document.querySelector('.error-icon-wrapper');
        if (errorIcon) {
            errorIcon.style.animationDelay = Math.random() * 0.5 + 's';
        }
    </script>
</body>
</html>