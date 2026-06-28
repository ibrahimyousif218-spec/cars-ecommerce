<?php
// ============================================================
// Customer Authentication Helper
// ============================================================
if (!session_id()) session_start();

function customerLoggedIn() {
    return isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
}

function requireCustomer() {
    if (!customerLoggedIn()) {
        jsonRes(['success'=>false,'message'=>'يرجى تسجيل الدخول أولاً','redirect'=>'../login.html'], 401);
    }
}

function getCurrentCustomer() {
    if (!customerLoggedIn()) return null;
    return [
        'id'        => $_SESSION['customer_id'],
        'full_name' => $_SESSION['customer_name'],
        'email'     => $_SESSION['customer_email'],
    ];
}

// Admin auth
function adminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireAdmin() {
    if (!adminLoggedIn()) {
        jsonRes(['success'=>false,'message'=>'غير مصرح — يرجى تسجيل الدخول','redirect'=>'../admin/login.html'], 401);
    }
}

function logActivity($adminId, $action, $details = '') {
    require_once __DIR__ . '/db.php';
    $db = Database::getInstance();
    $ip = $db->esc($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $action  = $db->esc($action);
    $details = $db->esc($details);
    $db->query("INSERT INTO activity_log (admin_id,action,details,ip_address) VALUES ($adminId,'$action','$details','$ip')");
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}
