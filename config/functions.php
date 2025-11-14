<?php
session_start();

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Get current user ID
function get_current_user_id() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

// Get current user data
function get_current_user_data() {
    if (!is_logged_in()) {
        return null;
    }
    
    global $conn;
    $user_id = get_current_user_id();
    $query = "SELECT * FROM users WHERE id = " . (int)$user_id;
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    
    return null;
}

// Redirect if not logged in
function require_login($redirect_to = 'login.php') {
    if (!is_logged_in()) {
        header("Location: $redirect_to");
        exit();
    }
}

// Redirect if already logged in
function redirect_if_logged_in($redirect_to = 'dashboard.php') {
    if (is_logged_in()) {
        header("Location: $redirect_to");
        exit();
    }
}

// Set success message
function set_success_message($message) {
    $_SESSION['success_message'] = $message;
}

// Set error message
function set_error_message($message) {
    $_SESSION['error_message'] = $message;
}

// Get and clear success message
function get_success_message() {
    if (isset($_SESSION['success_message'])) {
        $message = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
        return $message;
    }
    return null;
}

// Get and clear error message
function get_error_message() {
    if (isset($_SESSION['error_message'])) {
        $message = $_SESSION['error_message'];
        unset($_SESSION['error_message']);
        return $message;
    }
    return null;
}

// Handle file upload
function handle_file_upload($file, $upload_dir = 'uploads/', $allowed_types = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    $file_info = pathinfo($file['name']);
    $extension = strtolower($file_info['extension']);
    
    if (!in_array($extension, $allowed_types)) {
        return false;
    }
    
    $filename = uniqid() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filename;
    }
    
    return false;
}

// Format datetime
function format_datetime($datetime, $format = 'M j, Y g:i A') {
    return date($format, strtotime($datetime));
}

// Calculate time difference
function time_difference($start_time, $end_time = null) {
    if ($end_time === null) {
        $end_time = date('Y-m-d H:i:s');
    }
    
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    $diff = $start->diff($end);
    
    if ($diff->days > 0) {
        return $diff->days . ' days, ' . $diff->h . ' hours, ' . $diff->i . ' minutes';
    } elseif ($diff->h > 0) {
        return $diff->h . ' hours, ' . $diff->i . ' minutes';
    } else {
        return $diff->i . ' minutes, ' . $diff->s . ' seconds';
    }
}
?>