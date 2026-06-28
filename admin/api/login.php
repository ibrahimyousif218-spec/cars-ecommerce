<?php
// ============================================================
// Admin Login API
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
header('Access-Control-Allow-Headers: Content-Type,X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':  adminLogin();  break;
    case 'logout': adminLogout(); break;
    case 'check':  adminCheck();  break;
    default: jsonRes(['success'=>false,'message'=>'إجراء غير صالح'],400);
}

function adminLogin() {
    $in   = json_decode(file_get_contents('php://input'),true) ?? $_POST;
    $db   = Database::getInstance();
    $user = trim($in['username'] ?? '');
    $pass = trim($in['password'] ?? '');
    if (!$user || !$pass) jsonRes(['success'=>false,'message'=>'اسم المستخدم وكلمة المرور مطلوبان'],400);
    $u   = $db->esc($user);
    $res = $db->query("SELECT * FROM admins WHERE username='$u' OR email='$u' LIMIT 1");
    if (!$res || !$res->num_rows) jsonRes(['success'=>false,'message'=>'المستخدم غير موجود'],404);
    $admin = $res->fetch_assoc();
    if (!password_verify($pass, $admin['password'])) jsonRes(['success'=>false,'message'=>'كلمة المرور غير صحيحة'],401);
    $_SESSION['admin_id']       = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_name']     = $admin['full_name'];
    $_SESSION['admin_email']    = $admin['email'];
    $db->query("UPDATE admins SET last_login=NOW() WHERE id=".$admin['id']);
    logActivity($admin['id'],'login','تسجيل دخول ناجح');
    jsonRes(['success'=>true,'message'=>'مرحباً '.$admin['full_name'].'!',
             'admin'=>['id'=>$admin['id'],'username'=>$admin['username'],'full_name'=>$admin['full_name']]]);
}

function adminLogout() {
    if (adminLoggedIn()) logActivity($_SESSION['admin_id'],'logout','تسجيل خروج');
    session_destroy();
    jsonRes(['success'=>true,'message'=>'تم تسجيل الخروج']);
}

function adminCheck() {
    if (adminLoggedIn()) {
        jsonRes(['success'=>true,'authenticated'=>true,
                 'admin'=>['id'=>$_SESSION['admin_id'],'username'=>$_SESSION['admin_username'],'full_name'=>$_SESSION['admin_name']]]);
    } else {
        jsonRes(['success'=>false,'authenticated'=>false]);
    }
}
