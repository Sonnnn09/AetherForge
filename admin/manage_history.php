<?php
include '../includes/koneksi.php';
include '../includes/header.php';

// Hanya admin yang boleh akses
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../pages/dashboard.php");
    exit();
}

// PROSES LOGIKA DELETE (TAMBAHAN AMAN)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_hapus = intval($_GET['id']);
    
    // Eksekusi query delete data log riwayat analisa
    $query_delete = "DELETE FROM analysis_logs WHERE id = $id_hapus";
    if (mysqli_query($conn, $query_delete)) {
        echo "<script>alert('Data log riwayat berhasil dihapus!'); window.location='manage_history.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus data log riwayat!'); window.location='manage_history.php';</script>";
    }
}

// konfigurasi pagination data riwayat
$limit = 10; // jumlah data riwayat yang tampil per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// hitung total baris data riwayat untuk menentukan total halaman
$total_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM analysis_logs");
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);
?>

<style>
    /* --- color palette --- */
    :root {
        --bg-main: #0B0F17;
        --bg-panel: #161B22;
        --text-main: #F0F6FC;
        --text-muted: #8B949E;
        --border-clean: #30363D;
        --accent-simple: #4CAF50; 
        --accent-delete: #EF4444; 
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

    /* --- flat panel --- */
    .panel-flat {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 32px;
        margin-bottom: 32px;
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

    /* --- clean table --- */
    .table-clean {
        width: 100%;
        border-collapse: collapse;
    }

    .table-clean th {
        text-align: left;
        padding: 16px 12px;
        color: var(--text-muted);
        font-size: 0.85rem;
        font-weight: bold;
        border-bottom: 1px solid var(--border-clean);
        text-transform: uppercase;
    }

    .table-clean td {
        padding: 16px 12px;
        font-size: 0.95rem;
        color: var(--text-main);
        border-bottom: 1px solid var(--border-clean);
    }

    .table-clean tbody tr:hover {
        background-color: #1C212B;
    }

    /* --- flat badges --- */
    .badge-buy {
        background-color: var(--accent-simple);
        color: #000000;
        padding: 6px 12px;
        font-weight: bold;
        font-size: 0.85rem;
        letter-spacing: 1px;
    }

    .badge-sell {
        background-color: #E53935;
        color: #000000;
        padding: 6px 12px;
        font-weight: bold;
        font-size: 0.85rem;
        letter-spacing: 1px;
    }

    .badge-hold {
        background-color: #757575;
        color: #000000;
        padding: 6px 12px;
        font-weight: bold;
        font-size: 0.85rem;
        letter-spacing: 1px;
    }

    .empty-state {
        text-align: center;
        padding: 40px;
        color: var(--text-muted);
        font-style: italic;
    }

    /* Tombol Hapus Flat Terminal */
    .btn-delete-link {
        color: var(--accent-delete);
        font-weight: bold;
        text-decoration: none;
        font-size: 0.85rem;
    }
    
    .btn-delete-link:hover {
        color: #ff6b6b;
    }

    /* gaya navigasi pagination terminal */
    .pagination-terminal {
        margin-top: 24px;
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
    }

    .pagination-link {
        color: var(--accent-simple);
        text-decoration: none;
        padding: 6px 12px;
        border: 1px solid var(--border-clean);
        font-size: 0.85rem;
        font-weight: bold;
    }

    .pagination-link:hover {
        background-color: #1C212B;
        color: #0dd694;
    }

    .pagination-current {
        color: var(--text-main);
        font-size: 0.85rem;
        padding: 6px 12px;
    }
</style>

<h2 class="page-title">MANAGE HISTORY (SYSTEM LOGS)</h2>

<div class="panel-flat">
    <h3>Riwayat Eksekusi Analisa War Room</h3>
    <table class="table-clean">
        <thead>
            <tr>
                <th>Tanggal Analisa</th>
                <th>Identitas User</th>
                <th>Saham (Emiten)</th>
                <th>Hasil Akhir</th>
                <th>Aksi</th> 
            </tr>
        </thead>
        <tbody>
            <?php
            // query utama dengan tambahan batasan limit dan offset pagination
            $query = "
                SELECT 
                    al.*,
                    u.nama AS nama_user,
                    s.kode,
                    s.nama_perusahaan
                FROM analysis_logs al
                JOIN users u ON al.user_id = u.id
                JOIN stocks s ON al.stock_id = s.id
                ORDER BY al.tanggal_analisis DESC
                LIMIT $limit OFFSET $offset";
            
            $result = mysqli_query($conn, $query);
            
            while($row = mysqli_fetch_assoc($result)):
            ?>
            <tr>
                <td style="color: #8B949E;"><?= $row['tanggal_analisis'] ?></td>
                <td style="font-weight: bold;"><?= htmlspecialchars($row['nama_user']) ?></td>
                <td>
                    <span style="color: var(--accent-simple); font-weight: bold;">[<?= $row['kode'] ?>]</span> - <?= htmlspecialchars($row['nama_perusahaan']) ?>
                </td>
                <td>
                    <?php 
                    $hasil = $row['hasil_akhir'];
                    if ($hasil == 'BUY') {
                        echo '<span class="badge-buy">BUY</span>';
                    } elseif ($hasil == 'SELL') {
                        echo '<span class="badge-sell">SELL</span>';
                    } else {
                        echo '<span class="badge-hold">HOLD</span>';
                    }
                    ?>
                </td>
                <td>
                    <a href="manage_history.php?action=delete&id=<?= $row['id'] ?>" 
                       class="btn-delete-link" 
                       onclick="return confirm('Apakah Anda yakin ingin menghapus data log riwayat analisa ini?');">
                       [ HAPUS ]
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            
            <?php if (mysqli_num_rows($result) == 0): ?>
            <tr>
                <td colspan="5" class="empty-state">Belum ada data riwayat analisa sistem yang tercatat.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-terminal">
        <?php if ($page > 1): ?>
            <a href="manage_history.php?page=<?= $page - 1 ?>" class="pagination-link">[ PREV ]</a>
        <?php endif; ?>

        <span class="pagination-current">PAGE <?= $page ?> OF <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a href="manage_history.php?page=<?= $page + 1 ?>" class="pagination-link">[ NEXT ]</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>