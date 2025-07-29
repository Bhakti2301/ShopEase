<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include 'connect.php';

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    echo json_encode(["error" => "No data received"]);
    exit;
}

$order_id   = $data['order_id'];
$payment_id = $data['payment_id'];
$amount     = $data['amount'];
$status     = 'success';
// TODO: replace this with your real logged‑in user ID
$user_id    = 1;

// Notice: we no longer bind created_at; MySQL’s NOW() will handle it
$sql = "INSERT INTO orders
    (order_id, payment_id, user_id, amount, status, created_at)
  VALUES
    (?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(["error" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param("ssids", $order_id, $payment_id, $user_id, $amount, $status);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Order stored successfully"]);
} else {
    echo json_encode(["error" => "Execute failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
