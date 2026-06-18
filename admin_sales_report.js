window.exportToExcel = function() {
    try {
        if (typeof XLSX === 'undefined') {
            alert("⚠️ Excel Library did not load! Please check your internet connection.");
            return;
        }

        let wb = XLSX.utils.book_new();

        function cleanAndConvertTable(tableNode, sheetName) {
            let clone = tableNode.cloneNode(true);

            clone.querySelectorAll('.hide-on-export').forEach(el => el.remove());
            
            clone.querySelectorAll('td, th').forEach(cell => {
                let content = cell.innerHTML.replace(/<br\s*[\/]?>/gi, "  |  ");

                let temp = document.createElement('div');
                temp.innerHTML = content;
                cell.innerText = temp.innerText.trim();
            });

            let ws = XLSX.utils.table_to_sheet(clone);
        
            if (sheetName === "Top Categories" || sheetName === "Top Brands") {
                ws['!cols'] = [{wch: 6}, {wch: 25}, {wch: 15}, {wch: 20}];
            } else if (sheetName === "Top Products") {
                ws['!cols'] = [{wch: 6}, {wch: 45}, {wch: 20}, {wch: 20}, {wch: 15}, {wch: 20}];
            } else if (sheetName === "Transaction Log") {
                ws['!cols'] = [{wch: 15}, {wch: 22}, {wch: 25}, {wch: 80}, {wch: 20}];
            }
            
            return ws;
        }

        let tableContainers = document.querySelectorAll('.table-container table');
        
        if (tableContainers.length > 0) {
            XLSX.utils.book_append_sheet(wb, cleanAndConvertTable(tableContainers[0], "Top Categories"), "Top Categories");
        }
        if (tableContainers.length > 1) {
            XLSX.utils.book_append_sheet(wb, cleanAndConvertTable(tableContainers[1], "Top Brands"), "Top Brands");
        }
        if (tableContainers.length > 2) {
            XLSX.utils.book_append_sheet(wb, cleanAndConvertTable(tableContainers[2], "Top Products"), "Top Products");
        }
        if (tableContainers.length > 3) {
            XLSX.utils.book_append_sheet(wb, cleanAndConvertTable(tableContainers[3], "Transaction Log"), "Transaction Log");
        }

        XLSX.writeFile(wb, "Minsoft_Sales_Report.xlsx");

    } catch (error) {
        console.error("Excel Error: ", error);
        alert("An error occurred during export: " + error.message);
    }
};

function openDetailsModal(invoiceStr, itemsJson, assemblyStatus, customerName, phone, address, subtotal, tax, grandTotal) {
    document.getElementById('detailsTitle').textContent = "Details for " + invoiceStr;
    const container = document.getElementById('detailsContent');
    let html = "";

    html += `
        <div style="background: #0f172a; border: 1px solid #334155; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
            <h4 style="margin-top: 0; color: white; font-size: 1rem; border-bottom: 1px dashed #334155; padding-bottom: 10px; margin-bottom: 15px;">
                <i class="bi bi-truck" style="color: var(--primary-cyan);"></i> Shipping Information
            </h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.85rem;">
                <div><span style="color: var(--text-muted);">Receiver:</span> <b style="color: white; display:block;">${customerName}</b></div>
                <div><span style="color: var(--text-muted);">Contact No:</span> <b style="color: white; display:block;">${phone}</b></div>
                <div style="grid-column: 1 / -1;"><span style="color: var(--text-muted);">Delivery Address:</span> <b style="color: white; display:block;">${address}</b></div>
            </div>
        </div>
    `;

    if (assemblyStatus === 'Yes') {
        html += `<div style="background: rgba(16, 185, 129, 0.15); border: 1px dashed var(--success-green); color: var(--success-green); padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-weight: bold; font-size: 0.9rem;"><i class="bi bi-tools" style="font-size:1.2rem;"></i> Customer requested full PC Assembly!</div>`;
    }

    const groupedItems = JSON.parse(itemsJson);
    if (Object.keys(groupedItems).length === 0) {
        html += "<p style='color: var(--danger-red); text-align: center; padding: 20px; background: rgba(239, 68, 68, 0.1); border-radius: 8px;'>All items in this order have been refunded.</p>";
    } else {
        for (const [groupRef, items] of Object.entries(groupedItems)) {
            let isIndividual = (groupRef === 'Individual Parts');
            let groupTitle = isIndividual ? '📦 Individual Parts' : `🖥️ PC Build: ${groupRef}`;
            let groupBg = isIndividual ? 'rgba(148, 163, 184, 0.1)' : 'rgba(56, 189, 248, 0.1)';
            let groupColor = isIndividual ? '#94a3b8' : 'var(--primary-cyan)';

            html += `<div style="background: ${groupBg}; color: ${groupColor}; padding: 10px; font-weight: bold; font-size: 0.95rem; border-radius: 8px; margin: 15px 0 10px 0;">${groupTitle}</div>`;

            items.forEach(item => {
                html += `
                <div class='item-row' style="display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid #334155;">
                    <img src="${item.image}" alt="Product" style="width:50px; height:50px; object-fit:contain; background:white; border-radius:6px; padding:2px;">
                    <div style="flex:1;">
                        <div style="color:white; font-weight:bold; font-size:0.9rem;">${item.name}</div>
                        <div style="color:var(--text-muted); font-size:0.75rem;">Qty: ${item.qty}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="color:var(--primary-cyan); font-weight:bold; font-size:0.9rem;">RM ${item.price}</div>
                    </div>
                </div>`;
            });
        }
    }

    html += `
        <div style="margin-top: 20px; border-top: 1px solid #334155; padding-top: 20px;">
            <div style="display: flex; justify-content: space-between; color: var(--text-muted); margin-bottom: 10px; font-size: 0.95rem;">
                <span>Subtotal</span>
                <span>RM ${parseFloat(subtotal).toFixed(2)}</span>
            </div>
            <div style="display: flex; justify-content: space-between; color: var(--success-green); margin-bottom: 10px; font-size: 0.95rem;">
                <span>Shipping</span>
                <span>Free</span>
            </div>
            <div style="display: flex; justify-content: space-between; color: var(--text-muted); margin-bottom: 15px; font-size: 0.95rem;">
                <span>Tax (6% SST)</span>
                <span>RM ${parseFloat(tax).toFixed(2)}</span>
            </div>
            <div style="display: flex; justify-content: space-between; color: white; font-size: 1.3rem; font-weight: bold; border-top: 1px dashed #334155; padding-top: 15px;">
                <span>Net Paid</span>
                <span style="color: var(--primary-cyan);">RM ${parseFloat(grandTotal).toFixed(2)}</span>
            </div>
        </div>
    `;

    container.innerHTML = html;
    document.getElementById('detailsModal').classList.add('active');
}

function closeModal(modalId) {
    document.getElementById('detailsModal').classList.remove('active');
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

    const canvas = document.getElementById('salesChart');
    if (canvas) {
        const chartData = JSON.parse(canvas.getAttribute('data-chart'));
        const ctx = canvas.getContext('2d');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Monthly Net Revenue (RM)',
                    data: chartData,
                    borderColor: '#38bdf8',
                    backgroundColor: 'rgba(56, 189, 248, 0.1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#c084fc',
                    pointRadius: 4,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#e5e7eb' } } },
                scales: {
                    x: { grid: { color: '#334155' }, ticks: { color: '#94a3b8' } },
                    y: {
                        grid: { color: '#334155' },
                        ticks: { color: '#94a3b8', callback: function (value) { return 'RM ' + value; } },
                        beginAtZero: true
                    }
                }
            }
        });
    }
});