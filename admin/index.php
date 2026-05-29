<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/dashboard.php");
    exit();
}

include '../includes/koneksi.php';
include '../includes/header.php';

// Statistik
$dbConn = $conn ?? $koneksi ?? null;
if (!$dbConn) {
    die('Database connection not available.');
}

function get_count($dbConn, $query) {
    $res = mysqli_query($dbConn, $query);
    return $res ? mysqli_fetch_assoc($res)['total'] : 0;
}

$total_users    = get_count($dbConn, "SELECT COUNT(*) AS total FROM users");
$total_stocks   = get_count($dbConn, "SELECT COUNT(*) AS total FROM stocks");
$total_news     = get_count($dbConn, "SELECT COUNT(*) AS total FROM news");
$total_analysis = get_count($dbConn, "SELECT COUNT(*) AS total FROM analysis_logs");
?>

<style>
    /* --- color palette (sederhana) --- */
    :root {
        --bg-main: #0B0F17;       /* Hitam dasar */
        --bg-panel: #161B22;      /* Hitam keabu-abuan untuk panel */
        --text-main: #F0F6FC;     /* Putih bersih */
        --text-muted: #8B949E;    /* Abu-abu untuk teks keterangan */
        --border-clean: #30363D;  /* Garis tipis */
        --accent-simple: #4CAF50; /* Hijau datar sederhana */
    }

    /* --- page header --- */
    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 24px;
        color: var(--text-main);
        text-transform: uppercase;
    }

    /* --- grid stats --- */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        border-top: 3px solid var(--accent-simple); /* Aksen sederhana di atas kotak */
        padding: 30px 20px;
        border-radius: 0px; 
        text-align: center;
    }

    .stat-card h3 {
        font-size: 0.9rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 12px;
        font-weight: normal;
    }

    .stat-number {
        font-size: 3rem;
        color: var(--text-main); /* Angka warna putih, bukan neon */
        font-weight: 700;
        margin-bottom: 12px;
        line-height: 1;
    }

    .stat-desc {
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    /* --- flat panel --- */
    .panel-flat {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 32px;
        border-radius: 0px;
    }

    .panel-flat h3 {
        font-size: 1.1rem;
        color: var(--text-muted);
        margin-bottom: 20px;
        letter-spacing: 1px;
        font-weight: normal;
        border-bottom: 1px solid var(--border-clean);
        padding-bottom: 12px;
    }

    /* --- links admin menu --- */
    .admin-menu-link {
        display: block;
        padding: 16px 20px;
        background-color: var(--bg-main); 
        border: 1px solid var(--border-clean);
        margin-bottom: 12px;
        color: var(--text-main);
        text-decoration: none;
        font-weight: normal;
        transition: all 0.2s ease;
    }

    /* mengubah warna garis dan teks */
    .admin-menu-link:hover {
        border-color: var(--accent-simple);
        color: var(--accent-simple);
    }

    .admin-menu-link span {
        color: var(--text-muted);
        margin-right: 10px;
    }

    .admin-menu-link:hover span {
        color: var(--accent-simple);
    }

    /* Responsif untuk layar HP/Tablet */
    @media (max-width: 992px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<h2 class="page-title">DASHBOARD ADMIN</h2>

<div class="stats-grid">
    <div class="stat-card">
        <h3>Total Users</h3>
        <div class="stat-number"><?= $total_users ?></div>
        <div class="stat-desc">Akun terdaftar</div>
    </div>

    <div class="stat-card">
        <h3>Total Saham</h3>
        <div class="stat-number"><?= $total_stocks ?></div>
        <div class="stat-desc">Saham dimonitor</div>
    </div>

    <div class="stat-card">
        <h3>Total Berita</h3>
        <div class="stat-number"><?= $total_news ?></div>
        <div class="stat-desc">Berita tersimpan</div>
    </div>

    <div class="stat-card">
        <h3>Total Analisa</h3>
        <div class="stat-number"><?= $total_analysis ?></div>
        <div class="stat-desc">Analisa War Room</div>
    </div>
</div>

<div class="panel-flat">
    <h3>Menu Navigasi Admin</h3>
    
    <a href="manage_users.php" class="admin-menu-link">
        <span>></span> Kelola Users
    </a>
    
    <a href="manage_stocks.php" class="admin-menu-link">
        <span>></span> Kelola Daftar Saham
    </a>
    
    <a href="manage_news.php" class="admin-menu-link">
        <span>></span> Kelola Berita
    </a>
    
    <a href="manage_social.php" class="admin-menu-link">
        <span>></span> Kelola Social Media
    </a>
    
    <a href="manage_history.php" class="admin-menu-link">
        <span>></span> Kelola History / Activity Log
    </a>
</div>

<?php include '../includes/footer.php'; ?>