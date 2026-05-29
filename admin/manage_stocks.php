<?php
include '../includes/koneksi.php';
include '../includes/header.php';

// Hanya admin yang boleh akses
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../pages/dashboard.php");
    exit();
}


// proses menghapus list saham 
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_hapus = intval($_GET['id']);
    
    // Eksekusi query delete murni
    $query_delete = "DELETE FROM stocks WHERE id = $id_hapus";
    if (mysqli_query($conn, $query_delete)) {
        echo "<script>alert('Data saham berhasil dihapus!'); window.location='manage_stocks.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus data saham! Kemungkinan data masih terikat dengan berita/social post.'); window.location='manage_stocks.php';</script>";
    }
}

// Proses menambahkan Saham 
if (isset($_POST['tambah_saham'])) {
    $kode            = mysqli_real_escape_string($conn, $_POST['kode']);
    $nama_perusahaan = mysqli_real_escape_string($conn, $_POST['nama_perusahaan']);
    $sektor          = mysqli_real_escape_string($conn, $_POST['sektor']);
    $market          = mysqli_real_escape_string($conn, $_POST['market']);

    $sql = "INSERT INTO stocks (kode, nama_perusahaan, sektor, market) 
            VALUES ('$kode', '$nama_perusahaan', '$sektor', '$market')";
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Saham berhasil ditambahkan!'); window.location='manage_stocks.php';</script>";
    }
}

// menangkap parameter kata kunci pencarian nama perusahaan jika ada
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// membuat klausa sql tambahan jika admin sedang mencari nama perusahaan tertentu
$where_clause = "";
if ($search !== '') {
    $where_clause = " WHERE nama_perusahaan LIKE '%$search%' ";
}

// konfigurasi pagination data saham
$limit = 10; // jumlah data saham yang tampil per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// hitung total baris data saham sesuai dengan klausa pencarian untuk menentukan total halaman
$total_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM stocks" . $where_clause);
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);
?>

<style>
    /* --- COLOR PALETTE (SEDERHANA) --- */
    :root {
        --bg-main: #0B0F17;
        --bg-panel: #161B22;
        --text-main: #F0F6FC;
        --text-muted: #8B949E;
        --border-clean: #30363D;
        --accent-simple: #4CAF50; 
        --accent-delete: #EF4444; /* Warna merah flat untuk tombol hapus */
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

    /* --- form elements --- */
    .form-group {
        margin-bottom: 16px;
    }

    .input-flat {
        width: 100%;
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        border-radius: 0px;
        padding: 12px 16px;
        color: var(--text-main);
        font-family: inherit;
        font-size: 0.95rem;
        transition: border-color 0.2s;
    }

    .input-flat:focus {
        outline: none;
        border-color: var(--accent-simple);
    }

    select.input-flat {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
    }

    .btn-submit {
        background-color: var(--accent-simple);
        color: #000000; 
        padding: 12px 24px;
        border: none;
        border-radius: 0px;
        font-weight: bold;
        font-family: inherit;
        font-size: 0.95rem;
        cursor: pointer;
        letter-spacing: 1px;
        transition: background-color 0.2s;
    }

    .btn-submit:hover {
        background-color: #43A047;
    }

    /* --- gaya area pencarian terminal --- */
    .search-box-terminal {
        display: flex;
        gap: 8px;
        margin-bottom: 24px;
        max-width: 400px;
    }

    .search-box-terminal .input-flat {
        padding: 10px 14px;
        font-size: 0.9rem;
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

    .market-badge {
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

<h2 class="page-title">MANAGE STOCKS (ASSET REGISTRY)</h2>

<div class="panel-flat">
    <h3>[+] Tambah Instrumen Saham Baru</h3>
    <form method="POST">
        <div class="form-group">
            <input type="text" name="kode" class="input-flat" placeholder="Kode Saham (contoh: NVDA)" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <input type="text" name="nama_perusahaan" class="input-flat" placeholder="Nama Perusahaan" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <input type="text" name="sektor" class="input-flat" placeholder="Sektor Industri (Teknologi, Perbankan, dll)" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <select name="market" class="input-flat" required>
                <option value="Global">Global</option>
                <option value="Indonesia">Indonesia</option>
            </select>
        </div>
        
        <button type="submit" name="tambah_saham" class="btn-submit">TAMBAH SAHAM</button>
    </form>
</div>

<div class="panel-flat">
    <h3>Daftar Seluruh Emiten Saham</h3>

    <form method="GET" class="search-box-terminal">
        <input type="text" name="search" class="input-flat" placeholder="Cari nama perusahaan..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn-search">CARI</button>
        <?php if ($search !== ''): ?>
            <a href="manage_stocks.php" class="btn-clear-search">[ RESET ]</a>
        <?php endif; ?>
    </form>

    <table class="table-clean">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Perusahaan</th>
                <th>Sektor</th>
                <th>Market / Pasar</th>
                <th>Aksi</th> 
            </tr>
        </thead>
        <tbody>
            <?php
            // query data saham dengan menggabungkan filter pencarian, limit, dan offset pagination
            $stocks = mysqli_query($conn, "SELECT * FROM stocks" . $where_clause . " ORDER BY kode LIMIT $limit OFFSET $offset");
            while($s = mysqli_fetch_assoc($stocks)):
            ?>
            <tr>
                <td style="color: var(--accent-simple); font-weight: bold;">[<?= $s['kode'] ?>]</td>
                <td><?= htmlspecialchars($s['nama_perusahaan']) ?></td>
                <td style="color: var(--text-muted);"><?= htmlspecialchars($s['sektor']) ?></td>
                <td><span class="market-badge"><?= $s['market'] ?></span></td>
                <td>
                    <a href="manage_stocks.php?action=delete&id=<?= $s['id'] ?>" 
                       class="btn-delete-link" 
                       onclick="return confirm('Apakah Anda yakin ingin menghapus saham [<?= $s['kode'] ?>]?');">
                       [ HAPUS ]
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>

            <?php if (mysqli_num_rows($stocks) == 0): ?>
            <tr>
                <td colspan="5" class="empty-state">Data saham yang kamu cari tidak ditemukan.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-terminal">
        <?php if ($page > 1): ?>
            <a href="manage_stocks.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ PREV ]</a>
        <?php endif; ?>

        <span class="pagination-current">PAGE <?= $page ?> OF <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a href="manage_stocks.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ NEXT ]</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>