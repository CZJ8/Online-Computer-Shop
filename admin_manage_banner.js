const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('file-input');
const fileNameDisplay = document.getElementById('file-name-display');

dropZone.addEventListener('click', () => fileInput.click());

fileInput.addEventListener('change', function () {
    if (this.files && this.files.length > 0) {
        fileNameDisplay.innerHTML = `<i class="bi bi-check-circle-fill" style="color: var(--success-green);"></i> Selected: <strong style="color: white;">${this.files[0].name}</strong>`;
        dropZone.style.borderColor = 'var(--success-green)';
    } else {
        fileNameDisplay.innerHTML = `Drag & Drop your banner image here, or <span style="color: var(--primary-cyan); text-decoration: underline;">Browse</span>`;
        dropZone.style.borderColor = '#475569';
    }
});

dropZone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropZone.classList.add('dragover');
});
dropZone.addEventListener('dragleave', () => {
    dropZone.classList.remove('dragover');
});
dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('dragover');
    if (e.dataTransfer.files.length > 0) {
        fileInput.files = e.dataTransfer.files;
        fileNameDisplay.innerHTML = `<i class="bi bi-check-circle-fill" style="color: var(--success-green);"></i> Selected: <strong style="color: white;">${e.dataTransfer.files[0].name}</strong>`;
        dropZone.style.borderColor = 'var(--success-green)';
    }
});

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