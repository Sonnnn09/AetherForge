<?php
// index.php - Landing Page
include 'includes/koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AetherForge - Terminal Analisa Berita Saham</title>
    
    <style>
        /* --- design system variables --- */
        :root {
            --bg-main: #0B0F17;       /* Hitam terminal */
            --bg-panel: #161B22;      /* Hitam keabu-abuan untuk panel */
            --text-main: #F0F6FC;     /* Putih pudar */
            --text-muted: #8B949E;    /* Abu-abu teks */
            --border-clean: #30363D;   /* Garis tipis */
            --accent-green: #10B981;  /* Hijau terminal */
        }

        /* --- global styles --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-main);
            color: var(--text-main);
            font-family: Consolas, 'Courier New', Courier, monospace;
            line-height: 1.6;
        }

        /* --- hero section --- */
        .hero-section {
            text-align: center;
            padding: 160px 20px; /* Jarak vertikal (negative space) */
            border-bottom: 1px solid var(--border-clean);
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 700;
            letter-spacing: 4px;
            margin-bottom: 16px;
            color: var(--text-main);
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: var(--text-muted);
            max-width: 700px;
            margin: 0 auto 48px;
            line-height: 1.8;
        }

        .btn-terminal {
            display: inline-block;
            padding: 16px 48px;
            background-color: var(--accent-green);
            color: #000000;
            font-size: 1.1rem;
            font-weight: bold;
            text-decoration: none;
            border: none;
            border-radius: 0px; /* Kotak tajam */
            letter-spacing: 1px;
            transition: background-color 0.2s ease;
        }

        .btn-terminal:hover {
            background-color: #0dd694;
        }

        /* --- content section --- */
        .container-landing {
            max-width: 1100px;
            margin: 0 auto;
            padding: 80px 20px;
        }

        .about-panel {
            background-color: var(--bg-panel);
            border: 1px solid var(--border-clean);
            padding: 40px;
            text-align: center;
            margin-bottom: 64px;
        }

        .about-panel h3 {
            font-size: 1.5rem;
            margin-bottom: 16px;
            letter-spacing: 1px;
        }

        .about-panel p {
            font-size: 1.05rem;
            color: var(--text-muted);
            line-height: 1.8;
            max-width: 850px;
            margin: 0 auto;
        }

        /* --- pillars grid 3 kolom --- */
        .pillars-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .pillar-card {
            background-color: var(--bg-panel);
            border: 1px solid var(--border-clean);
            padding: 32px 24px;
            border-radius: 0px;
        }

        .pillar-card h3 {
            font-size: 1.1rem;
            margin-bottom: 16px;
            color: var(--accent-green); /* warna hijau untuk judul */
            border-bottom: 1px solid var(--border-clean);
            padding-bottom: 12px;
            letter-spacing: 1px;
        }

        .pillar-card p {
            font-size: 0.95rem;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* Responsive Layout untuk HP */
        @media (max-width: 768px) {
            .pillars-grid {
                grid-template-columns: 1fr;
            }
            .hero-title {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>

    <div class="hero-section">
        <h1 class="hero-title">AETHERFORGE</h1>
        <p class="hero-subtitle">
            Platform Analisa Sentimen Berita & Sosial Media Saham<br>
            dengan vibes seperti Terminal Profesional
        </p>
        <a href="pages/login.php" class="btn-terminal">MASUK KE TERMINAL</a>
    </div>

    <div class="container-landing">
        <div class="about-panel">
            <h3>Apa itu AetherForge?</h3>
            <p>
                AetherForge adalah web aplikasi berbasis PHP yang membantu investor retail dan trader pemula 
                menganalisa sentimen pasar saham dari berita dan postingan sosial media secara cepat dan terstruktur.
            </p>
        </div>

        <div class="pillars-grid">
            <div class="pillar-card">
                <h3>[ ANALISA BERITA ]</h3>
                <p>Input berita dari berbagai sumber and dapatkan sentimen pasar secara otomatis.</p>
            </div>
            <div class="pillar-card">
                <h3>[ SOCIAL MEDIA ]</h3>
                <p>Ambil cuplikan opini publik dari Twitter, Instagram, TikTok, Facebook, dll.</p>
            </div>
            <div class="pillar-card">
                <h3>[ WAR ROOM ]</h3>
                <p>Eksekusi komparasi 4 panel analis untuk mendapatkan Final Verdict (BUY / SELL / HOLD).</p>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
