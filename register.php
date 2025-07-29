<?php
session_start();  // Start a session to store user data

// Process form data for registration or login
if (isset($_POST['signIn'])) {
    // Assuming the user is authenticated successfully
    $_SESSION['user_email'] = $_POST['email']; // Store user email in session
    $_SESSION['is_logged_in'] = true; // Set logged-in flag to true
    
    // Optionally, load cart data from the database or a session variable if the user has already added items to their cart
    // Example: $_SESSION['cart'] = $cartItems; // Fetch this from the database if available
    
    // Redirect the user to the updated index.html page (after logging in)
    header("Location: index-after.php");
    exit();
}

if (isset($_POST['signUp'])) {
    // Assuming the user is successfully registered
    $_SESSION['user_email'] = $_POST['email'];
    $_SESSION['is_logged_in'] = true;
    
    // You may also want to load cart data here if the user has items in their cart
    
    header("Location: index.php");
    exit();
}
?>


