<?php
session_start();
require_once 'dbh.php';

// 1. LOGOUT (triggered by link: process.php?logout=1)
// Clears the session data so the visitor is signed out, then sends them home.
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

// 2. ALL POST FORMS
// Every form on the site sends an "action" value here.
// The action tells this file which job to run (signup, signin, checkout, inquiry).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- ACTION A: SIGN UP ---
    if ($action === 'signup') {
        // Read and clean the three values sent by the sign up form
        $full_name = mysqli_real_escape_string($conn, trim($_POST['signupName']));
        $email     = mysqli_real_escape_string($conn, trim($_POST['signupEmail']));
        $password  = $_POST['signupPassword'];
        $confirm   = $_POST['signupConfirmPassword'];

        // Basic checks: nothing empty, password at least 6 chars, both passwords match
        if ($full_name === '' || $email === '' || strlen($password) < 6 || $password !== $confirm) {
            $_SESSION['msg'] = "Sign up failed: check all fields and make sure passwords match (min 6 chars).";
            header("Location: index.php#account");
            exit();
        }

        // Check if email is already taken
        $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check) > 0) {
            $_SESSION['msg'] = "That email is already registered. Please sign in.";
            header("Location: index.php#account");
            exit();
        }

        // Turn the plain password into a secure hash before saving it
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        // Insert the new user into the users table
        $sql = "INSERT INTO users (full_name, email, password_hash) VALUES ('$full_name', '$email', '$hashed_password')";

        // If the insert worked, log the new user in automatically
        if (mysqli_query($conn, $sql)) {
            $_SESSION['user_id']   = mysqli_insert_id($conn);
            $_SESSION['full_name'] = stripslashes($full_name);
            $_SESSION['email']     = stripslashes($email);
            $_SESSION['msg']       = "Account created! Welcome, " . $_SESSION['full_name'] . ".";
        } else {
            $_SESSION['msg'] = "Error creating account.";
        }
        header("Location: index.php");
        exit();
    }

    // --- ACTION B: SIGN IN ---
    if ($action === 'signin') {
        // Read and clean the email and password from the sign in form
        $email    = mysqli_real_escape_string($conn, trim($_POST['signinEmail']));
        $password = $_POST['signinPassword'];

        // Look for a user with this email address
        $res  = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
        $user = mysqli_fetch_assoc($res);

        // If the user exists AND the password matches the stored hash, log them in
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']   = (int) $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            // Remember whether this account is an admin (1 = admin, 0 = normal user)
            $_SESSION['is_admin']  = (int) $user['is_admin'];
            $_SESSION['msg']       = "Welcome back, " . $user['full_name'] . "!";
            header("Location: index.php");
        } else {
            $_SESSION['msg'] = "Invalid email or password.";
            header("Location: index.php#account");
        }
        exit();
    }

    // --- ACTION C: CHECKOUT PRODUCT ---
    // A visitor must be signed in before they can place an order
    if (!isset($_SESSION['user_id'])) {
    $_SESSION['msg'] = "Please sign in or create an account before placing an order.";
    header("Location: index.php#account");
    exit();
}

    if ($action === 'checkout') {
        // Read and clean every value sent by the checkout form
        $product_id     = (int) $_POST['product_id'];
        $selected_color = mysqli_real_escape_string($conn, trim($_POST['selected_color']));
        $selected_size  = mysqli_real_escape_string($conn, trim($_POST['selected_size']));
        $customer_name  = mysqli_real_escape_string($conn, trim($_POST['customer_name']));
        $phone          = mysqli_real_escape_string($conn, trim($_POST['phone']));
        $address        = mysqli_real_escape_string($conn, trim($_POST['address']));
        // Keep only the digits of the card number (for the last 4 digits)
        $card_number    = preg_replace('/\D/', '', $_POST['card_number']);

        // Get price and stock from database
        $res     = mysqli_query($conn, "SELECT title, price, stock FROM products WHERE product_id = $product_id");
        $product = mysqli_fetch_assoc($res);

        // Stop the order if the product does not exist or has no stock left
        if (!$product || (int) $product['stock'] <= 0) {
            $_SESSION['msg'] = "Sorry, that sneaker is out of stock.";
            header("Location: index.php#product");
            exit();
        }

        $user_id      = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : "NULL";
        $total_amount = (float) $product['price'];
        // Only save the last four digits of the card, never the full number
        $card_last4   = substr($card_number, -4);

        // Insert one row into the orders table
        $sql = "INSERT INTO orders (user_id, product_id, customer_name, phone, address, selected_color, selected_size, total_amount, card_last4)
                VALUES ($user_id, $product_id, '$customer_name', '$phone', '$address', '$selected_color', '$selected_size', $total_amount, '$card_last4')";

        // If the order saved, deduct 1 from the product stock
        if (mysqli_query($conn, $sql)) {
            // Deduct 1 from stock
            mysqli_query($conn, "UPDATE products SET stock = stock - 1 WHERE product_id = $product_id");
            $_SESSION['msg'] = "Order placed for " . $product['title'] . " (Size $selected_size, $selected_color) — \$$total_amount!";
        } else {
            $_SESSION['msg'] = "Checkout failed. Please check your details.";
        }
        header("Location: index.php");
        exit();
    }

    // --- ACTION D: SEND INQUIRY ---
    if ($action === 'inquiry') {
        // Read and clean the four fields from the inquiry form
        $name    = mysqli_real_escape_string($conn, trim($_POST['inquiryName']));
        $email   = mysqli_real_escape_string($conn, trim($_POST['inquiryEmail']));
        $subject = mysqli_real_escape_string($conn, trim($_POST['inquirySubject']));
        $message = mysqli_real_escape_string($conn, trim($_POST['inquiryMessage']));

        // Save the message in the inquiries table
        $sql = "INSERT INTO inquiries (name, email, subject, message) VALUES ('$name', '$email', '$subject', '$message')";

        // Show the visitor a success or error message
        if (mysqli_query($conn, $sql)) {
            $_SESSION['msg'] = "Inquiry sent! We will get back to you soon.";
        } else {
            $_SESSION['msg'] = "Could not send inquiry.";
        }
        header("Location: index.php#inquiry");
        exit();
    }
}

// If an unknown action was sent, just send the visitor back to the home page
header("Location: index.php");
exit();