<?php
// ============================================================
// ADMIN PANEL - products, users, and orders (create / read / update / delete)
// ============================================================

// Start the session so we can read who is logged in
session_start();
require_once 'dbh.php';

// ---------- ADMIN-ONLY GUARD ----------
// If nobody is logged in, or the logged-in user is not an admin, send them to the sign in form
if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header("Location: index.php#account");
    exit();
}

// ---------- IMAGE UPLOAD HELPER ----------
// Returns: the saved path (string), null if no file was chosen, or false if the upload failed
function upload_image($field) {
    // No file chosen at all
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    // Something went wrong during the upload
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Only allow these image types
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return false;
    }

    // Build a unique file name so uploads never overwrite each other
    $newname = 'product_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    $target  = __DIR__ . '/img/' . $newname;

    // Move the uploaded file into the img folder
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
        return false;
    }

    // Return the path that the database and the website will use
    return './img/' . $newname;
}

// ---------- ALLOWED ORDER STATUSES ----------
// These must match the order_status enum in the database.
$status_options = ['Pending', 'Payment Confirming', 'Processing', 'Out for Delivery', 'Delivered', 'Cancelled'];

// ============================================================
// HANDLE ALL POST ACTIONS (forms on this same page)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ---------- ACTION 1: ADD PRODUCT ----------
    if ($action === 'add_product') {
        // Clean every text field before using it in SQL (same style as process.php)
        $title       = mysqli_real_escape_string($conn, trim($_POST['title'] ?? ''));
        $description = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
        $color1_code = mysqli_real_escape_string($conn, trim($_POST['color1_code'] ?? ''));
        $color2_code = mysqli_real_escape_string($conn, trim($_POST['color2_code'] ?? ''));
        $price       = (float) ($_POST['price'] ?? 0);
        $stock       = (int) ($_POST['stock'] ?? 0);

        // Upload the two product images
        $color1_img = upload_image('color1_img');
        $color2_img = upload_image('color2_img');

        // Validate text fields first
        if ($title === '' || $description === '' || $color1_code === '' || $color2_code === '' || $price <= 0 || $stock < 0) {
            $_SESSION['admin_msg'] = "Please fill in every field correctly (price must be above 0).";
        }
        // Both images are required when creating a new product
        elseif ($color1_img === null || $color2_img === null) {
            $_SESSION['admin_msg'] = "Please upload both product images.";
        }
        // The upload helper returned false = bad file type or move failed
        elseif ($color1_img === false || $color2_img === false) {
            $_SESSION['admin_msg'] = "Image upload failed. Use jpg, png, webp or gif.";
        }
        else {
            // Insert the new product row
            $sql = "INSERT INTO products (title, price, description, color1_code, color1_img, color2_code, color2_img, stock)
                    VALUES ('$title', $price, '$description', '$color1_code', '$color1_img', '$color2_code', '$color2_img', $stock)";

            if (mysqli_query($conn, $sql)) {
                $_SESSION['admin_msg'] = "Product added: " . stripslashes($title);
            } else {
                $_SESSION['admin_msg'] = "Could not add product.";
            }
        }

        // Redirect back to admin.php so refreshing the page does not re-submit the form
        header("Location: admin.php");
        exit();
    }

    // ---------- ACTION 2: UPDATE PRODUCT (edit) ----------
    if ($action === 'update_product') {
        $product_id  = (int) ($_POST['product_id'] ?? 0);
        $title       = mysqli_real_escape_string($conn, trim($_POST['title'] ?? ''));
        $description = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
        $color1_code = mysqli_real_escape_string($conn, trim($_POST['color1_code'] ?? ''));
        $color2_code = mysqli_real_escape_string($conn, trim($_POST['color2_code'] ?? ''));
        $price       = (float) ($_POST['price'] ?? 0);
        $stock       = (int) ($_POST['stock'] ?? 0);

        // Load the current row so old images are kept when no new file is uploaded
        $old_res  = mysqli_query($conn, "SELECT color1_img, color2_img FROM products WHERE product_id = $product_id");
        $old_prod = mysqli_fetch_assoc($old_res);

        if (!$old_prod) {
            $_SESSION['admin_msg'] = "Product not found.";
            header("Location: admin.php");
            exit();
        }

        // Try to upload new images (null = keep the old image)
        $new_color1_img = upload_image('color1_img');
        $new_color2_img = upload_image('color2_img');

        if ($title === '' || $description === '' || $color1_code === '' || $color2_code === '' || $price <= 0 || $stock < 0) {
            $_SESSION['admin_msg'] = "Please fill in every field correctly (price must be above 0).";
        }
        elseif ($new_color1_img === false || $new_color2_img === false) {
            $_SESSION['admin_msg'] = "Image upload failed. Use jpg, png, webp or gif.";
        }
        else {
            // If a new image was uploaded use it, otherwise keep the old path
            $color1_img = is_string($new_color1_img) ? $new_color1_img : $old_prod['color1_img'];
            $color2_img = is_string($new_color2_img) ? $new_color2_img : $old_prod['color2_img'];

            // Update the product row
            $sql = "UPDATE products SET
                        title       = '$title',
                        price       = $price,
                        description = '$description',
                        color1_code = '$color1_code',
                        color1_img  = '$color1_img',
                        color2_code = '$color2_code',
                        color2_img  = '$color2_img',
                        stock       = $stock
                    WHERE product_id = $product_id";

            if (mysqli_query($conn, $sql)) {
                $_SESSION['admin_msg'] = "Product updated: " . stripslashes($title);
            } else {
                $_SESSION['admin_msg'] = "Could not update product.";
            }
        }

        header("Location: admin.php");
        exit();
    }

    // ---------- ACTION 3: DELETE PRODUCT ----------
    if ($action === 'delete_product') {
        $product_id = (int) ($_POST['product_id'] ?? 0);

        // The database blocks deleting a product that is used by an order,
        // so check first and show a friendly message instead of an SQL error
        $check = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE product_id = $product_id");
        $count = mysqli_fetch_assoc($check);

        if ((int) $count['total'] > 0) {
            $_SESSION['admin_msg'] = "Cannot delete: this product has existing orders.";
        }
        elseif (mysqli_query($conn, "DELETE FROM products WHERE product_id = $product_id")) {
            $_SESSION['admin_msg'] = "Product deleted.";
        }
        else {
            $_SESSION['admin_msg'] = "Could not delete product.";
        }

        header("Location: admin.php");
        exit();
    }

    // ---------- ACTION 4: ADD USER ----------
    if ($action === 'add_user') {
        $full_name = mysqli_real_escape_string($conn, trim($_POST['full_name'] ?? ''));
        $email     = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
        $password  = $_POST['password'] ?? '';

        // Basic validation, same rules as the public sign up form
        if ($full_name === '' || $email === '' || strlen($password) < 6) {
            $_SESSION['admin_msg'] = "Check all user fields (password must be at least 6 characters).";
        }
        else {
            // Emails must be unique, so check if it is already used
            $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$email'");
            if (mysqli_num_rows($check) > 0) {
                $_SESSION['admin_msg'] = "That email is already registered.";
            }
            else {
                // Hash the password exactly like process.php does
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (full_name, email, password_hash) VALUES ('$full_name', '$email', '$hashed_password')";

                if (mysqli_query($conn, $sql)) {
                    $_SESSION['admin_msg'] = "User created: " . stripslashes($full_name);
                } else {
                    $_SESSION['admin_msg'] = "Could not create user.";
                }
            }
        }

        header("Location: admin.php");
        exit();
    }

    // ---------- ACTION 5: DELETE USER ----------
    if ($action === 'delete_user') {
        $user_id = (int) ($_POST['user_id'] ?? 0);

        // An admin should not be able to delete their own account
        if ($user_id === (int) $_SESSION['user_id']) {
            $_SESSION['admin_msg'] = "You cannot delete your own account.";
        }
        elseif (mysqli_query($conn, "DELETE FROM users WHERE user_id = $user_id")) {
            // Orders stay in the database; their user_id becomes NULL automatically
            $_SESSION['admin_msg'] = "User deleted.";
        }
        else {
            $_SESSION['admin_msg'] = "Could not delete user.";
        }

        header("Location: admin.php");
        exit();
    }

    // ---------- ACTION 6: UPDATE ORDER STATUS ----------
    // Changes an order's status (Pending, Payment Confirming, Out for Delivery, etc.)
    if ($action === 'update_order_status') {
        // Read the target order ID and the chosen status from the form
        $order_id   = (int) ($_POST['order_id'] ?? 0);
        $new_status = $_POST['order_status'] ?? '';

        // Only accept a status from the allowed list so invalid values cannot be saved
        if (!in_array($new_status, $status_options, true)) {
            $_SESSION['admin_msg'] = "Invalid order status.";
        }
        else {
            // Escape the string and update the order_status column in the database
            $safe_status = mysqli_real_escape_string($conn, $new_status);
            if (mysqli_query($conn, "UPDATE orders SET order_status = '$safe_status' WHERE order_id = $order_id")) {
                $_SESSION['admin_msg'] = "Order #$order_id status updated to $safe_status.";
            } else {
                $_SESSION['admin_msg'] = "Could not update the order status.";
            }
        }

        // Redirect back so refreshing the page does not re-submit the form
        header("Location: admin.php");
        exit();
    }

    // ---------- ACTION 7: DELETE ORDER ----------
    // Permanently removes a customer order row from the orders table
    if ($action === 'delete_order') {
        // Cast order_id to an integer for safe SQL usage
        $order_id = (int) ($_POST['order_id'] ?? 0);

        // Delete the matching order record and save a status banner message
        if (mysqli_query($conn, "DELETE FROM orders WHERE order_id = $order_id")) {
            $_SESSION['admin_msg'] = "Order #$order_id deleted.";
        } else {
            $_SESSION['admin_msg'] = "Could not delete order.";
        }

        // Redirect back so refreshing the page does not re-submit the delete action
        header("Location: admin.php");
        exit();
    }
}

// ---------- LOAD THE PRODUCT BEING EDITED (if any) ----------
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $edit_res = mysqli_query($conn, "SELECT * FROM products WHERE product_id = $edit_id");
    $edit_product = mysqli_fetch_assoc($edit_res);
}

// ---------- LOAD ALL PRODUCTS FOR THE TABLE ----------
$products_res = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id ASC");

// ---------- LOAD ALL USERS FOR THE TABLE ----------
$users_res = mysqli_query($conn, "SELECT user_id, full_name, email, created_at, is_admin FROM users ORDER BY user_id ASC");

// ---------- LOAD ALL ORDERS FOR THE TABLE (ORDER HISTORY) ----------
// Join products so each row shows the shoe title along with customer and item details.
// Ordered newest/highest at the top down to oldest/lowest at the bottom.
$orders_res = mysqli_query($conn, "SELECT o.order_id, o.customer_name, o.phone, o.address, o.selected_color, o.selected_size, o.total_amount, o.order_status, o.created_at, p.title
                                   FROM orders o
                                   INNER JOIN products p ON o.product_id = p.product_id
                                   ORDER BY o.created_at DESC, o.order_id DESC");

// ---------- GRAB ONE-TIME MESSAGE (same pattern as index.php) ----------
$msg = $_SESSION['admin_msg'] ?? null;
unset($_SESSION['admin_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Terra Strides</title>
    <style>
        /* Simple self-contained styles so style.css is not touched */

        /* ---------- Global page reset ---------- */
        * { box-sizing: border-box; }
        body { font-family: 'Lato', Arial, sans-serif; background: #f2f2f2; margin: 0; color: #222; }

        /* ---------- Dark top navigation bar ---------- */
        .adminNav { background: #111; color: #fff; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .adminNav .brand { font-weight: 900; letter-spacing: 1px; text-decoration: none; color: #fff; }
        .adminNav .links { display: flex; gap: 16px; align-items: center; }
        .adminNav .links a { color: #fff; text-decoration: none; font-size: 14px; }

        /* ---------- Page wrapper and message banner ---------- */
        .adminWrap { max-width: 1250px; margin: 24px auto; padding: 0 16px; }
        .adminMsg { background: #111; color: #fff; border-left: 5px solid #2e7d32; padding: 12px 16px; margin-bottom: 20px; }

        /* ---------- White cards that hold each section ---------- */
        .adminCard { background: #fff; border: 1px solid #ddd; border-radius: 6px; padding: 20px; margin-bottom: 28px; }
        .adminCard h2 { margin-top: 0; font-size: 20px; }

        /* ---------- Data tables for products and users ---------- */
        .adminTable { width: 100%; border-collapse: collapse; font-size: 13px; }
        .adminTable th, .adminTable td { border: 1px solid #ddd; padding: 8px; text-align: left; vertical-align: top; }
        .adminTable th { background: #eee; }
        .adminTable tr:nth-child(even) td { background: #fafafa; }
        .adminTable .desc { max-width: 190px; }

        /* ---------- Add / edit forms ---------- */
        .adminForm { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .adminForm .full { grid-column: 1 / -1; }
        .adminForm label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 4px; }
        .adminForm input, .adminForm textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; font-size: 14px; }
        .adminForm textarea { min-height: 80px; resize: vertical; }
        .currentImg { display: block; font-size: 11px; color: #666; margin-top: 4px; word-break: break-all; }

        /* ---------- Coloured buttons (edit / delete / save / cancel) ---------- */
        .btn { display: inline-block; padding: 7px 12px; border: none; border-radius: 4px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; color: #fff; }
        .btn-edit { background: #1565c0; }
        .btn-delete { background: #c62828; }
        .btn-save { background: #2e7d32; }
        .btn-grey { background: #616161; }
        .actions { display: flex; gap: 6px; align-items: center; }

        /* ---------- Status dropdown inside the orders table ---------- */
        .adminTable select { padding: 7px 8px; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; font-size: 13px; }

        /* ---------- On small screens, forms become one column ---------- */
        @media (max-width: 700px) { .adminForm { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <!-- Top bar: links back to the store and out of the account -->
    <div class="adminNav">
        <a href="index.php" class="brand">TERRA STRIDES ADMIN</a>
        <div class="links">
            <a href="index.php">Back to Store</a>
            <a href="my_orders.php">My Orders</a>
            <span>Signed in as <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="process.php?logout=1" style="color:#ff6b6b;">Logout</a>
        </div>
    </div>

    <div class="adminWrap">

        <!-- One-time success / error message -->
        <?php if ($msg): ?>
            <div class="adminMsg"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <!-- ============================================================ -->
        <!-- PRODUCTS CARD                                                  -->
        <!-- ============================================================ -->
        <div class="adminCard">
            <h2>Products</h2>

            <!-- Product list table: same columns as the database -->
            <div style="overflow-x:auto;">
                <table class="adminTable">
                    <tr>
                        <th>product_id</th>
                        <th>title</th>
                        <th>price</th>
                        <th>description</th>
                        <th>color1_code</th>
                        <th>color1_img</th>
                        <th>color2_code</th>
                        <th>color2_img</th>
                        <th>stock</th>
                        <th>Actions</th>
                    </tr>

                    <?php if (mysqli_num_rows($products_res) === 0): ?>
                        <tr><td colspan="10">No products yet. Add one below.</td></tr>
                    <?php else: ?>
                        <!-- Loop through every product row -->
                        <?php while ($p = mysqli_fetch_assoc($products_res)): ?>
                            <tr>
                                <td><?php echo (int) $p['product_id']; ?></td>
                                <td><?php echo htmlspecialchars($p['title']); ?></td>
                                <td>$<?php echo number_format((float) $p['price'], 2); ?></td>
                                <td class="desc"><?php echo htmlspecialchars($p['description']); ?></td>
                                <td><?php echo htmlspecialchars($p['color1_code']); ?></td>
                                <td><?php echo htmlspecialchars($p['color1_img']); ?></td>
                                <td><?php echo htmlspecialchars($p['color2_code']); ?></td>
                                <td><?php echo htmlspecialchars($p['color2_img']); ?></td>
                                <td><?php echo (int) $p['stock']; ?></td>
                                <td>
                                    <div class="actions">
                                        <!-- Edit: reloads this page with the product loaded into the form -->
                                        <a class="btn btn-edit" href="admin.php?edit=<?php echo (int) $p['product_id']; ?>">Edit</a>

                                        <!-- Delete: asks for confirmation first -->
                                        <form method="POST" action="admin.php" onsubmit="return confirm('Delete this product?');">
                                            <input type="hidden" name="action" value="delete_product">
                                            <input type="hidden" name="product_id" value="<?php echo (int) $p['product_id']; ?>">
                                            <button type="submit" class="btn btn-delete">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </table>
            </div>

            <br>

            <!-- Add / Edit product form -->
            <h3><?php echo $edit_product ? 'Edit Product #' . (int) $edit_product['product_id'] : 'Add New Product'; ?></h3>

            <form method="POST" action="admin.php" enctype="multipart/form-data" class="adminForm">
                <!-- Tell process side whether this is an add or an update -->
                <input type="hidden" name="action" value="<?php echo $edit_product ? 'update_product' : 'add_product'; ?>">
                <?php if ($edit_product): ?>
                    <input type="hidden" name="product_id" value="<?php echo (int) $edit_product['product_id']; ?>">
                <?php endif; ?>

                <!-- Text fields, pre-filled when editing -->
                <div>
                    <label>Title</label>
                    <input type="text" name="title" value="<?php echo $edit_product ? htmlspecialchars($edit_product['title']) : ''; ?>" required>
                </div>
                <div>
                    <label>Price</label>
                    <input type="number" name="price" step="0.01" min="0.01" value="<?php echo $edit_product ? htmlspecialchars($edit_product['price']) : ''; ?>" required>
                </div>
                <div class="full">
                    <label>Description</label>
                    <textarea name="description" required><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                </div>
                <div>
                    <label>Color 1 code (example: red)</label>
                    <input type="text" name="color1_code" value="<?php echo $edit_product ? htmlspecialchars($edit_product['color1_code']) : ''; ?>" required>
                </div>
                <div>
                    <label>Color 1 image <?php echo $edit_product ? '(leave empty to keep current)' : ''; ?></label>
                    <input type="file" name="color1_img" accept="image/*" <?php echo $edit_product ? '' : 'required'; ?>>
                    <?php if ($edit_product): ?>
                        <span class="currentImg">Current: <?php echo htmlspecialchars($edit_product['color1_img']); ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <label>Color 2 code (example: black)</label>
                    <input type="text" name="color2_code" value="<?php echo $edit_product ? htmlspecialchars($edit_product['color2_code']) : ''; ?>" required>
                </div>
                <div>
                    <label>Color 2 image <?php echo $edit_product ? '(leave empty to keep current)' : ''; ?></label>
                    <input type="file" name="color2_img" accept="image/*" <?php echo $edit_product ? '' : 'required'; ?>>
                    <?php if ($edit_product): ?>
                        <span class="currentImg">Current: <?php echo htmlspecialchars($edit_product['color2_img']); ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <label>Stock</label>
                    <input type="number" name="stock" min="0" value="<?php echo $edit_product ? (int) $edit_product['stock'] : 20; ?>" required>
                </div>

                <!-- Submit button and cancel link when editing -->
                <div class="full actions">
                    <button type="submit" class="btn btn-save"><?php echo $edit_product ? 'Save Changes' : 'Add Product'; ?></button>
                    <?php if ($edit_product): ?>
                        <a href="admin.php" class="btn btn-grey">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- ============================================================ -->
        <!-- USERS CARD                                                     -->
        <!-- ============================================================ -->
        <div class="adminCard">
            <h2>Users</h2>

            <!-- User list table (never shows password hashes) -->
            <div style="overflow-x:auto;">
                <table class="adminTable">
                    <tr>
                        <th>user_id</th>
                        <th>full_name</th>
                        <th>email</th>
                        <th>created_at</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>

                    <!-- Loop through every user row -->
                    <?php while ($u = mysqli_fetch_assoc($users_res)): ?>
                        <tr>
                            <td><?php echo (int) $u['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                            <td><?php echo ((int) $u['is_admin'] === 1) ? 'Admin' : 'Customer'; ?></td>
                            <td>
                                <?php if ((int) $u['user_id'] === (int) $_SESSION['user_id']): ?>
                                    <!-- Do not show a delete button for the signed-in admin -->
                                    (you)
                                <?php else: ?>
                                    <!-- Delete: asks for confirmation first -->
                                    <form method="POST" action="admin.php" onsubmit="return confirm('Delete this user? Their orders will stay.');">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $u['user_id']; ?>">
                                        <button type="submit" class="btn btn-delete">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>

            <br>

            <!-- Create user form -->
            <h3>Create User</h3>
            <form method="POST" action="admin.php" class="adminForm">
                <input type="hidden" name="action" value="add_user">

                <div>
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="John Doe" required>
                </div>
                <div>
                    <label>Email</label>
                    <input type="email" name="email" placeholder="you@example.com" required>
                </div>
                <div>
                    <label>Password (minimum 6 characters)</label>
                    <input type="password" name="password" placeholder="Enter password" required>
                </div>

                <div class="full actions">
                    <button type="submit" class="btn btn-save">Create User</button>
                </div>
            </form>
        </div>

        <!-- ============================================================ -->
        <!-- ORDERS CARD (FULL ORDER HISTORY: NEWEST TOP, OLDEST BOTTOM)    -->
        <!-- ============================================================ -->
        <div class="adminCard">
            <h2>Orders</h2>

            <!-- Order history table: newest/highest at the top, oldest at the bottom -->
            <div style="overflow-x:auto;">
                <table class="adminTable">
                    <tr>
                        <th>order_id</th>
                        <th>customer_name</th>
                        <th>phone</th>
                        <th>address</th>
                        <th>product</th>
                        <th>color / size</th>
                        <th>total_amount</th>
                        <th>created_at</th>
                        <th>Actions</th>
                    </tr>

                    <?php if (mysqli_num_rows($orders_res) === 0): ?>
                        <tr><td colspan="9">No orders yet.</td></tr>
                    <?php else: ?>
                        <!-- Loop through every order row from most recent to oldest -->
                        <?php while ($o = mysqli_fetch_assoc($orders_res)): ?>
                            <tr>
                                <td><?php echo (int) $o['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($o['phone']); ?></td>
                                <td class="desc"><?php echo htmlspecialchars($o['address']); ?></td>
                                <td><?php echo htmlspecialchars($o['title']); ?></td>
                                <td><?php echo htmlspecialchars($o['selected_color']); ?> / <?php echo htmlspecialchars($o['selected_size']); ?></td>
                                <td>$<?php echo number_format((float) $o['total_amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($o['created_at']); ?></td>
                                <td>
                                    <div class="actions">
                                        <!-- Update status form: pick a new status and press Update -->
                                        <form method="POST" action="admin.php" class="actions">
                                            <input type="hidden" name="action" value="update_order_status">
                                            <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                            <select name="order_status">
                                                <?php foreach ($status_options as $status_option): ?>
                                                    <option value="<?php echo htmlspecialchars($status_option); ?>" <?php echo ($o['order_status'] === $status_option) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($status_option); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-save">Update</button>
                                        </form>

                                        <!-- Delete order form: asks for confirmation before deleting -->
                                        <form method="POST" action="admin.php" onsubmit="return confirm('Delete Order #<?php echo (int) $o['order_id']; ?>?');">
                                            <input type="hidden" name="action" value="delete_order">
                                            <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                            <button type="submit" class="btn btn-delete">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </table>
            </div>
        </div>

    </div>
</body>
</html>