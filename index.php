<?php
session_start();
require_once 'dbh.php';

// Handle Search Bar (GET)
// Read the text the visitor typed in the search box (?q=...). Trim removes extra spaces.
$search = trim($_GET['q'] ?? '');
$not_found = false;

// If a search was typed, look for matching products by title or description
if ($search !== '') {
    $safe_search = mysqli_real_escape_string($conn, $search);
    $res = mysqli_query($conn, "SELECT * FROM products WHERE title LIKE '%$safe_search%' OR description LIKE '%$safe_search%' ORDER BY product_id ASC");
    // No matches? Show every product instead and display a notice
    if (mysqli_num_rows($res) === 0) {
        $not_found = true;
        $res = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id ASC");
    }
} else {
    $res = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id ASC");
}

// Build a simple PHP list of products so the page and JavaScript can use it
$products = [];
while ($row = mysqli_fetch_assoc($res)) {
    $products[] = [
        'id'          => (int) $row['product_id'],
        'title'       => $row['title'],
        'price'       => (float) $row['price'],
        'description' => $row['description'],
        'stock'       => (int) $row['stock'],
        'colors'      => [
            ['code' => $row['color1_code'], 'img' => $row['color1_img']],
            ['code' => $row['color2_code'], 'img' => $row['color2_img']],
        ],
    ];
}

// Grab one-time notification message if set
$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <!-- Page settings, Google font, and the main stylesheet -->
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,100;0,300;0,400;0,700;0,900;1,100;1,300;1,400;1,700;1,900&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <title>Terra Strides</title>
    </head>
    <body>
        <!-- One-time message banner (set by process.php, then cleared) -->
        <?php if ($msg): ?>
            <div style="background:#111;color:#fff;border-bottom:2px solid green;text-align:center;padding:12px;font-weight:700;">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <!-- Banner shown when a search had no matches -->
        <?php if ($not_found): ?>
            <div style="background:#333;color:#fff;text-align:center;padding:10px;font-size:14px;">
                No shoes matched "<?php echo htmlspecialchars($search); ?>" — showing all products.
            </div>
        <?php endif; ?>

        <!-- NAVIGATION: logo, search box, account links, and product menu -->
        <nav id="nav">
            <div class="navTop">
                <div class="navItem">
                    <a href="index.php"><img src="./img/logo.png" alt="/"></a>
                </div>
                <div class="navItem">
                    <form class="search" action="index.php#product" method="GET" style="margin:0;">
                        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" class="searchInput" placeholder="Search products..." style="color:#fff;outline:none;">
                        <button type="submit" style="background:none;border:none;padding:0;cursor:pointer;display:flex;">
                            <img src="./img/search.png" alt="" class="searchIcon" style="width: 20px; height: 20px;">
                        </button>
                    </form>
                </div>
                <div class="navItem" style="display:flex;gap:16px;align-items:center;">
                    <a href="#product" class="shopMore" style="color:#fff;text-decoration:none;">Shop More!</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="my_orders.php" style="color:#fff;font-size:14px;text-decoration:none;">My Orders (<?php echo htmlspecialchars($_SESSION['full_name']); ?>)</a>
                        <?php // Show the Admin Panel link only for admin accounts ?>
                        <?php if (!empty($_SESSION['is_admin'])): ?>
                            <a href="admin.php" style="color:#90caf9;font-size:14px;text-decoration:none;">Admin Panel</a>
                        <?php endif; ?>
                        <a href="process.php?logout=1" style="color:#ff6b6b;font-size:14px;text-decoration:none;">Logout</a>
                    <?php else: ?>
                        <a href="#account" style="color:#ccc;font-size:14px;text-decoration:none;">Sign In</a>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Product names across the bottom of the nav (click to change slider slide) -->
            <div class="navBottom">
                <?php foreach ($products as $p): ?>
                    <h3 class="menuItem"><?php echo htmlspecialchars($p['title']); ?></h3>
                <?php endforeach; ?>
                <?php if ($search !== ''): ?>
                    <a href="index.php" style="color:#90caf9;margin-left:15px;font-size:14px;text-decoration:none;">Clear Search</a>
                <?php endif; ?>
            </div>
        </nav>

        <!-- HERO SLIDER: one full-width slide per product -->
        <div class="slider">
            <div class="sliderWrapper">
                <?php foreach ($products as $p): ?>
                    <div class="sliderItem">
                        <img src="<?php echo htmlspecialchars($p['colors'][0]['img']); ?>" alt="" class="sliderImg">
                        <div class="sliderBg"></div>
                        <h1 class="sliderTitle">NEW <br> SEASON <br> <?php echo htmlspecialchars($p['title']); ?></h1>
                        <h2 class="sliderPrice"><?php echo (int) $p['price']; ?>$</h2>
                        <a href="#product">
                            <button class="buyButton">BUY NOW!</button>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- FOUR FEATURE BADGES: shipping, returns, payment, support -->
        <div class="feature">
            <div class="features">
                <img src="./img/shipping.png" alt="Free shipping icon" class="featureImg">
                <span class="featureTitle">FREE SHIPPING</span>
                <span class="featureDescription">Free delivery worldwide</span>
            </div>
            <div class="features">
                <img src="./img/return.png" alt="Easy returns icon" class="featureImg">
                <span class="featureTitle">30-DAY RETURNS</span>
                <span class="featureDescription">Easy returns and exchanges</span>
            </div>
            <div class="features">
                <img src="./img/payment.png" alt="Secure payments icon" class="featureImg">
                <span class="featureTitle">SECURE PAYMENT</span>
                <span class="featureDescription">Secure transactions and payments</span>
            </div>
            <div class="features">
                <img src="./img/support.png" alt="Support icon" class="featureImg">
                <span class="featureTitle">24/7 SUPPORT</span>
                <span class="featureDescription">Help whenever you need it</span>
            </div>
        </div>

        <!-- FEATURED PRODUCT: picture, details, colors, sizes, and checkout form -->
        <div class="product" id="product">
            <img src="<?php echo htmlspecialchars($products[0]['colors'][0]['img']); ?>" alt="" class="productImg">
            <div class="productDetails">
                <h1 class="productTitle"><?php echo htmlspecialchars($products[0]['title']); ?></h1>
                <h2 class="productPrice"><?php echo (int) $products[0]['price']; ?>$</h2>
                <p class="productDescription"><?php echo htmlspecialchars($products[0]['description']); ?></p>
            </div>
            <!-- Color swatches and size buttons (JavaScript updates the hidden checkout values) -->
            <div class="colors">
                <div class="color"></div>
                <div class="color"></div>
            </div>
            <div class="sizes">
                <div class="size" style="background-color:black;color:white;">42</div>
                <div class="size">43</div>
                <div class="size">44</div>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
             <button class="productButton">BUY NOW!</button>
                <?php else: ?>
                  <a href="#account"><button type="button" class="productButton">SIGN UP TO BUY</button></a>
                <?php endif; ?>

            <!-- Checkout popup form (hidden until BUY NOW is clicked) -->
            <form class="payment" action="process.php" method="POST">
                <input type="hidden" name="action" value="checkout">
                <input type="hidden" name="product_id" id="checkoutProductId" value="<?php echo (int) $products[0]['id']; ?>">
                <input type="hidden" name="selected_color" id="checkoutColor" value="<?php echo htmlspecialchars($products[0]['colors'][0]['code']); ?>">
                <input type="hidden" name="selected_size" id="checkoutSize" value="42">

                <h1 class="payTitle">Personal Information</h1>
                <label>Name and Surname</label>
                <input type="text" name="customer_name" value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>" placeholder="John Doe" class="payInput" required>
                <label>Phone Number</label>
                <input type="text" name="phone" placeholder="+63 967 676 6767" class="payInput" required>
                <label>Address</label>
                <input type="text" name="address" placeholder="House 123 Block 4 Lot 5, Sample Street, Barangay San Jose, Quezon City" class="payInput" required>

                <h1 class="payTitle">Card Information</h1>
                <div class="cardIcons">
                    <img src="./img/credit.png" width="40" alt="" class="cardIcon">
                    <img src="./img/card.png" width="40" alt="" class="cardIcon">
                </div>
                <input type="password" name="card_number" class="payInput" placeholder="Card Number" required>
                <div class="cardInfo">
                    <input type="text" placeholder="mm" class="payInput sm" required>
                    <input type="text" placeholder="yyyy" class="payInput sm" required>
                    <input type="text" placeholder="cvv" class="payInput sm" required>
                </div>
                <button type="submit" class="payButton">Checkout Product</button>
                <span class="close">X</span>
            </form>
        </div>

        <!-- NEW SEASON PROMO: two photos with a text block in the middle -->
        <div class="newSeason">
            <div class="nsItem">
                <img src="./gallery/4.png" alt="" class="nsImg">
            </div>
            <div class="nsItem">
                <h3 class="nsTitle">El Nino Arrivals!</h3>
                <h3 class="nsTitle">The Drought is here!</h3>
                <h3 class="nsTitle">New Collection</h3>
                <a href="#nav">
                    <button class="nsButton">Choose Your Style!</button>
                </a>
            </div>
            <div class="nsItem">
                <img src="./gallery/5.png" alt="" class="nsImg">
            </div>
        </div>

        <!-- ABOUT SECTION: company description and quick statistics -->
        <section class="aboutSection" id="about">
            <div class="aboutWrap">
                <div class="aboutText">
                    <p class="eyebrow">About our company</p>
                    <h2>Built for athletes, style lovers, and everyday movers.</h2>
                    <p>Terra Strides is a modern sneaker brand dedicated to performance, comfort, and standout design. We combine premium materials, advanced cushioning, and bold street-ready aesthetics to create footwear that helps people move confidently in every moment.</p>
                    <p>From basketball essentials to everyday lifestyle pairs, our mission is to deliver quality shoes and reliable service for every kind of customer.</p>
                </div>
                <div class="aboutStats">
                    <div>
                        <strong>10K+</strong>
                        <span>Happy customers</span>
                    </div>
                    <div>
                        <strong>4.9/5</strong>
                        <span>Average rating</span>
                    </div>
                    <div>
                        <strong>24/7</strong>
                        <span>Support team</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- PRODUCTS & SERVICES SECTION: four short service cards -->
        <section class="servicesSection" id="services">
            <div class="sectionHeader">
                <p class="eyebrow">Products & Services</p>
                <h2>Everything you need to step forward.</h2>
            </div>
            <div class="serviceGrid">
                <article class="serviceCard">
                    <h3>Performance Sneakers</h3>
                    <p>Top-tier basketball and street shoes engineered for comfort, traction, and support.</p>
                </article>
                <article class="serviceCard">
                    <h3>Custom Fit Advice</h3>
                    <p>Our team helps you find the right silhouette, size, and style for your daily needs.</p>
                </article>
                <article class="serviceCard">
                    <h3>Fast Delivery</h3>
                    <p>Quick shipping options with secure packaging so your order arrives in perfect condition.</p>
                </article>
                <article class="serviceCard">
                    <h3>After-Sales Support</h3>
                    <p>Easy exchanges, product guidance, and responsive customer service for every buyer.</p>
                </article>
            </div>
        </section>

        <!-- SIGN IN / SIGN UP SECTION: both forms post to process.php -->
        <section class="authSection" id="account">
            <!-- Sign In card -->
            <div class="authCard">
                <h3>Sign In</h3>
                <form id="signinForm" action="process.php" method="POST" novalidate>
                    <input type="hidden" name="action" value="signin">
                    <label for="signinEmail">Email</label>
                    <input type="email" id="signinEmail" name="signinEmail" placeholder="you@example.com" required>
                    <small class="error-message" data-for="signinEmail"></small>

                    <label for="signinPassword">Password</label>
                    <input type="password" id="signinPassword" name="signinPassword" placeholder="Enter your password" required>
                    <small class="error-message" data-for="signinPassword"></small>

                    <button type="submit">Sign In</button>
                </form>
            </div>

            <!-- Sign Up card -->
            <div class="authCard">
                <h3>Sign Up</h3>
                <form id="signupForm" action="process.php" method="POST" novalidate>
                    <input type="hidden" name="action" value="signup">
                    <label for="signupName">Full Name</label>
                    <input type="text" id="signupName" name="signupName" placeholder="John Doe" required>
                    <small class="error-message" data-for="signupName"></small>

                    <label for="signupEmail">Email</label>
                    <input type="email" id="signupEmail" name="signupEmail" placeholder="you@example.com" required>
                    <small class="error-message" data-for="signupEmail"></small>

                    <label for="signupPassword">Password</label>
                    <input type="password" id="signupPassword" name="signupPassword" placeholder="Minimum 6 characters" required>
                    <small class="error-message" data-for="signupPassword"></small>

                    <label for="signupConfirmPassword">Confirm Password</label>
                    <input type="password" id="signupConfirmPassword" name="signupConfirmPassword" placeholder="Re-enter password" required>
                    <small class="error-message" data-for="signupConfirmPassword"></small>

                    <button type="submit">Create Account</button>
                </form>
            </div>
        </section>

        <!-- INQUIRY SECTION: contact form saved into the inquiries table -->
        <section class="inquirySection" id="inquiry">
            <div class="inquiryWrap">
                <div class="inquiryText">
                    <p class="eyebrow">Need help?</p>
                    <h2>Send us an inquiry</h2>
                    <p>Have questions about sizing, delivery, or a product recommendation? Our team is ready to help.</p>
                </div>

                <form id="inquiryForm" action="process.php" method="POST" novalidate>
                    <input type="hidden" name="action" value="inquiry">
                    <div class="fieldRow">
                        <div>
                            <label for="inquiryName">Name</label>
                            <input type="text" id="inquiryName" name="inquiryName" value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>" placeholder="Your name" required>
                            <small class="error-message" data-for="inquiryName"></small>
                        </div>
                        <div>
                            <label for="inquiryEmail">Email</label>
                            <input type="email" id="inquiryEmail" name="inquiryEmail" value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>" placeholder="your@email.com" required>
                            <small class="error-message" data-for="inquiryEmail"></small>
                        </div>
                    </div>

                    <label for="inquirySubject">Subject</label>
                    <input type="text" id="inquirySubject" name="inquirySubject" placeholder="Question about an order" required>
                    <small class="error-message" data-for="inquirySubject"></small>

                    <label for="inquiryMessage">Message</label>
                    <textarea id="inquiryMessage" name="inquiryMessage" rows="5" placeholder="Tell us how we can help..." required></textarea>
                    <small class="error-message" data-for="inquiryMessage"></small>

                    <button type="submit">Send Inquiry</button>
                </form>
            </div>
        </section>

        <!-- FOOTER: brand, quick links, social links, and copyright -->
        <footer class="siteFooter">
            <div class="footerInner">
                <div class="footerMain">
                    <a class="footerBrand" href="#nav">TERRA STRIDES</a>
                    <nav class="footerNav" aria-label="Footer navigation">
                        <a href="#nav">Shop</a>
                        <a href="#product">Featured Shoe</a>
                        <a href="#about">About</a>
                        <a href="#services">Services</a>
                    </nav>
                    <nav class="footerSocial" aria-label="Social media">
                        <a href="https://www.instagram.com/terrastrides/" target="_blank" rel="noopener noreferrer">Instagram: @terrastrides</a>
                        <a href="https://www.tiktok.com/@terrastrides" target="_blank" rel="noopener noreferrer">TikTok: @terrastrides</a>
                        <a href="https://www.facebook.com/terrastrides" target="_blank" rel="noopener noreferrer">Facebook: @Terra Strides</a>
                    </nav>
                </div>
                <div class="footerBottom">
                    <span>&copy; 2026 Terra Strides</span>
                    <a href="#nav">Back to top</a>
                </div>
            </div>
        </footer>

        <!-- Give JavaScript the product list from PHP, then load the script file -->
        <script>
            const dbProducts = <?php echo json_encode($products, JSON_UNESCAPED_SLASHES); ?>;
        </script>
        <script src="./app.js"></script>
    </body>
</html>