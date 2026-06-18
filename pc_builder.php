<?php
session_start();
include "database.php";

$dbData = ['cpu'=>[], 'cooler'=>[], 'motherboard'=>[], 'memory'=>[], 'gpu'=>[], 'storage'=>[], 'case'=>[], 'psu'=>[], 'os'=>[]];

$sql = "SELECT p.*, b.Brand_name, c.Category_name 
        FROM product p 
        LEFT JOIN brand b ON p.Brand_ID = b.Brand_ID 
        LEFT JOIN product_category c ON p.Category_ID = c.Category_ID 
        WHERE p.stockQuantity > 0 
        AND p.Status = 'Active'
        AND (b.status = 'Active' OR b.status IS NULL)";

$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $cat = strtolower($row['Category_name']);
        $mCat = '';
        
        if (strpos($cat, 'cooler') !== false || strpos($cat, 'cooling') !== false || strpos($cat, 'aio') !== false) $mCat = 'cooler';
        elseif (strpos($cat, 'cpu') !== false || strpos($cat, 'processor') !== false) $mCat = 'cpu';
        elseif (strpos($cat, 'board') !== false || strpos($cat, 'motherboard') !== false) $mCat = 'motherboard';
        elseif (strpos($cat, 'memory') !== false && strpos($cat, 'card') === false || strpos($cat, 'ram') !== false) $mCat = 'memory';
        elseif (strpos($cat, 'gpu') !== false || strpos($cat, 'graphic') !== false || strpos($cat, 'video') !== false) $mCat = 'gpu';
        elseif (strpos($cat, 'storage') !== false || strpos($cat, 'ssd') !== false || strpos($cat, 'hdd') !== false) $mCat = 'storage';
        elseif (strpos($cat, 'case') !== false || strpos($cat, 'chassis') !== false) $mCat = 'case';
        elseif (strpos($cat, 'power') !== false || strpos($cat, 'psu') !== false) $mCat = 'psu';
        elseif (strpos($cat, 'operating system') !== false || strpos($cat, 'os') !== false || strpos($cat, 'software') !== false) $mCat = 'os';

        if ($mCat !== '') {
            $dbData[$mCat][] = [
                'id' => (int)$row['Product_ID'],
                'name' => htmlspecialchars($row['Brand_name'] . ' ' . $row['Product_name'], ENT_QUOTES),
                'price' => (float)$row['Price'],
                'image' => !empty($row['imageUrl']) ? $row['imageUrl'] : 'https://via.placeholder.com/150',
                'socket' => $row['socketType'],
                'includesCooler' => $row['includesCooler'], 
                'maxMemory' => (int)$row['maxMemory'],
                'memorySlots' => !empty($row['memorySlots']) ? (int)$row['memorySlots'] : 4,
                'ramModules' => !empty($row['ramModules']) ? (int)$row['ramModules'] : 2,
                'ramType' => $row['MemoryType'],
                'watt' => (int)$row['powerWattage'],
                'formFactor' => $row['formFactor'],
                'dimension' => (int)$row['dimension_mm'],
                'maxGpuLen' => (int)$row['maxGpuLen']
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Your Parts - Minsoft</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/pc_builder.css">
    
</head>
<body>

    <?php include "header.php"; ?>

    <div class="container">
        
        <div style="background: #fff; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 20px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <div id="compat-success-banner" style="background: #eff6ff; border-bottom: 1px solid #bfdbfe; padding: 15px 20px; display: flex; align-items: center; gap: 10px; color: #1e3a8a; font-weight: 600;">
                <i class="bi bi-check-circle-fill" style="color: var(--blue); font-size: 1.2rem;"></i> 
                Compatibility: No issues or incompatibilities found.
            </div>
            
            <div style="padding: 15px 20px; font-size: 0.9rem; color: var(--text-muted); display: flex; align-items: flex-start; gap: 10px;">
                <div style="background: var(--blue); color: white; border-radius: 4px; padding: 2px 8px; font-weight: bold; font-size: 0.8rem;">i</div>
                <div>
                    <strong style="color: var(--blue);">Disclaimer:</strong> Some physical constraints are not checked, such as RAM clearance with oversized CPU Coolers or exact cable management space.
                </div>
            </div>
        </div>
        <div class="builder-wrapper">
            <div class="tb-header">
                <div>Component</div>
                <div>Selection</div>
                <div>Price</div>
                <div style="text-align: center;">Action</div>
            </div>

            <?php 
            $slots = [
                'cpu' => 'CPU',
                'cooler' => 'CPU Cooler',
                'motherboard' => 'Motherboard',
                'memory' => 'Memory',
                'storage' => 'Storage',
                'gpu' => 'Video Card',
                'case' => 'Case',
                'psu' => 'Power Supply',
                'os' => 'Operating System'
            ];
            foreach($slots as $k => $name): ?>
            <div class="tb-row" id="row-<?php echo $k; ?>">
                <div class="col-type"><?php echo $name; ?></div>
                
                <div class="col-selection">
                    <img id="img-<?php echo $k; ?>" class="s-img">
                    <button class="btn-add-part" id="btn-add-<?php echo $k; ?>" onclick="openModal('<?php echo $k; ?>')">
                        <i class="bi bi-plus"></i> Choose A <?php echo $name; ?>
                    </button>
                    <span id="name-<?php echo $k; ?>" style="display:none;"></span>
                </div>
                
                <div class="col-price" id="price-<?php echo $k; ?>"></div>
                
                <div style="text-align: center;">
                    <button class="btn-remove" id="rem-<?php echo $k; ?>" onclick="remPart('<?php echo $k; ?>')" title="Remove Part">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="summary-wrapper">
            <div class="watt-meter">
                <div style="display:flex; justify-content:space-between; font-weight:600; color: var(--text-dark);">
                    <span>Estimated Wattage:</span>
                    <span id="watt-txt">0W</span>
                </div>
                <div class="w-bar-bg"><div class="w-bar" id="watt-bar"></div></div>
                <div id="watt-warn" style="color:var(--red); font-size:0.85rem; margin-top:8px; display:none; font-weight:600;">
                    <i class="bi bi-exclamation-triangle-fill"></i> Power Supply Insufficient!
                </div>
            </div>

            <div class="checkout-box">
                <div style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 5px;">Total Price</div>
                <div id="total-price" style="font-size: 2rem; font-weight: 800; color: var(--text-dark);">RM 0.00</div>
                
                <form action="cart_process.php" method="POST" style="text-align: left;">
                    <input type="hidden" name="build_cpu_id" id="input-cpu">
                    <input type="hidden" name="build_motherboard_id" id="input-motherboard">
                    <input type="hidden" name="build_memory_id" id="input-memory">
                    <input type="hidden" name="build_gpu_id" id="input-gpu">
                    <input type="hidden" name="build_cooler_id" id="input-cooler">
                    <input type="hidden" name="build_storage_id" id="input-storage">
                    <input type="hidden" name="build_case_id" id="input-case">
                    <input type="hidden" name="build_psu_id" id="input-psu">
                    <input type="hidden" name="build_os_id" id="input-os">
                    <input type="hidden" name="grand_total" id="input-total">
                    
                    <input type="hidden" name="build_ref" id="input-build-ref">

                    <div style="margin-bottom: 15px; background: rgba(16, 185, 129, 0.1); padding: 12px; border-radius: 6px; border: 1px dashed var(--green); display: flex; align-items: center; gap: 10px;">
                        <i class="bi bi-tools" style="font-size: 1.5rem; color: var(--green);"></i>
                        <div>
                            <div style="font-weight: 700; color: var(--green); font-size: 0.95rem;">Professional Assembly Included</div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);">Our experts will build & cable-manage your PC.</div>
                        </div>
                    </div>
                    
                    <input type="hidden" name="is_full_build" value="Yes">

                    <button type="submit" class="btn-checkout" id="btn-chk" disabled>Complete Build & Add to Cart</button>
                </form>
            </div>
        </div>

    </div>

    <div class="modal" id="modal" onclick="if(event.target==this) this.style.display='none'">
        <div class="m-content">
            <div class="m-head">
                <div style="display: flex; justify-content: space-between; width: 100%; align-items: center;">
                    <h3 id="m-title" style="margin:0; font-size: 1.2rem; color: var(--text-dark);">Select Part</h3>
                    <button onclick="document.getElementById('modal').style.display='none'" style="background:transparent; border:none; font-size:1.5rem; cursor:pointer;"><i class="bi bi-x-lg"></i></button>
                </div>
                <div style="width: 100%; position: relative;">
                    <i class="bi bi-search" style="position: absolute; left: 12px; top: 10px; color: #6b7280;"></i>
                    <input type="text" id="part-search" onkeyup="filterModalSearch()" placeholder="Search by brand or model name..." style="width: 100%; padding: 10px 10px 10px 35px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem; outline: none;">
                </div>
            </div>
            <div class="m-body">
                <div id="ai-warn" class="ai-warn"></div>
                <div id="m-list"></div>
            </div>
        </div>
    </div>

     <?php include "footer.php"; ?>
    <script>
        window.pcBuilderDb = <?php echo json_encode($dbData); ?>;
    </script>
    
    <script src="../js/pc_builder.js"></script>
    
</body>
</html>