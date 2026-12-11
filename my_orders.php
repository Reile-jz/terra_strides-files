<?php
session_start();
require_once 'dbh.php';

// Only signed-in users can see this page
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php#account");
    exit();
}

// Get every order that belongs to the signed-in user, newest first
$user_id = (int) $_SESSION['user_id'];
$sql = "SELECT o.order_id, p.title, o.selected_color, o.selected_size, o.total_amount, o.order_status, o.created_at
        FROM orders o
        INNER JOIN products p ON o.product_id = p.product_id
        WHERE o.user_id = $user_id
        ORDER BY o.created_at DESC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>My Orders — Terra Strides</title>
</head>
<body>
    <!-- Simple top bar with a link back to the store and logout -->
    <nav id="nav">
        <div class="navTop">
            <div class="navItem"><a href="index.php"><img src="./img/logo.png" alt="Terra Strides"></a></div>
            <div class="navItem" style="display:flex;gap:16px;align-items:center;">
                <a href="index.php" class="shopMore" style="color:#fff;text-decoration:none;">Back to Store</a>
                <a href="process.php?logout=1" style="color:#ff6b6b;text-decoration:none;">Logout</a>
            </div>
        </div>
    </nav>

    <!-- ORDER HISTORY LIST -->
    <section class="servicesSection">
        <div class="sectionHeader">
            <p class="eyebrow">Order History</p>
            <h2><?php echo htmlspecialchars($_SESSION['full_name']); ?>'s Orders</h2>
        </div>

        <div class="serviceGrid" style="grid-template-columns:1fr;">
            <?php if (mysqli_num_rows($result) === 0): ?>
                <!-- No orders found for this user -->
                <div class="serviceCard"><p>No orders yet. <a href="index.php#product">Shop sneakers now</a>.</p></div>
            <?php else: ?>
                <?php // Loop through each order row and print one card per order ?>
                <?php while ($order = mysqli_fetch_assoc($result)): ?>
                    <div class="serviceCard" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                        <div>
                            <h3>Order #<?php echo (int) $order['order_id']; ?> — <?php echo htmlspecialchars($order['title']); ?></h3>
                            <p>Color: <strong><?php echo htmlspecialchars($order['selected_color']); ?></strong> | Size: <strong><?php echo htmlspecialchars($order['selected_size']); ?></strong> | Placed: <?php echo htmlspecialchars($order['created_at']); ?></p>
                        </div>
                        <div style="text-align:right;">
                            <strong style="font-size:1.3rem;">$<?php echo number_format((float) $order['total_amount'], 2); ?></strong><br>
                            <span>Status: <strong><?php echo htmlspecialchars($order['order_status']); ?></strong></span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </section>
</body>
</html>