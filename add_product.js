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
    if (profileWrapper && profileDropdown) {
        profileWrapper.addEventListener('click', e => { 
            profileDropdown.classList.toggle('show'); 
            e.stopPropagation(); 
        });
        window.addEventListener('click', e => { 
            if (!profileWrapper.contains(e.target)) profileDropdown.classList.remove('show'); 
        });
    }
});

$(document).ready(function () {
    if ($('#cat-sel').length > 0) {
        $('#cat-sel').select2({ placeholder: "-- Select Category --" });
    }
    if ($('#brand-sel').length > 0) {
        $('#brand-sel').select2({ placeholder: "-- Select Brand --" });
    }

    $('#cat-sel').on('change', function () {
        let cat = this.options[this.selectedIndex].text.toLowerCase();

        let compatPanel = document.getElementById('compat-panel');
        let skuPanel = document.getElementById('sku-panel');

        if(compatPanel) compatPanel.style.display = 'none';
        if(skuPanel) skuPanel.style.display = 'none';
        
        document.querySelectorAll('.sp-item').forEach(el => el.style.display = 'none');

        let showCompat = false;
        let showSku = false;

        if (cat.includes('cpu cooler') || cat.includes('cooling') || cat.includes('aio') || cat.includes('heatsink')) {
            showCompat = true; showSku = true;
            if(document.getElementById('sp-socket')) document.getElementById('sp-socket').style.display = 'block';
            if(document.getElementById('sp-dim')) document.getElementById('sp-dim').style.display = 'block';
            if(document.getElementById('lbl-dim')) document.getElementById('lbl-dim').innerText = 'Radiator Size (mm)';
            if(document.getElementById('sku-color')) document.getElementById('sku-color').style.display = 'block';
        }
        else if (cat.includes('cpu') || cat.includes('processor')) {
            showCompat = true;
            if(document.getElementById('sp-socket')) document.getElementById('sp-socket').style.display = 'block';
            if(document.getElementById('sp-gen')) document.getElementById('sp-gen').style.display = 'block';
            if(document.getElementById('sp-watt')) document.getElementById('sp-watt').style.display = 'block';
            if(document.getElementById('sp-cooler')) document.getElementById('sp-cooler').style.display = 'block';
        }
        else if (cat.includes('board') || cat.includes('motherboard')) {
            showCompat = true; showSku = true;
            if(document.getElementById('sp-socket')) document.getElementById('sp-socket').style.display = 'block';
            if(document.getElementById('sp-mem')) document.getElementById('sp-mem').style.display = 'block';
            if(document.getElementById('sp-ff')) document.getElementById('sp-ff').style.display = 'block';
            if(document.getElementById('sku-color')) document.getElementById('sku-color').style.display = 'block';
            if(document.getElementById('sp-max-mem')) document.getElementById('sp-max-mem').style.display = 'block';
            if(document.getElementById('sp-mem-slots')) document.getElementById('sp-mem-slots').style.display = 'block';
        }
        else if (cat.includes('memory card') || cat.includes('sd card') || cat.includes('pendrive')) {
            showSku = true;
            if(document.getElementById('sku-capacity')) document.getElementById('sku-capacity').style.display = 'block';
        }
        else if (cat.includes('memory') || cat.includes('ram')) {
            showCompat = true; showSku = true;
            if(document.getElementById('sp-mem')) document.getElementById('sp-mem').style.display = 'block';
            if(document.getElementById('sku-color')) document.getElementById('sku-color').style.display = 'block';
            if(document.getElementById('sku-capacity')) document.getElementById('sku-capacity').style.display = 'block';
            if(document.getElementById('sp-ram-modules')) document.getElementById('sp-ram-modules').style.display = 'block';
        }
        else if (cat.includes('graphic') || cat.includes('gpu') || cat.includes('video card')) {
            showCompat = true; showSku = true;
            if(document.getElementById('sp-watt')) document.getElementById('sp-watt').style.display = 'block';
            if(document.getElementById('sp-dim')) document.getElementById('sp-dim').style.display = 'block';
            if(document.getElementById('lbl-dim')) document.getElementById('lbl-dim').innerText = 'GPU Length (mm)';
            if(document.getElementById('sku-color')) document.getElementById('sku-color').style.display = 'block';
            if(document.getElementById('sp-gen')) document.getElementById('sp-gen').style.display = 'block';
            if(document.getElementById('sku-capacity')) document.getElementById('sku-capacity').style.display = 'block';
        }
        else if (cat.includes('storage') || cat.includes('ssd') || cat.includes('hdd') || cat.includes('hard drive')) {
            showSku = true;
            if(document.getElementById('sku-capacity')) document.getElementById('sku-capacity').style.display = 'block';
        }
        else if (cat.includes('case') || cat.includes('chassis')) {
            showCompat = true; showSku = true;
            if(document.getElementById('sp-ff')) document.getElementById('sp-ff').style.display = 'block';
            if(document.getElementById('sp-max')) document.getElementById('sp-max').style.display = 'block';
            if(document.getElementById('sku-color')) document.getElementById('sku-color').style.display = 'block';
        }
        else if (cat.includes('power supply') || cat.includes('psu') || cat.includes('power')) {
            showCompat = true; showSku = true;
            if(document.getElementById('sp-watt')) document.getElementById('sp-watt').style.display = 'block';
            if(document.getElementById('sku-color')) document.getElementById('sku-color').style.display = 'block';
        }

        if (showCompat && compatPanel) compatPanel.style.display = 'block';
        if (showSku && skuPanel) skuPanel.style.display = 'block';
    });
});