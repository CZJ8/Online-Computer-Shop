function previewImg(input, imgId) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            let img = document.getElementById(imgId);
            img.src = e.target.result;
            img.style.display = 'block';
            input.parentElement.querySelector('i').style.display = 'none';
            input.parentElement.querySelector('span').style.display = 'none';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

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

$(document).ready(function () {
    $('#cat-sel').select2({ placeholder: "-- Select Category --" });
    $('#brand-sel').select2({ placeholder: "-- Select Brand --" });

    $('#cat-sel').on('change', function () {
        if (this.selectedIndex === -1) return;

        let cat = this.options[this.selectedIndex].text.toLowerCase();
        let compatPanel = document.getElementById('compat-panel');
        let skuPanel = document.getElementById('sku-panel');

        compatPanel.style.display = 'none';
        skuPanel.style.display = 'none';
        document.querySelectorAll('.sp-item').forEach(el => el.style.display = 'none');

        let showCompat = false;
        let showSku = false;

        if (cat.includes('cpu cooler') || cat.includes('cooling') || cat.includes('aio') || cat.includes('heatsink')) {
            showCompat = true; showSku = true;
            document.getElementById('sp-socket').style.display = 'block';
            document.getElementById('sp-dim').style.display = 'block';
            document.getElementById('lbl-dim').innerText = 'Radiator Size (mm)';
            document.getElementById('sku-color').style.display = 'block';
        }
        else if (cat.includes('cpu') || cat.includes('processor')) {
            showCompat = true;
            document.getElementById('sp-socket').style.display = 'block';
            document.getElementById('sp-gen').style.display = 'block';
            document.getElementById('sp-watt').style.display = 'block';
            document.getElementById('sp-cooler').style.display = 'block';
        }
        else if (cat.includes('board') || cat.includes('motherboard')) {
            showCompat = true; showSku = true;
            document.getElementById('sp-socket').style.display = 'block';
            document.getElementById('sp-mem').style.display = 'block';
            document.getElementById('sp-ff').style.display = 'block';
            document.getElementById('sku-color').style.display = 'block';
            document.getElementById('sp-max-mem').style.display = 'block';
            document.getElementById('sp-mem-slots').style.display = 'block';
        }
        else if (cat.includes('memory card') || cat.includes('sd card') || cat.includes('pendrive')) {
            showSku = true;
            document.getElementById('sku-capacity').style.display = 'block';
        }
        else if (cat.includes('memory') || cat.includes('ram')) {
            showCompat = true; showSku = true;
            document.getElementById('sp-mem').style.display = 'block';
            document.getElementById('sku-color').style.display = 'block';
            document.getElementById('sku-capacity').style.display = 'block';
            document.getElementById('sp-ram-modules').style.display = 'block';
        }
        else if (cat.includes('graphic') || cat.includes('gpu') || cat.includes('video card')) {
            showCompat = true; showSku = true;
            document.getElementById('sp-watt').style.display = 'block';
            document.getElementById('sp-dim').style.display = 'block';
            document.getElementById('lbl-dim').innerText = 'GPU Length (mm)';
            document.getElementById('sku-color').style.display = 'block';
            document.getElementById('sp-gen').style.display = 'block';
            document.getElementById('sku-capacity').style.display = 'block';
        }
        else if (cat.includes('storage') || cat.includes('ssd') || cat.includes('hdd') || cat.includes('hard drive')) {
            showSku = true;
            document.getElementById('sku-capacity').style.display = 'block';
        }
        else if (cat.includes('case') || cat.includes('chassis')) {
            showCompat = true; showSku = true;
            document.getElementById('sp-ff').style.display = 'block';
            document.getElementById('sp-max').style.display = 'block';
            document.getElementById('sku-color').style.display = 'block';
        }
        else if (cat.includes('power supply') || cat.includes('psu') || cat.includes('power')) {
            showCompat = true; showSku = true;
            document.getElementById('sp-watt').style.display = 'block';
            document.getElementById('sku-color').style.display = 'block';
        }

        if (showCompat) compatPanel.style.display = 'block';
        if (showSku) skuPanel.style.display = 'block';
    });

    $('#cat-sel').trigger('change');
});