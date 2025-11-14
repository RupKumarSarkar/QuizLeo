<?php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validate inputs
if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required']);
    exit;
}

if (!validate_email($email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Check user credentials
$email_escaped = escape_string($email);
$query = "SELECT id, name, email, password_hash FROM users WHERE email = '$email_escaped'";
$result = mysqli_query($conn, $query);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

if (mysqli_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    exit;
}

$user = mysqli_fetch_assoc($result);

// Verify password
if (!verify_password($password, $user['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    exit;
}

// Set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];

// Handle remember me
if (isset($_POST['remember_me'])) {
    $token = generate_token();
    // You can implement remember me token logic here
    setcookie('remember_token', $token, time() + (86400 * 30), '/'); // 30 days
}

echo json_encode([
    'success' => true, 
    'message' => 'Login successful',
    'redirect' => 'dashboard.php'
]);
?>