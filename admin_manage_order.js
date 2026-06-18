function openRefundModal(orderId, invoiceStr, amount, reason, image) {
    document.getElementById('modalOrderId').value = orderId;
    document.getElementById('modalInvoice').textContent = invoiceStr;
    document.getElementById('modalAmount').textContent = amount;

    const reasonContainer = document.getElementById('refundReasonContainer');
    const reasonText = document.getElementById('modalRefundReason');
    const imageContainer = document.getElementById('modalRefundImageContainer');
    const imageTag = document.getElementById('modalRefundImage');
    const imageLink = document.getElementById('modalRefundImageLink');

    if (reason || image) {
        reasonContainer.style.display = 'block';
        reasonText.textContent = reason || 'No text reason provided.';
        if (image) {
            imageContainer.style.display = 'block';
            let cleanImage = image.replace('../uploads/', '').replace('uploads/', '').replace('../', '');
            const imgUrl = 'uploads/' + cleanImage;
            imageTag.src = imgUrl;
            imageLink.href = imgUrl;
        } else {
            imageContainer.style.display = 'none';
        }
    } else {
        reasonContainer.style.display = 'none';
    }
    document.getElementById('refundModal').classList.add('active');
}

function processSingleRefund(orderId, productId, qtyNodeId) {
    let refundQty = 1;
    if (qtyNodeId && document.getElementById(qtyNodeId)) {
        refundQty = document.getElementById(qtyNodeId).value;
    }
    if (confirm('Are you sure you want to process a partial refund for this item (' + refundQty + ' units)? Stock will be restored immediately.')) {
        document.getElementById('sr_order_id').value = orderId;
        document.getElementById('sr_product_id').value = productId;
        document.getElementById('sr_refund_qty').value = refundQty;
        document.getElementById('singleRefundForm').submit();
    }
}

function openDetailsModal(invoiceStr, itemsJson, assemblyStatus, customerName, phone, address, reason, image, orderStatus) {
    document.getElementById('detailsTitle').textContent = "Details for " + invoiceStr;
    const container = document.getElementById('detailsContent');
    let html = "";

    html += `
        <div class="md-box">
            <h4 class="md-title"><i class="bi bi-truck md-truck-icon"></i> Shipping Information</h4>
            <div class="md-grid">
                <div><span class="md-label">Receiver:</span> <b class="md-value">${customerName}</b></div>
                <div><span class="md-label">Contact No:</span> <b class="md-value">${phone}</b></div>
                <div class="md-full"><span class="md-label">Delivery Address:</span> <b class="md-value">${address}</b></div>
            </div>
        </div>
    `;

    if (reason || image) {
        html += `
        <div class="md-refund-box">
            <h4 class="md-refund-title"><i class="bi bi-info-circle-fill"></i> Refund History / Request Info</h4>
            <p class="md-text-muted-small">Customer Reason:</p>
            <p class="md-text-white-leading">${reason || 'No text reason provided.'}</p>
        `;
        if (image) {
            let cleanImage = image.replace('../uploads/', '').replace('uploads/', '').replace('../', '');
            const imgUrl = 'uploads/' + cleanImage;
            html += `
            <p class="md-text-muted-small">Attached Image:</p>
            <a href="${imgUrl}" target="_blank">
                <img src="${imgUrl}" class="md-refund-img">
            </a>`;
        }

        if (orderStatus.trim().toLowerCase() === 'pending-refund') {
            let orderId = invoiceStr.replace('INV-', '');
            html += `
                <div style="display: flex; gap: 10px; margin-top: 15px;">
                    <form action="admin_manage_order.php" method="POST" style="flex: 1; margin: 0;">
                        <input type="hidden" name="action" value="approve_refund">
                        <input type="hidden" name="order_id" value="${orderId}">
                        <button type="submit" class="btn-approve" style="width: 100%;">
                            <i class="bi bi-check-lg"></i> Approve Refund
                        </button>
                    </form>
                    <form action="admin_manage_order.php" method="POST" style="flex: 1; margin: 0;">
                        <input type="hidden" name="action" value="reject_refund">
                        <input type="hidden" name="order_id" value="${orderId}">
                        <button type="submit" class="btn-reject" style="width: 100%;" onclick="return confirm('Are you sure you want to REJECT this request? This will revert the order to Pending.');">
                            <i class="bi bi-x-lg"></i> Reject Request
                        </button>
                    </form>
                </div>
            `;
        }
        html += `</div>`;
    }

    if (assemblyStatus === 'Yes') {
        html += `<div class="md-alert-success"><i class="bi bi-tools"></i> Attention: Customer requested full PC Assembly!</div>`;
    } else {
        html += `<div class="md-alert-muted"><i class="bi bi-box-seam"></i> No assembly required. Ship as individual parts.</div>`;
    }

    const groupedItems = JSON.parse(itemsJson);
    if (Object.keys(groupedItems).length === 0) {
        html += "<p style='color: #94a3b8; text-align: center;'>No item details found.</p>";
    } else {
        let currentSubtotal = 0;
        for (const [groupRef, items] of Object.entries(groupedItems)) {
            let isIndividual = (groupRef === 'Individual Parts');
            let groupTitle = isIndividual ? '📦 Individual Parts' : `🖥️ PC Build: ${groupRef}`;
            let bgClass = isIndividual ? 'md-group-indiv' : 'md-group-build';

            html += `<div class="md-group-title ${bgClass}">${groupTitle}</div>`;

            items.forEach(item => {
                let isRefunded = item.item_status === 'Refunded';
                if (!isRefunded) {
                    currentSubtotal += parseFloat(item.price.replace(/,/g, ''));
                }

                let reqBadge = item.has_req ? `<span class="md-item-req"><i class="bi bi-exclamation-circle"></i> Refund Requested</span>` : '';

                let actionButton = '';
                if (isRefunded) {
                    actionButton = `<span class="badge-refunded"><i class="bi bi-x-circle"></i> Refunded</span>`;
                } else {
                    if (item.qty > 1) {
                        let options = '';
                        for (let i = 1; i <= item.qty; i++) options += `<option value="${i}">${i}</option>`;
                        actionButton = `
                        <div class="refund-action-group">
                            <select id="refund_qty_${item.id}" class="refund-qty-select">${options}</select>
                            <button class="btn-refund-action" onclick="processSingleRefund('${item.order_id}', '${item.id}', 'refund_qty_${item.id}')">Refund</button>
                        </div>`;
                    } else {
                        actionButton = `<button class="btn-refund-action" onclick="processSingleRefund('${item.order_id}', '${item.id}', null)">Refund</button>`;
                    }
                }

                let rowClass = isRefunded ? "md-item-row refunded" : "md-item-row";
                let nameClass = isRefunded ? "md-item-name refunded" : "md-item-name";

                html += `
                <div class="${rowClass}">
                    <img src="${item.image}" alt="Product" class="md-item-img">
                    <div class="md-item-info">
                        ${reqBadge}
                        <div class="${nameClass}">${item.name}</div>
                        <div class="md-item-qty">Qty: ${item.qty}</div>
                    </div>
                    <div class="md-item-price-wrap">
                        <div class="md-item-price">RM ${item.price}</div>
                        ${actionButton}
                    </div>
                </div>`;
            });
        }

        let currentTax = currentSubtotal * 0.06;
        let currentGrand = currentSubtotal + currentTax;

        html += `
            <div class="md-totals-box">
                <div class="md-total-row"><span>Subtotal</span><span>RM ${currentSubtotal.toFixed(2)}</span></div>
                <div class="md-total-row free"><span>Shipping</span><span>Free</span></div>
                <div class="md-total-row"><span>Tax (6% SST)</span><span>RM ${currentTax.toFixed(2)}</span></div>
                <div class="md-grand-row"><span>Net Paid</span><span class="md-grand-price">RM ${currentGrand.toFixed(2)}</span></div>
            </div>
        `;
    }

    container.innerHTML = html;
    document.getElementById('detailsModal').classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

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
});