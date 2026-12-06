// Menutup dropdown ketika pengguna klik di luar menu.
document.addEventListener('click', function (event) {
    document.querySelectorAll('.nav-dropdown[open]').forEach(function (menu) {
        if (!menu.contains(event.target)) {
            menu.removeAttribute('open');
        }
    });
});

// Menutup seluruh dropdown ketika tombol Escape ditekan.
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('.nav-dropdown[open]').forEach(function (menu) {
            menu.removeAttribute('open');
        });
    }
});
