<?php
include '../includes/koneksi.php';
include '../functions/sentiment.php';
include '../functions/log_activity.php';     
include '../includes/header.php';

// Proses Tambah Berita
if (isset($_POST['tambah_berita'])) {
    $stock_id = intval($_POST['stock_id']);
    $judul    = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi      = mysqli_real_escape_string($conn, $_POST['isi']);
    $sumber   = mysqli_real_escape_string($conn, $_POST['sumber']);

    $sql = "INSERT INTO news (stock_id, judul, isi, sumber) 
            VALUES ('$stock_id', '$judul', '$isi', '$sumber')";
    
    if (mysqli_query($conn, $sql)) {
        // Catat aktivitas
        logActivity($_SESSION['user_id'], 'create_news', 'Menambahkan berita baru: ' . $judul);
        
        echo "<script>alert('Berita berhasil ditambahkan!'); window.location='news.php';</script>";
    }
}

// menangkap parameter kata kunci pencarian judul berita jika ada
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// membuat klausa sql tambahan jika user sedang mencari berita tertentu
$where_clause = "";
if ($search !== '') {
    $where_clause = " WHERE n.judul LIKE '%$search%' ";
}

// konfigurasi pagination data tabel berita
$limit = 10; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// query khusus untuk ticker animasi di atas (tanpa pagination agar efeknya selalu penuh dan berganti)
$query_ticker = "
    SELECT n.*, s.kode, s.nama_perusahaan 
    FROM news n 
    JOIN stocks s ON n.stock_id = s.id 
    ORDER BY n.tanggal DESC 
    LIMIT 20";
$result_ticker = mysqli_query($conn, $query_ticker);

// query utama untuk tabel di bawah (dengan filter pencarian dan batas pagination)
$query_table = "
    SELECT n.*, s.kode, s.nama_perusahaan 
    FROM news n 
    JOIN stocks s ON n.stock_id = s.id 
    $where_clause
    ORDER BY n.tanggal DESC
    LIMIT $limit OFFSET $offset";
$result_table = mysqli_query($conn, $query_table);

// hitung total baris untuk kebutuhan navigasi halaman
$query_total = "SELECT COUNT(*) as total FROM news n $where_clause";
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

    /* --- running text (ticker) --- */
    .ticker-wrap {
        width: 100%;
        overflow: hidden;
        background-color: var(--bg-main);
        border-bottom: 1px solid var(--border-clean);
        border-top: 1px solid var(--border-clean);
        padding: 10px 0;
        margin-bottom: 40px;
    }

    .ticker {
        display: inline-block;
        white-space: nowrap;
        padding-right: 100%;
        /* Atur durasi '60s' menjadi lebih kecil jika ingin teks bergerak lebih cepat */
        animation: ticker-move 60s linear infinite; 
    }

    .ticker-item {
        display: inline-block;
        padding: 0 2.5rem;
        font-size: 0.85rem;
        color: var(--text-muted);
        border-right: 1px solid var(--border-clean);
    }

    .ticker-item strong {
        color: var(--text-main);
        letter-spacing: 1px;
    }

    .signal-buy { color: var(--accent-buy); font-weight: bold; }
    .signal-sell { color: var(--accent-sell); font-weight: bold; }
    .signal-hold { color: var(--accent-hold); font-weight: bold; }

    @keyframes ticker-move {
        0%   { transform: translate3d(0, 0, 0); }
        100% { transform: translate3d(-100%, 0, 0); }
    }

    /* --- page header --- */
    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 2px;
        margin-bottom: 24px;
        color: var(--text-main);
    }

    /* --- flat panel styles --- */
    .panel-flat {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 32px;
        margin-bottom: 32px;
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

    /* --- elements untuk form --- */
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
        border-color: var(--accent-buy);
    }

    /* Khusus untuk elemen Select (Dropdown) */
    select.input-flat {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
    }

    textarea.input-flat {
        resize: vertical; /* Hanya bisa ditarik ke bawah */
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

    /* --- table styles --- */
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

    .table-clean tbody tr:hover {
        background-color: #1c212b;
    }

    .source-badge {
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        padding: 4px 8px;
        font-size: 0.8rem;
        color: var(--text-muted);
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

<div class="ticker-wrap">
    <div class="ticker">
        <?php 
        // looping pertama untuk membuat ticker animasi berjalan di atas
        while($row = mysqli_fetch_assoc($result_ticker)) {
            // mengsimulasikan teks signal secara acak
            // untuk efek visual terminal (aesthetic)
            $signals = ['<span class="signal-buy">BUY</span>', '<span class="signal-sell">SELL</span>', '<span class="signal-hold">HOLD</span>'];
            $rand_signal = $signals[array_rand($signals)];
            
            echo "<div class='ticker-item'>";
            echo "<strong>[" . $row['kode'] . "]</strong> SIGNAL: " . $rand_signal . " | NEWS: " . htmlspecialchars($row['judul']);
            echo "</div>";
        }
        ?>
    </div>
</div>

<h2 class="page-title">KELOLA BERITA</h2>

<div class="panel-flat">
    <h3>[+] Tambah Berita Baru</h3>
    <form method="POST">
        <div class="form-group">
            <select name="stock_id" class="input-flat" required>
                <option value="">-- PILIH EMITEN SAHAM --</option>
                <?php
                $stocks = mysqli_query($conn, "SELECT * FROM stocks ORDER BY kode");
                while($s = mysqli_fetch_assoc($stocks)):
                ?>
                    <option value="<?= $s['id'] ?>">[<?= $s['kode'] ?>] - <?= $s['nama_perusahaan'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <input type="text" name="judul" class="input-flat" placeholder="JUDUL BERITA" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <textarea name="isi" rows="4" class="input-flat" placeholder="ISI RINGKASAN BERITA" required></textarea>
        </div>
        
        <div class="form-group">
            <input type="text" name="sumber" class="input-flat" placeholder="SUMBER (CNBC, Bloomberg, dll)" autocomplete="off">
        </div>
        
        <button type="submit" name="tambah_berita" class="btn-submit">SUBMIT BERITA</button>
    </form>
</div>

<div class="panel-flat">
    <h3>Daftar Berita Terkini</h3>
    
    <form method="GET" class="search-box-terminal">
        <input type="text" name="search" class="input-flat" placeholder="Cari judul berita..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn-search">CARI</button>
        <?php if ($search !== ''): ?>
            <a href="news.php" class="btn-clear-search">[ RESET ]</a>
        <?php endif; ?>
    </form>

    <table class="table-clean">
        <thead>
            <tr>
                <th>Saham</th>
                <th>Judul Berita</th>
                <th>Sumber</th>
                <th>Tanggal Masuk</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // looping kedua untuk menampilkan data tabel dengan aturan limit
            if (mysqli_num_rows($result_table) > 0) {
                while($row = mysqli_fetch_assoc($result_table)): 
            ?>
            <tr>
                <td style="color: var(--accent-buy); font-weight: bold;">[<?= $row['kode'] ?>]</td>
                <td><?= htmlspecialchars($row['judul']) ?></td>
                <td><span class="source-badge"><?= htmlspecialchars($row['sumber']) ?></span></td>
                <td style="color: var(--text-muted);"><?= $row['tanggal'] ?></td>
            </tr>
            <?php 
                endwhile; 
            } else {
                echo "<tr><td colspan='4' style='text-align:center; padding: 30px; color: var(--text-muted);'>Data berita yang kamu cari tidak ditemukan.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-terminal">
        <?php if ($page > 1): ?>
            <a href="news.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ PREV ]</a>
        <?php endif; ?>

        <span class="pagination-current">PAGE <?= $page ?> OF <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a href="news.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ NEXT ]</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>