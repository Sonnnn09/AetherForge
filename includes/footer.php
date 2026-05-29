</div>

<!-- footer -->
<footer style="background: #1a1a1a; border-top: 1px solid #333; padding: 20px 0; margin-top: 50px; text-align: center; color: #888; font-size: 14px;">
    <p>&copy; <?= date("Y") ?> AetherForge - Uji Kenaikan Level SIJA</p>
    <p style="margin-top: 8px; font-size: 13px;">
        Built by AetherForge Team 
    </p>
</footer>

<?php
// Deteksi dinamis apakah script dipanggil dari subdirektori (pages/ atau admin/)
$is_subdir = (strpos($_SERVER['SCRIPT_NAME'], '/pages/') !== false || strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false);
$assets_prefix = $is_subdir ? '../assets/' : 'assets/';
?>
<script src="<?= $assets_prefix ?>script.js"></script>
</body>
</html>