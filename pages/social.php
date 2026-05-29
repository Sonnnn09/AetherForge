<?php
include '../includes/koneksi.php';
include '../functions/sentiment.php';
include '../functions/log_activity.php';
include '../includes/header.php';

// Proses Tambah Post Sosial Media
if (isset($_POST['tambah_post'])) {
    $stock_id = intval($_POST['stock_id']);
    $isi      = mysqli_real_escape_string($conn, $_POST['isi']);
    $platform = mysqli_real_escape_string($conn, $_POST['platform']);

    $sql = "INSERT INTO social_posts (stock_id, isi, platform) 
            VALUES ('$stock_id', '$isi', '$platform')";
    
    if (mysqli_query($conn, $sql)) {
        // Catat aktivitas
        logActivity($_SESSION['user_id'], 'create_social', 'Menambahkan postingan sosial di ' . $platform);
        
        echo "<script>alert('Postingan sosial berhasil ditambahkan!'); window.location='social.php';</script>";
    }
}

// menangkap parameter kata kunci pencarian data isi postingan jika ada
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// membuat klausa sql tambahan jika user sedang mencari teks postingan tertentu
$where_clause = "";
if ($search !== '') {
    $where_clause = " WHERE sp.isi LIKE '%$search%' ";
}

// konfigurasi pagination data tabel sosial media
$limit = 10; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// query utama untuk mengambil data postingan dengan join, filter pencarian, dan batas limit halaman
$query_table = "
    SELECT sp.*, s.kode, s.nama_perusahaan 
    FROM social_posts sp 
    JOIN stocks s ON sp.stock_id = s.id 
    $where_clause
    ORDER BY sp.tanggal DESC
    LIMIT $limit OFFSET $offset";
$result_table = mysqli_query($conn, $query_table);

// hitung total baris untuk kebutuhan navigasi halaman
$query_total = "SELECT COUNT(*) as total FROM social_posts sp $where_clause";
$total_data = mysqli_fetch_assoc(mysqli_query($conn, $query_total))['total'];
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
        --accent-buy: #10B981;
        --accent-sell: #EF4444;
        --accent-hold: #6B7280;
    }

    /* --- PAGE HEADER --- */
    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 2px;
        margin-bottom: 24px;
        color: var(--text-main);
        text-transform: uppercase;
    }

    /* --- FLAT PANEL --- */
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

    /* --- FORM ELEMENTS --- */
    .form-group {
        margin-bottom: 16px;
    }

    .input-flat {
        width: 100%;
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        border-radius: 0px; /* Sudut kaku */
        padding: 12px 16px;
        color: var(--text-main);
        font-family: inherit;
        font-size: 0.95rem;
        transition: border-color 0.2s;
    }

    .input-flat:focus {
        outline: none;
        border-color: var(--accent-buy); /* Garis hijau saat aktif */
    }

    /* Khusus Dropdown (Select) */
    select.input-flat {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
    }

    textarea.input-flat {
        resize: vertical; /* Cegah ditarik melebar ke samping */
    }

    .btn-submit {
        background-color: var(--accent-buy);
        color: #000000;
        padding: 12px 24px;
        border: none;
        border-radius: 0px;
        font-weight: 700;
        font-family: inherit;
        font-size: 0.95rem;
        cursor: pointer;
        letter-spacing: 1px;
        transition: background-color 0.2s;
    }

    .btn-submit:hover {
        background-color: #0dd694;
    }

    /* gaya area pencarian terminal */
    .search-box-terminal {
        display: flex;
        gap: 8px;
        margin-bottom: 24px;
        max-width: 500px;
    }

    .search-box-terminal input {
        padding: 10px 14px;
        font-size: 0.9rem;
    }

    .btn-search {
        background-color: transparent;
        color: var(--accent-buy);
        border: 1px solid var(--accent-buy);
        padding: 0 20px;
        font-family: inherit;
        font-size: 0.85rem;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-search:hover {
        background-color: var(--accent-buy);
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
        color: var(--accent-sell);
    }

    /* --- CLEAN TABLE --- */
    .table-clean {
        width: 100%;
        border-collapse: collapse;
    }

    .table-clean th {
        text-align: left;
        padding: 16px 12px;
        color: var(--text-muted);
        font-size: 0.85rem;
        font-weight: 700;
        border-bottom: 1px solid var(--border-clean);
        text-transform: uppercase;
    }

    .table-clean td {
        padding: 16px 12px;
        font-size: 0.95rem;
        color: var(--text-main);
        border-bottom: 1px solid var(--border-clean);
    }

    /* Highlight baris saat disorot */
    .table-clean tbody tr:hover {
        background-color: #1c212b;
    }

    /* Badge Platform bergaya Log Konsol */
    .platform-badge {
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        padding: 4px 8px;
        font-size: 0.8rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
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
        color: var(--accent-buy);
        text-decoration: none;
        padding: 6px 12px;
        border: 1px solid var(--border-clean);
        font-size: 0.85rem;
        font-weight: bold;
    }

    .pagination-link:hover {
        background-color: #1C212B;
    }

    .pagination-current {
        color: var(--text-main);
        font-size: 0.85rem;
        padding: 6px 12px;
    }
</style>

<h2 class="page-title">KELOLA SOCIAL MEDIA</h2>

<div class="panel-flat">
    <h3>[+] Tambah Postingan Sosial Media Baru</h3>
    <form method="POST">
        <div class="form-group">
            <select name="stock_id" class="input-flat" required>
                <option value="">-- PILIH EMITEN SAHAM --</option>
                <?php
                $stocks = mysqli_query($conn, "SELECT * FROM stocks ORDER BY kode");
                while($s = mysqli_fetch_assoc($stocks)):
                ?>
                    <option value="<?= $s['id'] ?>">
                        [<?= $s['kode'] ?>] - <?= $s['nama_perusahaan'] ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <select name="platform" class="input-flat" required>
                <option value="Twitter">Twitter / X</option>
                <option value="Instagram">Instagram</option>
                <option value="TikTok">TikTok</option>
                <option value="Facebook">Facebook</option>
            </select>
        </div>
        
        <div class="form-group">
            <textarea name="isi" rows="5" class="input-flat" placeholder="ISI POSTINGAN OPINI PUBLIK..." required></textarea>
        </div>
        
        <button type="submit" name="tambah_post" class="btn-submit">TAMBAH POST</button>
    </form>
</div>

<div class="panel-flat">
    <h3>Daftar Postingan Opini Publik</h3>

    <form method="GET" class="search-box-terminal">
        <input type="text" name="search" class="input-flat" placeholder="Cari isi teks postingan..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn-search">CARI</button>
        <?php if ($search !== ''): ?>
            <a href="social.php" class="btn-clear-search">[ RESET ]</a>
        <?php endif; ?>
    </form>

    <table class="table-clean">
        <thead>
            <tr>
                <th>Saham</th>
                <th>Platform</th>
                <th>Isi Post</th>
                <th>Tanggal Masuk</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // looping baris tabel dari hasil query dengan batas pagination
            if (mysqli_num_rows($result_table) > 0) {
                while($row = mysqli_fetch_assoc($result_table)): 
            ?>
            <tr>
                <td style="color: var(--accent-buy); font-weight: bold;">[<?= $row['kode'] ?>]</td>
                <td><span class="platform-badge"><?= $row['platform'] ?></span></td>
                <td><?= htmlspecialchars(substr($row['isi'], 0, 100)) ?>...</td>
                <td style="color: var(--text-muted);"><?= $row['tanggal'] ?></td>
            </tr>
            <?php 
                endwhile; 
            } else {
                echo "<tr><td colspan='4' style='text-align:center; padding: 30px; color: var(--text-muted);'>Data postingan yang kamu cari tidak ditemukan.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-terminal">
        <?php if ($page > 1): ?>
            <a href="social.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ PREV ]</a>
        <?php endif; ?>

        <span class="pagination-current">PAGE <?= $page ?> OF <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a href="social.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ NEXT ]</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>