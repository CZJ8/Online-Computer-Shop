document.addEventListener('DOMContentLoaded', function () {
    const profileWrapper = document.querySelector('.profile-wrapper');
    const profileDropdown = document.querySelector('.profile-dropdown');

    profileWrapper.addEventListener('click', function (event) {
        profileDropdown.classList.toggle('show');
        event.stopPropagation();
    });

    window.addEventListener('click', function (event) {
        if (!profileWrapper.contains(event.target)) {
            profileDropdown.classList.remove('show');
        }
    });

    const togglePasswords = document.querySelectorAll('.toggle-password');

    togglePasswords.forEach(function (icon) {
        icon.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);

            if (input.type === 'password') {
                input.type = 'text';
                this.classList.remove('bi-eye-slash');
                this.classList.add('bi-eye');
                this.style.color = 'var(--primary-cyan)';
            } else {
                input.type = 'password';
                this.classList.remove('bi-eye');
                this.classList.add('bi-eye-slash');
                this.style.color = '#64748b';
            }
        });
    });
});