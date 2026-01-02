<?php

// Prevent direct access to the script
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit();
}

// Set header to return JSON
header("Content-Type: application/json");

// Get the raw POST data
$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Basic Sanitization function
function sanitize($text)
{
    return htmlspecialchars(strip_tags(trim($text ?? "")));
}

// Extract and sanitize inputs
$fullName = isset($data["full_name"]) ? sanitize($data["full_name"]) : "";
$email = isset($data["email"])
    ? filter_var(trim($data["email"] ?? ""), FILTER_SANITIZE_EMAIL)
    : "";
$phone = isset($data["phone"]) ? sanitize($data["phone"]) : "";
$company = isset($data["company"]) ? sanitize($data["company"]) : "";
$service = isset($data["service"]) ? sanitize($data["service"]) : "";
$budget = isset($data["budget"]) ? sanitize($data["budget"]) : "";
$message = isset($data["message"]) ? sanitize($data["message"]) : "";

// Validation Logic
$errors = [];

if (empty($fullName)) {
    $errors[] = "Full name is required.";
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "A valid email address is required.";
}

if (empty($phone)) {
    $errors[] = "Phone number is required.";
}

// If there are validation errors, return them
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Validation failed",
        "errors" => $errors,
    ]);
    exit();
}

// --- Business Logic Area ---

require_once "../../config/database.php";

try {
    $stmt = $pdo->prepare(
        "INSERT INTO leads (full_name, email, phone, company, service, budget, message, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $fullName,
        $email,
        $phone,
        $company,
        $service,
        $budget,
        $message,
        $_SERVER["REMOTE_ADDR"],
    ]);

    // Success Response
    $userFirstName = explode(" ", $fullName)[0];

    $response = [
        "status" => "success",
        "message" =>
            "Thanks " .
            $userFirstName .
            "! We have received your request for " .
            ($service ?: "an audit") .
            ". We will contact you at " .
            $email .
            " shortly.",
    ];

    http_response_code(200);
    echo json_encode($response);
} catch (PDOException $e) {
    // Database Error
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Failed to save your request. Please try again later.",
    ]);
}
