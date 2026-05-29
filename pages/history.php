<?php
include '../includes/koneksi.php';
include '../includes/header.php';
?>

<style>
    /* --- page header --- */
    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: 2px;
        margin-bottom: 24px;
        color: #F0F6FC;
        text-transform: uppercase;
    }

    /* --- flat panel --- */
    .panel-flat {
        background-color: #161B22;
        border: 1px solid #30363D;
        padding: 32px;
        margin-bottom: 32px;
        border-radius: 0px;
    }

    .panel-flat h3 {
        font-size: 1.1rem;
        color: #8B949E;
        margin-bottom: 20px;
        letter-spacing: 1px;
        font-weight: normal;
        border-bottom: 1px solid #30363D;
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
        color: #8B949E;
        font-size: 0.85rem;
        font-weight: 700;
        border-bottom: 1px solid #30363D;
        text-transform: uppercase;
    }

    .table-clean td {
        padding: 16px 12px;
        font-size: 0.95rem;
        color: #F0F6FC;
        border-bottom: 1px solid #30363D;
    }

    .table-clean tbody tr:hover {
        background-color: #1c212b;
    }

    /* --- flat badges (no radius) --- */
    .badge-buy {
        background-color: #10B981;
        color: #000000;
        padding: 6px 12px;
        font-weight: bold;
        font-size: 0.85rem;
        letter-spacing: 1px;
    }

    .badge-sell {
        background-color: #EF4444;
        color: #000000; /* Teks hitam pekat agar kontras dengan merah flat */
        padding: 6px 12px;
        font-weight: bold;
        font-size: 0.85rem;
        letter-spacing: 1px;
    }

    .badge-hold {
        background-color: #6B7280;
        color: #000000;
        padding: 6px 12px;
        font-weight: bold;
        font-size: 0.85rem;
        letter-spacing: 1px;
    }

    /* Teks log aktivitas bergaya kode */
    .activity-type {
        color: #10B981;
        font-family: Consolas, 'Courier New', monospace;
    }
</style>

<h2 class="page-title">HISTORY ANALISA & AKTIVITAS</h2>

<div class="panel-flat">
    <h3>[+] Riwayat Analisa War Room</h3>
    <table class="table-clean">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Saham</th>
                <th>User</th>
                <th>Hasil Akhir</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $query = "
                SELECT 
                    al.*,
                    s.kode,
                    s.nama_perusahaan,
                    u.nama AS nama_user
                FROM analysis_logs al
                JOIN stocks s ON al.stock_id = s.id
                JOIN users u ON al.user_id = u.id
                ORDER BY al.tanggal_analisis DESC";
            $result = mysqli_query($conn, $query);

            while($row = mysqli_fetch_assoc($result)):
            ?>
            <tr>
                <td style="color: #8B949E;"><?= $row['tanggal_analisis'] ?></td>
                <td><span style="color: #10B981; font-weight: bold;">[<?= $row['kode'] ?>]</span> - <?= htmlspecialchars($row['nama_perusahaan']) ?></td>
                <td><?= htmlspecialchars($row['nama_user']) ?></td>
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
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="panel-flat">
    <h3>[+] Activity Log (Sistem Monitoring)</h3>
    <table class="table-clean">
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>User Identity</th>
                <th>Aktivitas Log</th>
                <th>Keterangan Data</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $log_query = "
                SELECT 
                    al.*,
                    u.nama AS nama_user
                FROM activity_logs al
                JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC";
            $log_result = mysqli_query($conn, $log_query);

            while($log = mysqli_fetch_assoc($log_result)):
            ?>
            <tr>
                <td style="color: #8B949E;"><?= $log['created_at'] ?></td>
                <td style="font-weight: bold;"><?= htmlspecialchars($log['nama_user']) ?></td>
                <td class="activity-type">>_ <?= $log['activity_type'] ?></td>
                <td><?= htmlspecialchars($log['description']) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>