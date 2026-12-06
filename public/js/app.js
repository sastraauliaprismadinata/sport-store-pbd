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

// Mengisi form Login ketika akun demo dipilih.
document.addEventListener('DOMContentLoaded', function () {
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');

    document.querySelectorAll('.demo-account').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!usernameInput || !passwordInput) return;

            usernameInput.value = button.dataset.demoUsername;
            passwordInput.value = button.dataset.demoPassword;

            // Menandai role yang sedang dipilih.
            document.querySelectorAll('.demo-account').forEach(function (item) {
                item.classList.remove('selected');
            });

            button.classList.add('selected');
        });
    });
});
