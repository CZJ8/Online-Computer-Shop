document.addEventListener('DOMContentLoaded', function () {
    const profileWrapper = document.querySelector('.profile-wrapper');
    const profileDropdown = document.querySelector('.profile-dropdown');

    if (profileWrapper && profileDropdown) {
        profileWrapper.addEventListener('click', function (event) {
            profileDropdown.classList.toggle('show');
            event.stopPropagation();
        });

        window.addEventListener('click', function (event) {
            if (!profileWrapper.contains(event.target)) {
                profileDropdown.classList.remove('show');
            }
        });
    }

    const toggleBtns = document.querySelectorAll('.toggle-password');
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
                this.style.color = 'var(--warning-yellow)';
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
                this.style.color = '#64748b';
            }
        });
    });
});