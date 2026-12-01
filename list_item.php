<?php
include 'db_connector.php';
session_start();

// Hakikisha user ni Seller
if ($_SESSION['role'] != 'seller') {
    header("Location: login.php");
    exit();
}

$categoryCheck = mysqli_query($conn, "SHOW COLUMNS FROM items LIKE 'category'");
if (!$categoryCheck || mysqli_num_rows($categoryCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE items ADD COLUMN category VARCHAR(100) NULL");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $seller_id = $_SESSION['user_id'];
    $title = mysqli_real_escape_string($conn, trim($_POST['title']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $starting_price = floatval($_POST['starting_price']);
    $deadline = $_POST['deadline'];
    $category = mysqli_real_escape_string($conn, trim($_POST['category'] ?? 'Uncategorized'));

    // Insert item mpya
    $sql = "INSERT INTO items (seller_id, title, description, starting_price, category, deadline, status) 
            VALUES ('$seller_id', '$title', '$description', '$starting_price', '$category', '$deadline', 'active')";

    if (mysqli_query($conn, $sql)) {
        echo "Item listed successfully!";
        header("Location: seller_dashboard.php"); // rudisha seller kwenye dashboard
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>
