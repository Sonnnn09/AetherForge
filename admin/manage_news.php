<?php
include '../includes/koneksi.php';
include '../includes/header.php';

// Hanya admin yang boleh akses
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../pages/dashboard.php");
    exit();
}


// PROSES LOGIKA DELETE 

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_hapus = intval($_GET['id']);
    
    // Eksekusi query delete data berita
    $query_delete = "DELETE FROM news WHERE id = $id_hapus";
    if (mysqli_query($conn, $query_delete)) {
        echo "<script>alert('Data berita berhasil dihapus!'); window.location='manage_news.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus data berita!'); window.location='manage_news.php';</script>";
    }
}

// menangkap parameter kata kunci pencarian judul berita jika ada
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// membuat klausa sql tambahan jika admin sedang mencari judul berita tertentu
$where_clause = "";
if ($search !== '') {
    $where_clause = " WHERE n.judul LIKE '%$search%' ";
}

// konfigurasi pagination data berita
$limit = 10; // jumlah data berita yang tampil per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// hitung total baris data berita sesuai dengan klausa pencarian untuk menentukan total halaman
$total_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM news n" . $where_clause);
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

    /* --- gaya area pencarian terminal --- */
    .search-box-terminal {
        display: flex;
        gap: 8px;
        margin-bottom: 24px;
        max-width: 400px;
    }

    .search-box-terminal .input-flat {
        width: 100%;
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        border-radius: 0px;
        padding: 10px 14px;
        color: var(--text-main);
        font-family: inherit;
        font-size: 0.9rem;
        transition: border-color 0.2s;
    }

    .search-box-terminal .input-flat:focus {
        outline: none;
        border-color: var(--accent-simple);
    }

    .btn-search {
        background-color: transparent;
        color: var(--accent-simple);
        border: 1px solid var(--accent-simple);
        padding: 0 20px;
        font-family: inherit;
        font-size: 0.85rem;
        font-weight: bold;
        cursor: pointer;
        letter-spacing: 1px;
        transition: all 0.2s;
    }

    .btn-search:hover {
        background-color: var(--accent-simple);
        color: #000000;
    }

    .btn-clear-search {
        color: var(--text-muted);
        text-decoration: none;
        font-size: 0.85rem;
        align-self: center;
        margin-left: 8px;
    }

    .btn-clear-search:hover {
        color: var(--accent-delete);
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

    .source-badge {
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        padding: 4px 8px;
        font-size: 0.8rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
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

    .empty-state {
        text-align: center;
        padding: 40px;
        color: var(--text-muted);
        font-style: italic;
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

<h2 class="page-title">MANAGE BERITA (NEWS FEED)</h2>

<div class="panel-flat">
    <h3>Daftar Seluruh Berita Sistem</h3>

    <form method="GET" class="search-box-terminal">
        <input type="text" name="search" class="input-flat" placeholder="Cari judul berita..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn-search">CARI</button>
        <?php if ($search !== ''): ?>
            <a href="manage_news.php" class="btn-clear-search">[ RESET ]</a>
        <?php endif; ?>
    </form>

    <table class="table-clean">
        <thead>
            <tr>
                <th>Saham</th>
                <th>Judul Berita</th>
                <th>Isi Ringkasan</th>
                <th>Sumber</th>
                <th>Tanggal Masuk</th>
                <th>Aksi</th> 
            </tr>
        </thead>
        <tbody>
            <?php
            // query utama dengan menggabungkan filter pencarian, limit, dan offset pagination
            $query = "
                SELECT n.*, s.kode, s.nama_perusahaan 
                FROM news n 
                JOIN stocks s ON n.stock_id = s.id " 
                . $where_clause . " 
                ORDER BY n.tanggal DESC
                LIMIT $limit OFFSET $offset";
            $result = mysqli_query($conn, $query);
            
            while($row = mysqli_fetch_assoc($result)):
            ?>
            <tr>
                <td style="color: var(--accent-simple); font-weight: bold;">[<?= $row['kode'] ?>]</td>
                <td><?= htmlspecialchars($row['judul']) ?></td>
                <td style="color: var(--text-muted);"><?= htmlspecialchars(substr($row['isi'], 0, 80)) ?>...</td>
                <td><span class="source-badge"><?= htmlspecialchars($row['sumber']) ?></span></td>
                <td style="color: #8B949E;"><?= $row['tanggal'] ?></td>
                <td>
                    <a href="manage_news.php?action=delete&id=<?= $row['id'] ?>" 
                       class="btn-delete-link" 
                       onclick="return confirm('Apakah Anda yakin ingin menghapus berita ini?');">
                       [ HAPUS ]
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>

            <?php if (mysqli_num_rows($result) == 0): ?>
            <tr>
                <td colspan="6" class="empty-state">Data berita yang kamu cari tidak ditemukan.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-terminal">
        <?php if ($page > 1): ?>
            <a href="manage_news.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ PREV ]</a>
        <?php endif; ?>

        <span class="pagination-current">PAGE <?= $page ?> OF <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a href="manage_news.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ NEXT ]</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>