<?php
include '../includes/koneksi.php';
include '../includes/header.php';

// menangkap parameter kata kunci pencarian nama perusahaan jika ada
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// membuat klausa sql tambahan jika user sedang mencari perusahaan tertentu
$where_clause = "";
if ($search !== '') {
    $where_clause = " WHERE s.nama_perusahaan LIKE '%$search%' ";
}

// konfigurasi pagination data tabel dashboard
$limit = 10; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;
$offset = ($page - 1) * $limit;

// query untuk widget top saham berdasarkan sentimen hasil analisa war room terakurat (menggunakan subquery tanggal terbaru)
$query_widget = "
    SELECT 
        s.kode, 
        s.nama_perusahaan, 
        (SELECT al.hasil_akhir FROM analysis_logs al WHERE al.stock_id = s.id ORDER BY al.tanggal_analisis DESC LIMIT 1) as trend_terbaru 
    FROM stocks s 
    WHERE EXISTS (SELECT 1 FROM analysis_logs al WHERE al.stock_id = s.id)
    ORDER BY (SELECT MAX(al.tanggal_analisis) FROM analysis_logs al WHERE al.stock_id = s.id) DESC 
    LIMIT 6";
$widget_result = mysqli_query($conn, $query_widget);

// query utama tabel dashboard dengan subquery sentimen terakurat (ORDER BY tanggal DESC)
$query_utama = "
    SELECT 
        s.id, s.kode, s.nama_perusahaan, s.sektor, s.market,
        COUNT(DISTINCT n.id) AS jumlah_berita,
        COUNT(DISTINCT sp.id) AS jumlah_post,
        (SELECT sa.sentiment FROM sentiment_analysis sa WHERE sa.ref_id = s.id AND sa.ref_type = 'news' ORDER BY sa.tanggal DESC LIMIT 1) AS sentimen_terbaru
    FROM stocks s
    LEFT JOIN news n ON s.id = n.stock_id
    LEFT JOIN social_posts sp ON s.id = sp.stock_id
    $where_clause
    GROUP BY s.id, s.kode, s.nama_perusahaan, s.sektor, s.market
    ORDER BY s.kode ASC
    LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $query_utama);

// hitung total baris untuk kebutuhan navigasi halaman
$query_total = "SELECT COUNT(*) as total FROM stocks s $where_clause";
$total_data = mysqli_fetch_assoc(mysqli_query($conn, $query_total))['total'];
$total_pages = ceil($total_data / $limit);
?>

<style>
    /* --- color palette & variables --- */
    :root {
        --bg-main: #0B0F17;
        --bg-panel: #161B22;
        --text-main: #F0F6FC;
        --text-muted: #8B949E;
        --border-clean: #30363D;
        --accent-simple: #4CAF50; 
        --accent-buy: #10B981;
        --accent-sell: #EF4444;
        --accent-hold: #6B7280;
    }

    /* --- style dashboard --- */
    .dashboard-header {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 2px;
        margin-bottom: 32px;
        color: var(--text-main);
        text-transform: uppercase;
    }

    /* gaya kotak widget top saham */
    .widget-container {
        display: flex;
        gap: 16px;
        margin-bottom: 32px;
        overflow-x: auto; /* memanjang ke samping jika banyak */
    }

    .widget-box {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 16px;
        min-width: 200px;
        text-align: center;
        border-radius: 0px;
    }

    .widget-box .w-kode {
        font-size: 1.2rem;
        font-weight: bold;
        color: var(--text-main);
        letter-spacing: 1px;
    }

    .widget-box .w-nama {
        font-size: 0.8rem;
        color: var(--text-muted);
        margin: 4px 0 12px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .widget-box .w-trend {
        font-size: 0.9rem;
        font-weight: bold;
        padding: 4px 0;
        border-top: 1px dashed var(--border-clean);
    }

    /* kotak panel flat */
    .panel-flat {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 32px; 
    }

    .panel-flat h3 {
        font-size: 1.1rem;
        color: var(--text-muted);
        margin-bottom: 24px;
        letter-spacing: 1px;
        font-weight: normal;
    }

    /* gaya area pencarian terminal */
    .search-box-terminal {
        display: flex;
        gap: 8px;
        margin-bottom: 24px;
        max-width: 400px;
    }

    .search-box-terminal input {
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

    .search-box-terminal input:focus {
        outline: none;
        border-color: var(--accent-buy);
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

    /* tabel tanpa garis vertikal */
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

    /* warna teks status */
    .status-pos { color: var(--accent-buy); font-weight: bold; }
    .status-neg { color: var(--accent-sell); font-weight: bold; }
    .status-neu { color: var(--accent-hold); font-weight: bold; } 

    /* tombol flat */
    .btn-action {
        display: inline-block;
        background-color: var(--text-main); 
        color: var(--bg-main); 
        padding: 8px 16px;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
        border: none;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .btn-action:hover {
        background-color: var(--accent-buy);
        color: #000000;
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

<h2 class="dashboard-header">DASHBOARD - AETHERFORGE</h2>

<div class="panel-flat" style="margin-bottom: 24px; padding: 24px;">
    <h3 style="margin-bottom: 16px; color: var(--text-main); font-weight: bold;">[ MARKET WATCHLIST : TOP ANALYZED ]</h3>
    <div class="widget-container">
        <?php 
        if ($widget_result && mysqli_num_rows($widget_result) > 0) {
            while($w = mysqli_fetch_assoc($widget_result)): 
                // mengatur pewarnaan tren berdasarkan hasil akhir
                $trend_color = 'var(--accent-hold)';
                $trend_text = 'HOLD';
                if ($w['trend_terbaru'] == 'BUY') { $trend_color = 'var(--accent-buy)'; $trend_text = 'BUY'; }
                if ($w['trend_terbaru'] == 'SELL') { $trend_color = 'var(--accent-sell)'; $trend_text = 'SELL'; }
        ?>
            <div class="widget-box">
                <div class="w-kode">[<?= htmlspecialchars($w['kode']) ?>]</div>
                <div class="w-nama"><?= htmlspecialchars($w['nama_perusahaan']) ?></div>
                <div class="w-trend" style="color: <?= $trend_color ?>;">&gt; <?= $trend_text ?></div>
            </div>
        <?php 
            endwhile; 
        } else {
            echo "<div style='color: var(--text-muted); font-style: italic;'>Belum ada data analisa terbaru di War Room.</div>";
        }
        ?>
    </div>
</div>

<div class="panel-flat">
    <h3>Daftar Saham & Sentimen Terkini</h3>
    
    <form method="GET" class="search-box-terminal">
        <input type="text" name="search" placeholder="Cari nama perusahaan..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn-search">CARI</button>
        <?php if ($search !== ''): ?>
            <a href="dashboard.php" class="btn-clear-search">[ RESET ]</a>
        <?php endif; ?>
    </form>

    <table class="table-clean">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Perusahaan</th>
                <th>Sektor</th>
                <th>Market</th>
                <th>Jumlah Berita</th>
                <th>Jumlah Post</th>
                <th>Sentimen Terbaru</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if ($result && mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)): 
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($row['kode']) ?></strong></td>
                <td><?= htmlspecialchars($row['nama_perusahaan']) ?></td>
                <td style="color: #8B949E;"><?= htmlspecialchars($row['sektor']) ?></td>
                <td><?= htmlspecialchars($row['market']) ?></td>
                <td><?= htmlspecialchars($row['jumlah_berita']) ?></td>
                <td><?= htmlspecialchars($row['jumlah_post']) ?></td>
                <td>
                    <?php 
                        $sent = $row['sentimen_terbaru'] ?? 'NEUTRAL';
                        if ($sent == 'POSITIVE') {
                            echo '<span class="status-pos">POSITIVE</span>';
                        } elseif ($sent == 'NEGATIVE') {
                            echo '<span class="status-neg">NEGATIVE</span>';
                        } else {
                            echo '<span class="status-neu">NEUTRAL</span>';
                        }
                    ?>
                </td>
                <td>
                    <a href="warroom.php?stock_id=<?= htmlspecialchars($row['id']) ?>" class="btn-action">
                        ANALISA
                    </a>
                </td>
            </tr>
            <?php 
                endwhile; 
            } else {
                echo "<tr><td colspan='8' style='text-align:center; padding: 30px; color: var(--text-muted);'>Data perusahaan yang kamu cari tidak ditemukan.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination-terminal">
        <?php if ($page > 1): ?>
            <a href="dashboard.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ PREV ]</a>
        <?php endif; ?>

        <span class="pagination-current">PAGE <?= $page ?> OF <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a href="dashboard.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-link">[ NEXT ]</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>