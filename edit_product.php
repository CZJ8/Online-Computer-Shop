<?php
session_start();
include "database.php";

if (!isset($_SESSION['Role'])) {
    header("Location: login.php");
    exit();
}

$raw_role = trim(strtolower($_SESSION['Role']));
if ($raw_role === 'superadmin' || $raw_role === 'super admin') {
    $current_role = 'superadmin';
} elseif ($raw_role === 'admin') {
    $current_role = 'admin';
} else {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['User_ID'];

$badge_orders = 0;
$res_order_badge = $conn->query("SELECT COUNT(*) AS count FROM customer_order WHERE orderStatus IN ('Pending', 'pending-refund')");
if ($res_order_badge && $row = $res_order_badge->fetch_assoc())
    $badge_orders = $row['count'];

$badge_messages = 0;
$res_msg_badge = $conn->query("SELECT COUNT(*) AS count FROM contact WHERE status != 'Resolved' AND status != 'RESOLVED'");
if ($res_msg_badge && $row = $res_msg_badge->fetch_assoc())
    $badge_messages = $row['count'];

$badge_notifications = 0;
$res_notif_badge = $conn->query("SELECT COUNT(*) AS count FROM system_notifications WHERE Status = 'unread'");
if ($res_notif_badge && $row = $res_notif_badge->fetch_assoc())
    $badge_notifications += $row['count'];
$res_stock_badge = $conn->query("SELECT COUNT(*) AS count FROM product WHERE stockQuantity <= 5");
if ($res_stock_badge && $row = $res_stock_badge->fetch_assoc())
    $badge_notifications += $row['count'];

$message = "";

$user_email = "Admin";
$sql_me = "SELECT Email FROM user WHERE User_ID = $current_user_id";
$result_me = $conn->query($sql_me);
if ($result_me && $row = $result_me->fetch_assoc()) {
    $user_email = $row['Email'];
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_manage_product.php");
    exit();
}
$product_id = intval($_GET['id']);
$product = [];

$prod_sql = "SELECT * FROM product WHERE Product_ID = $product_id";
$prod_res = $conn->query($prod_sql);
if ($prod_res && $prod_res->num_rows > 0) {
    $product = $prod_res->fetch_assoc();
} else {
    header("Location: admin_manage_product.php");
    exit();
}

$categories = [];
$brands = [];
$cat_sql = "SELECT Category_ID, Category_name FROM product_category WHERE status = 'Active' ORDER BY Category_name ASC";
$res_cat = $conn->query($cat_sql);
if ($res_cat) {
    while ($row = $res_cat->fetch_assoc()) {
        $categories[] = $row;
    }
}
$brand_sql = "SELECT Brand_ID, Brand_name FROM brand WHERE status = 'Active' ORDER BY Brand_name ASC";
$res_brand = $conn->query($brand_sql);
if ($res_brand) {
    while ($row = $res_brand->fetch_assoc()) {
        $brands[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_name = $conn->real_escape_string(trim($_POST['product_name']));
    $category_id = intval($_POST['category_id']);
    $brand_id = intval($_POST['brand_id']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $description = $conn->real_escape_string(trim($_POST['description']));

    $color = !empty($_POST['Color']) ? "'" . $conn->real_escape_string(trim($_POST['Color'])) . "'" : "NULL";
    $capacity = !empty($_POST['Capacity']) ? "'" . $conn->real_escape_string(trim($_POST['Capacity'])) . "'" : "NULL";

    $socketType = !empty($_POST['socketType']) ? "'" . $conn->real_escape_string(trim($_POST['socketType'])) . "'" : "NULL";

    $includesCooler = !empty($_POST['includesCooler']) ? "'" . $conn->real_escape_string(trim($_POST['includesCooler'])) . "'" : "NULL";
    $maxMemory = !empty($_POST['maxMemory']) ? intval($_POST['maxMemory']) : "NULL";

    $memorySlots = !empty($_POST['memorySlots']) ? intval($_POST['memorySlots']) : "NULL";
    $ramModules = !empty($_POST['ramModules']) ? intval($_POST['ramModules']) : "NULL";

    $memoryType = !empty($_POST['memoryType']) ? "'" . $conn->real_escape_string(trim($_POST['memoryType'])) . "'" : "NULL";
    $generation = !empty($_POST['generation']) ? "'" . $conn->real_escape_string(trim($_POST['generation'])) . "'" : "NULL";
    $formFactor = !empty($_POST['formFactor']) ? "'" . $conn->real_escape_string(trim($_POST['formFactor'])) . "'" : "NULL";
    $powerWattage = !empty($_POST['powerWattage']) ? intval($_POST['powerWattage']) : "NULL";
    $dimension_mm = !empty($_POST['dimension_mm']) ? intval($_POST['dimension_mm']) : "NULL";
    $maxGpuLen = !empty($_POST['maxGpuLen']) ? intval($_POST['maxGpuLen']) : "NULL";

    $img_paths = [
        $product['imageUrl'] ? "'" . $conn->real_escape_string($product['imageUrl']) . "'" : "NULL",
        $product['image2'] ? "'" . $conn->real_escape_string($product['image2']) . "'" : "NULL",
        $product['image3'] ? "'" . $conn->real_escape_string($product['image3']) . "'" : "NULL",
        $product['image4'] ? "'" . $conn->real_escape_string($product['image4']) . "'" : "NULL"
    ];

    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    for ($i = 1; $i <= 4; $i++) {
        $file_key = ($i == 1) ? 'product_image' : 'image' . $i;
        if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] == 0) {
            $ext = pathinfo($_FILES[$file_key]['name'], PATHINFO_EXTENSION);
            $new_name = uniqid('PROD_') . "_$i." . $ext;
            $target_file = $upload_dir . $new_name;

            if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $target_file)) {
                $db_path = "uploads/" . $new_name;
                $img_paths[$i - 1] = "'" . $conn->real_escape_string($db_path) . "'";
            }
        }
    }

    $update_sql = "UPDATE product SET 
                    Category_ID = $category_id, 
                    Brand_ID = $brand_id, 
                    Product_name = '$product_name', 
                    Price = $price, 
                    stockQuantity = $stock, 
                    Description = '$description', 
                    socketType = $socketType, 
                    includesCooler = $includesCooler, 
                    MemoryType = $memoryType, 
                    maxMemory = $maxMemory, 
                    memorySlots = $memorySlots, 
                    ramModules = $ramModules, 
                    Generation = $generation, 
                    powerWattage = $powerWattage, 
                    formFactor = $formFactor, 
                    dimension_mm = $dimension_mm, 
                    maxGpuLen = $maxGpuLen, 
                    Color = $color, 
                    Capacity = $capacity, 
                    imageUrl = {$img_paths[0]}, 
                    image2 = {$img_paths[1]}, 
                    image3 = {$img_paths[2]}, 
                    image4 = {$img_paths[3]}
                   WHERE Product_ID = $product_id";

    if ($conn->query($update_sql)) {
        $message = "<div class='alert alert-success'><i class='bi bi-check-circle-fill'></i> <strong>Success!</strong> Product updated. Redirecting...</div>";
        echo "<script>setTimeout(function(){ window.location.href = 'edit_product.php?id=$product_id'; }, 1000);</script>";
    } else {
        $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Database Error: " . $conn->error . "</div>";
    }
}
function esc($val)
{
    return htmlspecialchars($val ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Minsoft Solution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="../css/edit_product.css?v=<?php echo time(); ?>">
</head>

<body>
    <div class="sidebar">
        <div class="logo-link">
            <p>Minsoft Solution</p>
        </div>

        <ul class="menu-links">
            <li><a href="admin_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            </li>
            <li class="active"><a href="admin_manage_product.php"><i class="fa-solid fa-box-open"></i><span>Manage
                        Products</span></a>
            </li>
            <li><a href="admin_manage_category.php"><i class="fa-solid fa-tags"></i><span>Manage Category</span></a>
            </li>
            <li>
                <a href="admin_manage_order.php">
                    <i class="fa-solid fa-file-invoice-dollar"></i><span>Manage Order</span>
                    <?php if ($badge_orders > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_orders; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="admin_manage_users.php"><i class="bi bi-people"></i><span>Manage Users</span></a></li>
            <li>
                <a href="admin_manage_contact.php">
                    <i class="fa-solid fa-envelope"></i><span>Messages</span>
                    <?php if ($badge_messages > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_messages; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="admin_sales_report.php"><i class="bi bi-graph-up"></i><span>Sales Report</span></a></li>
            <li><a href="admin_manage_banner.php"><i class="fa-solid fa-chart-pie"></i><span>Manage Banners</span></a>
            </li>
            <li>
                <a href="admin_notifications.php">
                    <i class="bi bi-bell"></i><span>Notifications</span>
                    <?php if ($badge_notifications > 0): ?>
                        <span class="sidebar-badge"><?php echo $badge_notifications; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-header">
            <div class="title">
                <h2><i class="bi bi-pencil-square" style="color: var(--accent-purple);"></i> Edit Product:
                    <?= esc($product['Product_name']) ?>
                </h2>
            </div>

            <div class="profile-wrapper">
                <div class="profile-admin">
                    <div class="admin-info">
                        <span
                            style="text-transform: capitalize;"><?= esc($current_role === 'superadmin' ? 'Super Admin' : 'Admin'); ?></span>
                        <p><small><?= esc($user_email); ?></small></p>
                    </div>
                    <div class="admin-icon"><i class="bi bi-person-circle"></i></div>
                </div>

                <div class="profile-dropdown">
                    <a href="view_user.php?id=<?php echo $current_user_id; ?>"><i class="bi bi-person-gear"></i> My
                        Profile</a>
                    <a href="admin_notifications.php"><i class="bi bi-bell"></i> Notifications</a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
                </div>
            </div>
        </div>

        <a href="admin_manage_product.php" class="btn-back"><i class="bi bi-arrow-left"></i> Back to Inventory</a>

        <?= $message; ?>

        <form action="edit_product.php?id=<?= $product_id ?>" method="POST" enctype="multipart/form-data"
            class="form-layout">

            <div class="left-col">
                <div class="form-card">
                    <h3><i class="bi bi-info-square-fill"></i> Basic Information</h3>

                    <div class="form-group">
                        <label for="product_name" class="required">Product Name</label>
                        <input type="text" name="product_name" class="form-control"
                            value="<?= esc($product['Product_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="product_description" class="required">Product Description</label>
                        <textarea name="description" class="form-control"
                            id="product_description"><?= esc($product['Description']) ?></textarea>
                    </div>

                    <div class="form-card" id="sku-panel" style="margin-top:25px;">
                        <h3><i class="bi bi-palette-fill"></i>Variant Specifics</h3>
                        <div class="form-row">
                            <div class="form-group sp-item" id="sku-color">
                                <label for="color_theme">Color Theme</label>
                                <input type="text" name="Color" class="form-control"
                                    value="<?= esc($product['Color']) ?>" placeholder="Example: Black, White, A-RGB">
                            </div>
                            <div class="form-group sp-item" id="sku-capacity">
                                <label for="Capacity">Capacity / VRAM (Storage, RAM, GPU)</label>
                                <input type="text" name="Capacity" class="form-control"
                                    value="<?= esc($product['Capacity']) ?>" placeholder="Example: 16GB/ 512GB/ 2TB">
                            </div>
                        </div>
                    </div>

                    <div class="form-card" id="compat-panel" style="margin-top:25px;">
                        <h3><i class="bi bi-cpu"></i>Hardware Intelligence</h3>
                        <div class="form-row">
                            <div class="form-group sp-item" id="sp-socket">
                                <label for="socketType">CPU Socket Type</label>
                                <input type="text" name="socketType" class="form-control"
                                    value="<?= esc($product['socketType']) ?>" placeholder="Example: AM5, LGA1700">
                            </div>

                            <div class="form-group sp-item" id="sp-gen">
                                <label for="chipset">Processor Gen / GPU Series</label>
                                <input type="text" name="generation" class="form-control"
                                    value="<?= esc($product['Generation']) ?>"
                                    placeholder="Example: 14th Gen, RTX 50 Series">
                            </div>

                            <div class="form-group sp-item" id="sp-mem">
                                <label for="memoryType">RAM Support /Type</label>
                                <select name="memoryType" id="memoryType" class="form-control">
                                    <option value="">Select Type</option>
                                    <option value="DDR4" <?= ($product['MemoryType'] == 'DDR4') ? 'selected' : '' ?>>DDR4
                                    </option>
                                    <option value="DDR5" <?= ($product['MemoryType'] == 'DDR5') ? 'selected' : '' ?>>DDR5
                                    </option>
                                </select>
                            </div>

                            <div class="form-group sp-item" id="sp-mem-slots">
                                <label for="memorySlots">Memory Slots (Motherboard)</label>
                                <input type="number" name="memorySlots" class="form-control"
                                    value="<?= esc($product['memorySlots'] ?? '') ?>" placeholder="Example: 2 or 4"
                                    min="0" max="100000000">
                            </div>

                            <div class="form-group sp-item" id="sp-ram-modules">
                                <label for="ramModules">RAM Modules (Kit Size)</label>
                                <input type="number" name="ramModules" class="form-control"
                                    value="<?= esc($product['ramModules'] ?? '') ?>" placeholder="Example: 1, 2, or 4"
                                    min="0" max="100000000">
                            </div>

                            <div class="form-group sp-item" id="sp-watt">
                                <label for="powerWattage">Power Wattage / TDP (W)</label>
                                <input type="number" name="powerWattage" class="form-control"
                                    value="<?= esc($product['powerWattage']) ?>" placeholder="Example: 850 or 125"
                                    min="0" max="100000000">
                            </div>

                            <div class="form-group sp-item" id="sp-ff">
                                <label for="formFactor">Form Factor (Size)</label>
                                <select name="formFactor" class="form-control" id="formFactor">
                                    <option value="">Select Form Factor</option>
                                    <option value="ATX" <?= ($product['formFactor'] == 'ATX') ? 'selected' : '' ?>>ATX
                                    </option>
                                    <option value="Micro-ATX" <?= ($product['formFactor'] == 'Micro-ATX') ? 'selected' : '' ?>>Micro-ATX</option>
                                    <option value="Mini-ITX" <?= ($product['formFactor'] == 'Mini-ITX') ? 'selected' : '' ?>>Mini-ITX</option>
                                </select>
                            </div>

                            <div class="form-group sp-item" id="sp-dim">
                                <label for="dimension_mm" id="lbl-dim">Dimension (mm)</label>
                                <input type="number" name="dimension_mm" class="form-control"
                                    value="<?= esc($product['dimension_mm']) ?>" placeholder="Example: 360" min="0"
                                    max="100000000">
                            </div>

                            <div class="form-group sp-item" id="sp-max">
                                <label for="maxGpuLen">Max GPU Clearance (mm)</label>
                                <input type="number" name="maxGpuLen" class="form-control"
                                    value="<?= esc($product['maxGpuLen']) ?>" placeholder="Example: 300" min="0"
                                    max="100000000">
                            </div>

                            <div class="form-group sp-item" id="sp-cooler">
                                <label for="includesCooler">Includes Cooler?</label>
                                <select name="includesCooler" class="form-control">
                                    <option value="">Select Option</option>
                                    <option value="Yes" <?= ($product['includesCooler'] == 'Yes') ? 'selected' : '' ?>>Yes
                                    </option>
                                    <option value="No" <?= ($product['includesCooler'] == 'No') ? 'selected' : '' ?>>No
                                    </option>
                                </select>
                            </div>

                            <div class="form-group sp-item" id="sp-max-mem">
                                <label for="maxMemory">Max Memory Support (GB)</label>
                                <input type="number" name="maxMemory" class="form-control"
                                    value="<?= esc($product['maxMemory']) ?>" placeholder="Example: 64" min="0"
                                    max="100000000">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-col">
                <div class="form-card">
                    <h3><i class="bi bi-tags-fill"></i> Classification</h3>
                    <div class="form-group">
                        <label class="required">Category</label>
                        <select name="category_id" id="cat-sel" class="form-control" style="width: 100%;" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['Category_ID'] ?>" <?= ($product['Category_ID'] == $c['Category_ID']) ? 'selected' : '' ?>>
                                    <?= esc($c['Category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="required">Brand</label>
                        <select name="brand_id" id="brand-sel" class="form-control" style="width: 100%;" required>
                            <option value="">-- Select Brand --</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= $b['Brand_ID'] ?>" <?= ($product['Brand_ID'] == $b['Brand_ID']) ? 'selected' : '' ?>>
                                    <?= esc($b['Brand_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="required">Price (RM)</label>
                            <input type="number" step="0.01" name="price" class="form-control"
                                value="<?= esc($product['Price']) ?>" min="0" max="100000000" required>
                        </div>
                        <div class="form-group">
                            <label class="required">Stock</label>
                            <input type="number" name="stock" class="form-control"
                                value="<?= esc($product['stockQuantity']) ?>" min="0" max="100000000" required>
                        </div>
                    </div>
                </div>

                <div class="form-card" style="margin-top:25px;">
                    <h3><i class="bi bi-images"></i> Product Gallery (Max 4)</h3>
                    <div class="gallery-grid">
                        <?php
                        $db_images = [$product['imageUrl'], $product['image2'], $product['image3'], $product['image4']];
                        for ($i = 1; $i <= 4; $i++):
                            $current_img = $db_images[$i - 1];
                            $final_img_src = '';

                            if (!empty($current_img)) {
                                $clean_img = str_replace(['../uploads/', 'uploads/', '../'], '', $current_img);
                                if (strpos($clean_img, 'http') === 0) {
                                    $final_img_src = $clean_img;
                                } else {
                                    $final_img_src = 'uploads/' . $clean_img;
                                }
                            }
                            $has_img = !empty($final_img_src);
                            ?>
                            <div class="upload-box">
                                <input type="file" name="<?= $i == 1 ? 'product_image' : 'image' . $i ?>"
                                    onchange="previewImg(this, 'preview<?= $i ?>')">
                                <i class="bi bi-camera" style="<?= $has_img ? 'display:none;' : '' ?>"></i>
                                <span style="font-size:0.75rem; color: #94a3b8; <?= $has_img ? 'display:none;' : '' ?>">
                                    <?= $i == 1 ? 'Main Cover' : 'Angle ' . $i ?>
                                </span>
                                <img id="preview<?= $i ?>" src="<?= $has_img ? esc($final_img_src) : '' ?>"
                                    style="<?= $has_img ? 'display:block;' : '' ?>"
                                    onerror="this.style.display='none'; this.previousElementSibling.style.display='inline'; this.previousElementSibling.previousElementSibling.style.display='inline';">
                            </div>
                        <?php endfor; ?>
                    </div>
                    <small style="color: #64748b; display: block; margin-top: 15px; text-align: center;">
                        * Uploading a new image will overwrite the existing one.
                    </small>
                </div>

                <button type="submit" class="btn-submit"><i class="bi bi-floppy-fill"></i> Save Changes</button>
            </div>
        </form>
    </div>

    <script src="../js/edit_product.js"></script>
</body>

</html>