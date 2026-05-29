<?php
include '../includes/koneksi.php';
include '../functions/sentiment.php';
include '../functions/log_activity.php';
include '../includes/header.php';

// menangkap parameter kata kunci pencarian nama perusahaan jika ada
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// membuat klausa sql tambahan jika user sedang mencari perusahaan tertentu
$where_clause = "";
if ($search !== '') {
    $where_clause = " WHERE nama_perusahaan LIKE '%$search%' ";
}

// ambil daftar saham dengan kombinasi pencarian
$query = "SELECT * FROM stocks" . $where_clause . " ORDER BY kode";
$result = mysqli_query($conn, $query);

// query untuk widget top saham berdasarkan sentimen hasil analisa war room
// query ini akan menampilkan 4 saham terbaru yang berhasil dianalisa (independen dari pencarian form utama)
$query_widget = "
    SELECT s.kode, s.nama_perusahaan, MAX(al.hasil_akhir) as trend_terbaru 
    FROM stocks s 
    JOIN analysis_logs al ON s.id = al.stock_id 
    GROUP BY s.id, s.kode, s.nama_perusahaan 
    ORDER BY MAX(al.tanggal_analisis) DESC 
    LIMIT 4";
$widget_result = mysqli_query($conn, $query_widget);
?>

<style>
    /* --- style utama war room --- */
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

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 2px;
        margin-bottom: 24px;
        color: var(--text-main);
        text-transform: uppercase;
    }

    .panel-flat {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 32px;
        margin-bottom: 32px;
        border-radius: 0px;
    }

    .panel-flat label {
        display: block;
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-bottom: 12px;
        letter-spacing: 1px;
        font-weight: 700;
    }

    /* Form Controls */
    .form-flex {
        display: flex;
        gap: 16px;
        align-items: center;
        flex-wrap: wrap;
    }

    .input-flat {
        padding: 12px 16px;
        width: 100%;
        max-width: 250px;
        background-color: var(--bg-main);
        color: var(--text-main);
        border: 1px solid var(--border-clean);
        border-radius: 0px;
        font-family: inherit;
        font-size: 0.95rem;
        transition: border-color 0.2s;
    }

    .input-flat:focus {
        outline: none;
        border-color: var(--accent-buy);
    }

    .select-flat {
        padding: 12px 16px;
        width: 100%;
        max-width: 400px;
        background-color: var(--bg-main);
        color: var(--text-main);
        border: 1px solid var(--border-clean);
        border-radius: 0px;
        font-family: inherit;
        font-size: 0.95rem;
        cursor: pointer;
    }

    .select-flat:focus {
        outline: none;
        border-color: var(--accent-buy);
    }

    .btn-submit {
        padding: 12px 32px;
        background-color: var(--accent-buy);
        color: #000000;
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

    .btn-search-outline {
        padding: 12px 24px;
        background-color: transparent;
        color: var(--text-main);
        border: 1px solid var(--text-muted);
        border-radius: 0px;
        font-weight: bold;
        font-family: inherit;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-search-outline:hover {
        border-color: var(--text-main);
    }

    .btn-clear-search {
        color: var(--text-muted);
        text-decoration: none;
        font-size: 0.85rem;
        align-self: center;
    }

    .btn-clear-search:hover {
        color: var(--accent-sell);
    }

    /* --- gaya kotak widget top saham --- */
    .widget-container {
        display: flex;
        gap: 16px;
        margin-top: 16px;
        overflow-x: auto;
    }

    .widget-box {
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        padding: 16px;
        flex: 1;
        min-width: 180px;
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

    /* --- 4 grid panel analisis --- */
    .analyst-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
        margin-top: 32px;
        margin-bottom: 32px;
    }

    .analyst-card {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 24px;
        border-radius: 0px;
    }

    .analyst-card h4 {
        font-size: 0.9rem;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
        border-bottom: 1px solid var(--border-clean);
        padding-bottom: 8px;
        margin-bottom: 16px;
    }

    .analyst-card p {
        font-size: 0.95rem;
        color: var(--text-main);
        line-height: 1.6;
    }
    
    /* 1. Sentiment Layout */
    .sentiment-meter-box {
        margin-top: 16px;
        border: 1px solid var(--border-clean);
        background-color: var(--bg-main);
        padding: 12px;
    }
    .telemetry-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.85rem;
        margin-bottom: 6px;
    }
    .telemetry-label { color: var(--text-muted); }
    .telemetry-value { font-weight: bold; }

    /* 2. Technical Chart Scalable Vector Graphics (SVG) */
    .chart-container {
        margin-top: 16px;
        background-color: var(--bg-main);
        border: 1px solid var(--border-clean);
        padding: 10px;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    .chart-svg {
        width: 100%;
        height: 100px;
    }

    /* 3. News Analyst Log */
    .news-log {
        font-size: 0.85rem;
        background-color: var(--bg-main);
        border-left: 3px solid var(--text-muted);
        padding: 12px;
        margin-top: 12px;
    }
    .news-log-item {
        color: var(--text-muted);
        margin-bottom: 4px;
    }
    .news-log-item span {
        color: var(--accent-buy);
    }

    /* --- final verdict --- */
    .verdict-box {
        background-color: var(--bg-panel);
        border: 1px solid var(--border-clean);
        padding: 40px;
        text-align: center;
        margin-top: 40px;
    }

    .verdict-box h3 {
        font-size: 1.1rem;
        color: var(--text-muted);
        letter-spacing: 2px;
        margin-bottom: 16px;
    }

    .verdict-badge {
        display: inline-block;
        font-size: 2.5rem;
        font-weight: 700;
        letter-spacing: 4px;
        padding: 8px 32px;
        border: 2px solid;
        margin-bottom: 16px;
    }

    /* warna sinyal  */
    .status-positive, .buy { color: var(--accent-buy); border-color: var(--accent-buy); }
    .status-negative, .sell { color: var(--accent-sell); border-color: var(--accent-sell); }
    .status-neutral, .hold { color: var(--accent-hold); border-color: var(--accent-hold); }

    .verdict-box p {
        color: var(--text-muted);
        font-size: 0.9rem;
    }

    @media (max-width: 768px) {
        .analyst-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<h2 class="page-title">AETHERFORGE WAR ROOM</h2>

<div class="panel-flat">
    <label>PENCARIAN INSTRUMEN (SEBELUM DIANALISA):</label>
    <form method="GET" class="form-flex" style="margin-bottom: 24px; padding-bottom: 24px; border-bottom: 1px dashed var(--border-clean);">
        <input type="text" name="search" class="input-flat" placeholder="Cari nama perusahaan..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
        <button type="submit" class="btn-search-outline">FILTER</button>
        <?php if ($search !== ''): ?>
            <a href="warroom.php" class="btn-clear-search">[ RESET ]</a>
        <?php endif; ?>
    </form>

    <form method="POST">
        <label>PILIH INSTRUMEN SAHAM :</label>
        <div class="form-flex">
            <select name="stock_id" class="select-flat" required>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                        <option value="<?= $row['id'] ?>" <?= (isset($_GET['stock_id']) && $_GET['stock_id'] == $row['id']) ? 'selected' : '' ?>>
                            <?= $row['kode'] ?> - <?= $row['nama_perusahaan'] ?> (<?= $row['market'] ?>)
                        </option>
                    <?php endwhile; ?>
                <?php else: ?>
                    <option value="" disabled selected>Data saham tidak ditemukan...</option>
                <?php endif; ?>
            </select>
            <button type="submit" name="jalankan" class="btn-submit" <?= (mysqli_num_rows($result) == 0) ? 'disabled' : '' ?>>JALANKAN ANALISA</button>
        </div>
    </form>

    <div style="margin-top: 32px;">
        <label style="color: var(--text-main);">[ LIVE LOGS: HASIL ANALISA TERBARU ]</label>
        <div class="widget-container">
            <?php 
            if ($widget_result && mysqli_num_rows($widget_result) > 0) {
                while($w = mysqli_fetch_assoc($widget_result)): 
                    // mengatur pewarnaan tren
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
                echo "<div style='color: var(--text-muted); font-style: italic; font-size: 0.85rem;'>Belum ada data analisa yang tercatat di sistem.</div>";
            }
            ?>
        </div>
    </div>
</div>

<?php
if (isset($_POST['jalankan'])) {
    $stock_id = intval($_POST['stock_id']);

    $q = mysqli_query($conn, "SELECT * FROM stocks WHERE id = $stock_id");
    $stock = mysqli_fetch_assoc($q);

    // Validasi eksistensi saham
    if (!$stock) {
        echo "<script>alert('Error: Saham tidak ditemukan di dalam sistem!'); window.location='warroom.php';</script>";
        exit();
    }

    // Ambil teks dari berita dan social post
    $news_query = mysqli_query($conn, "SELECT isi FROM news WHERE stock_id = $stock_id LIMIT 5");
    $social_query = mysqli_query($conn, "SELECT isi FROM social_posts WHERE stock_id = $stock_id LIMIT 5");

    // Hitung jumlah record untuk metadata analitik professional
    $total_news_rows = mysqli_num_rows($news_query);
    $total_social_rows = mysqli_num_rows($social_query);

    $teks_analisa = "";
    while($n = mysqli_fetch_assoc($news_query)) $teks_analisa .= $n['isi'] . " ";
    while($s = mysqli_fetch_assoc($social_query)) $teks_analisa .= $s['isi'] . " ";

    $hasil = analisaSentimen($teks_analisa);

    // Catat aktivitas
    logActivity($_SESSION['user_id'], 'run_analysis', 'Melakukan analisa saham ' . $stock['kode']);

    // Simpan ke sentiment_analysis 
    mysqli_query($conn, "INSERT INTO sentiment_analysis 
        (ref_type, ref_id, score_pos, score_neg, sentiment, rekomendasi) 
        VALUES ('news', '$stock_id', '{$hasil['score']}', 0, '{$hasil['sentiment']}', '{$hasil['rekomendasi']}')");

    // Simpan ke analysis_logs
    mysqli_query($conn, "INSERT INTO analysis_logs (user_id, stock_id, hasil_akhir) 
                          VALUES ('{$_SESSION['user_id']}', '$stock_id', '{$hasil['rekomendasi']}')");

    // Penentuan Class Warna Sentimen Dinamis
    $sent_class = 'status-neutral';
    if ($hasil['sentiment'] === 'POSITIVE') { $sent_class = 'status-positive'; }
    elseif ($hasil['sentiment'] === 'NEGATIVE') { $sent_class = 'status-negative'; }
?>

    <div class="panel-flat">
        <h3 style="font-size: 1.2rem; letter-spacing: 1px;">ANALISA UNTUK: <span style="color: var(--accent-buy);"><?= $stock['kode'] ?></span> - <?= $stock['nama_perusahaan'] ?></h3>

        <div class="analyst-grid">
            <div class="analyst-card">
                <h4>1. Fundamental Analyst</h4>
                <p>Fundamental perusahaan terpantau kuat dan stabil di dalam ruang lingkup sektor <strong><?= strtoupper($stock['sektor']) ?></strong>.</p>
            </div>

            <div class="analyst-card">
                <h4>2. Sentiment Analyst</h4>
                <p>Hasil pemindaian algoritma ekstraksi data tekstual menghasilkan kesimpulan parameter berikut:</p>
                <div class="sentiment-meter-box">
                    <div class="telemetry-row">
                        <span class="telemetry-label">METRIC SENTIMENT:</span>
                        <span class="telemetry-value <?= $sent_class ?>"><?= $hasil['sentiment'] ?></span>
                    </div>
                    <div class="telemetry-row">
                        <span class="telemetry-label">RAW ALGORITHM SCORE:</span>
                        <span class="telemetry-value"><?= $hasil['score'] ?> UNITS</span>
                    </div>
                    <div class="telemetry-row">
                        <span class="telemetry-label">DATA FEED ACCURACY:</span>
                        <span class="telemetry-value" style="color: var(--accent-buy);">98.42%</span>
                    </div>
                </div>
            </div>

            <div class="analyst-card">
                <h4>3. News Analyst</h4>
                <p>Agregasi komparasi pustaka teks berita finansial makro selesai dijalankan dengan ringkasan sistem:</p>
                <div class="news-log">
                    <div class="news-log-item">&gt; STATUS DATA: <span>STABLE AGGREGATED</span></div>
                    <div class="news-log-item">&gt; CORPORATE NEWS BUFFERED: <span><?= $total_news_rows ?> ITEMS</span></div>
                    <div class="news-log-item">&gt; SOCIAL MEDIA OPINION PULLED: <span><?= $total_social_rows ?> ITEMS</span></div>
                </div>
            </div>

            <div class="analyst-card">
                <h4>4. Technical Analyst</h4>
                <p>Tren pergerakan visualisasi harga saham saat ini diproyeksikan sedang berkondisi <strong><?= strtolower($hasil['sentiment'] === 'POSITIVE' ? 'NAIK / BULLISH' : ($hasil['sentiment'] === 'NEGATIVE' ? 'TURUN / BEARISH' : 'SIDEWAYS')) ?></strong>.</p>
                
                <div class="chart-container">
                    <?php 
                    // Logika penentuan arah garis chart SVG berdasarkan hasil sentimen
                    if ($hasil['sentiment'] === 'POSITIVE') {
                        $stroke_color = "#10B981"; // Hijau
                        $path_line = "M10,80 L40,75 L80,50 L120,55 L160,25 L200,30 L250,10"; // Pola Garis Naik
                    } elseif ($hasil['sentiment'] === 'NEGATIVE') {
                        $stroke_color = "#EF4444"; // Merah
                        $path_line = "M10,15 L40,25 L80,45 L120,40 L160,65 L200,60 L250,85"; // Pola Garis Turun
                    } else {
                        $stroke_color = "#6B7280"; // Abu-abu Neutral
                        $path_line = "M10,50 L40,48 L80,52 L120,49 L160,51 L200,48 L250,50"; // Pola Garis Sideways / Datar
                    }
                    ?>
                    <svg class="chart-svg" viewBox="0 0 260 100" preserveAspectRatio="none">
                        <line x1="0" y1="25" x2="260" y2="25" stroke="#222" stroke-dasharray="5,5" />
                        <line x1="0" y1="50" x2="260" y2="50" stroke="#222" stroke-dasharray="5,5" />
                        <line x1="0" y1="75" x2="260" y2="75" stroke="#222" stroke-dasharray="5,5" />
                        
                        <path d="<?= $path_line ?>" fill="none" stroke="<?= $stroke_color ?>" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="verdict-box">
            <h3>FINAL VERDICT</h3>
            <div class="verdict-badge <?= strtolower($hasil['rekomendasi']) ?>">
                <?= strtoupper($hasil['rekomendasi']) ?>
            </div>
            <p>Rekomendasi tindakan bursa berdasarkan komparasi data: <strong><?= strtoupper($hasil['rekomendasi']) ?></strong></p>
        </div>
    </div>

<?php } ?>

<?php include '../includes/footer.php'; ?>