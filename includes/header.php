<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Deteksi dinamis apakah skrip saat ini berjalan di direktori admin
$is_admin_dir = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false);
$login_path = $is_admin_dir ? '../pages/login.php' : 'login.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . $login_path);
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AetherForge Terminal</title>

    <style>
        /* --- DESIGN SYSTEM VARIABLES (GLOBAL) --- */
        :root {
            --bg-main: #0B0F17;       /* Hitam terminal */
            --bg-panel: #161B22;      /* Warna panel navigasi/kotak */
            --text-main: #F0F6FC;     /* Teks putih pudar */
            --text-muted: #8B949E;    /* Teks abu-abu */
            --border-clean: #30363D;   /* Garis tipis 1px */
            --accent-green: #10B981;  /* Hijau aksen */
            --accent-red: #EF4444;    /* Merah aksi (logout) */
        }

        /* --- GLOBAL RESET & FONT OFFLINE --- */
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body {
            background-color: var(--bg-main);
            color: var(--text-main);
            font-family: Consolas, 'Courier New', Courier, monospace; /* Font kaku terminal */
            line-height: 1.6;
        }

        a { 
            text-decoration: none; 
            transition: color 0.2s ease; 
        }

        /* --- NAVBAR TERMINAL STYLE --- */
        .header-navbar {
            display: flex;
            align-items: center;
            padding: 16px 40px;
            background-color: var(--bg-panel);
            border-bottom: 1px solid var(--border-clean);
        }

        .header-brand {
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 3px;
            color: var(--text-main);
            margin-right: 40px; /* Jarak antara logo dan menu */
        }

        .header-menu {
            display: flex;
            gap: 24px;
            flex-grow: 1; /* Mendorong profil user ke ujung kanan */
        }

        .header-menu a {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Efek nyala hijau saat disorot */
        .header-menu a:hover {
            color: var(--accent-green);
        }

        /* Highlight khusus untuk link aktif/admin */
        .link-active {
            color: var(--accent-green) !important;
        }

        /* --- PROFILE & LOGOUT --- */
        .header-profile {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-name {
            color: var(--accent-green);
            font-size: 0.9rem;
        }

        .btn-logout {
            color: var(--accent-red);
            font-weight: bold;
            font-size: 0.9rem;
            letter-spacing: 1px;
        }

        .btn-logout:hover {
            color: #ff6b6b;
        }

        /* --- MAIN CONTAINER (Pembungkus Konten) --- */
        .main-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
    </style>
</head>
<body>

<div class="header-navbar">
    <div class="header-brand">AETHERFORGE</div>

    <div class="header-menu">
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="../admin/index.php" class="link-active">ADMIN</a>
            <a href="../admin/manage_users.php">Users</a>
            <a href="../admin/manage_stocks.php">Stocks</a>
            <a href="../admin/manage_news.php">News</a>
            <a href="../admin/manage_social.php">Social</a>
        <?php else: ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="warroom.php">War Room</a>
            <a href="news.php">News</a>
            <a href="social.php">Social</a>
            <a href="history.php">History</a>
        <?php endif; ?>
    </div>

    <div class="header-profile">
        <span class="user-name">
            👤 <?= htmlspecialchars($_SESSION['nama'] ?? 'User') ?>
        </span>
        <a href="../pages/logout.php" class="btn-logout">[ LOGOUT ]</a>
    </div>
</div>

<div class="main-container">