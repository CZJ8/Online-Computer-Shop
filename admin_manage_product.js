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
});