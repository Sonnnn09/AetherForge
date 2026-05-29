document.addEventListener('DOMContentLoaded', function() {

    // Fade in untuk semua panel
    const panels = document.querySelectorAll('.panel, .analyst-panel');
    panels.forEach((panel, index) => {
        panel.style.opacity = '0';
        panel.style.transform = 'translateY(20px)';
        setTimeout(() => {
            panel.style.transition = 'all 0.4s ease';
            panel.style.opacity = '1';
            panel.style.transform = 'translateY(0)';
        }, 100 * index);
    });

    // Konfirmasi logout
    const logoutLinks = document.querySelectorAll('a[href*="logout"]');
    logoutLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (!confirm('Yakin ingin logout?')) {
                e.preventDefault();
            }
        });
    });

    console.log('%cAetherForge Terminal Ready', 'color: #22c55e; font-family: Consolas');
});

// Fungsi sederhana untuk tombol "Jalankan Analisa" nanti
function jalankanAnalisa() {
    const verdict = document.getElementById('verdict-box');
    if (verdict) {
        verdict.scrollIntoView({ behavior: "smooth" });
    }
}