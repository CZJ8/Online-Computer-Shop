document.addEventListener('DOMContentLoaded', function () {
    const profileWrapper = document.querySelector('.profile-wrapper');
    const profileDropdown = document.querySelector('.profile-dropdown');
    
    if(profileWrapper && profileDropdown) {
        profileWrapper.addEventListener('click', e => { 
            profileDropdown.classList.toggle('show'); 
            e.stopPropagation(); 
        });
        
        window.addEventListener('click', e => { 
            if (!profileWrapper.contains(e.target)) {
                profileDropdown.classList.remove('show'); 
            }
        });
    }
});