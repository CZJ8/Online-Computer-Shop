 function updateQty(cartId, action) {
        fetch(`cart.php?ajax_action=${action}&cart_id=${cartId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById(`qty-count-${cartId}`).innerText = data.new_qty;
                document.getElementById(`sub-${cartId}`).innerText = data.new_subtotal;
                document.getElementById('grand-total').innerText = 'RM ' + data.new_total;
                document.getElementById('hidden-total').value = data.new_total.replace(',', '');
            }
        })
    }

    function confirmDelete(url, message) {
        Swal.fire({
            title: 'Are you sure?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#007aff',
            cancelButtonColor: '#ff3b30',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) window.location.href = url;
        })
    }
   