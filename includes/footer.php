        </main><!-- /page-content -->
    </div><!-- /main-content -->
</div><!-- /app-wrapper -->

<script>
// ========== FEATHER ICONS ==========
feather.replace();

// ========== SIDEBAR MOBILE ==========
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('open');
    overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.remove('open');
    overlay.style.display = 'none';
}

// ========== THEME SWITCHER ==========
function switchTheme(slug) {
    fetch('<?= BASE_URL ?>/api/theme.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ theme: slug })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

// ========== FECHAR FLASH ==========
document.querySelectorAll('.flash').forEach(el => {
    el.style.cursor = 'pointer';
    el.onclick = () => el.remove();
    setTimeout(() => { if(el.parentNode) el.style.opacity='0'; el.style.transition='opacity .5s'; setTimeout(()=>el.remove(),500); }, 5000);
});
</script>

<script src="<?= ASSETS_URL ?>/js/global.js"></script>
<?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
