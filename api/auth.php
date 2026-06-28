<?php
// ============================================================
// Customer Auth API — Register / Login / Profile
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
header('Access-Control-Allow-Headers: Content-Type,X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register': register(); break;
    case 'login':    login();    break;
    case 'logout':   logout();   break;
    case 'check':    check();    break;
    case 'profile':  profile();  break;
    case 'update':   update();   break;
    default: jsonRes(['success'=>false,'message'=>'إجراء غير صالح'],400);
}

function register() {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db    = Database::getInstance();
    $name  = trim($input['full_name'] ?? '');
    $email = trim($input['email']     ?? '');
    $pass  = trim($input['password']  ?? '');
    $phone = trim($input['phone']     ?? '');
    if (!$name || !$email || !$pass) jsonRes(['success'=>false,'message'=>'جميع الحقول مطلوبة'],400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonRes(['success'=>false,'message'=>'البريد الإلكتروني غير صحيح'],400);
    if (strlen($pass) < 6) jsonRes(['success'=>false,'message'=>'كلمة المرور يجب أن تكون 6 أحرف على الأقل'],400);
    $em = $db->esc($email);
    if ($db->query("SELECT id FROM customers WHERE email='$em' LIMIT 1")->num_rows) {
        jsonRes(['success'=>false,'message'=>'البريد الإلكتروني مسجل مسبقاً'],409);
    }
    $hash  = password_hash($pass, PASSWORD_BCRYPT);
    $name  = $db->esc($name);
    $phone = $db->esc($phone);
    $db->query("INSERT INTO customers (full_name,email,password,phone) VALUES ('$name','$em','$hash','$phone')");
    $id = $db->lastId();
    $_SESSION['customer_id']    = $id;
    $_SESSION['customer_name']  = $name;
    $_SESSION['customer_email'] = $email;
    jsonRes(['success'=>true,'message'=>'تم التسجيل بنجاح!','customer'=>['id'=>$id,'full_name'=>$name,'email'=>$email]]);
}

function login() {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db    = Database::getInstance();
    $email = trim($input['email']    ?? '');
    $pass  = trim($input['password'] ?? '');
    if (!$email || !$pass) jsonRes(['success'=>false,'message'=>'البريد وكلمة المرور مطلوبان'],400);
    $em  = $db->esc($email);
    $res = $db->query("SELECT * FROM customers WHERE email='$em' AND status='نشط' LIMIT 1");
    if (!$res || !$res->num_rows) jsonRes(['success'=>false,'message'=>'البريد الإلكتروني غير مسجل'],404);
    $cust = $res->fetch_assoc();
    if (!password_verify($pass, $cust['password'])) jsonRes(['success'=>false,'message'=>'كلمة المرور غير صحيحة'],401);
    $_SESSION['customer_id']    = $cust['id'];
    $_SESSION['customer_name']  = $cust['full_name'];
    $_SESSION['customer_email'] = $cust['email'];
    $db->query("UPDATE customers SET last_login=NOW() WHERE id=".$cust['id']);
    jsonRes(['success'=>true,'message'=>'مرحباً '.$cust['full_name'].'!',
             'customer'=>['id'=>$cust['id'],'full_name'=>$cust['full_name'],'email'=>$cust['email']]]);
}

function logout() {
    session_destroy();
    jsonRes(['success'=>true,'message'=>'تم تسجيل الخروج بنجاح']);
}

function check() {
    if (customerLoggedIn()) {
        jsonRes(['success'=>true,'authenticated'=>true,'customer'=>getCurrentCustomer()]);
    } else {
        jsonRes(['success'=>false,'authenticated'=>false]);
    }
}

function profile() {
    requireCustomer();
    $db = Database::getInstance();
    $id = (int)$_SESSION['customer_id'];
    $res = $db->query("SELECT id,full_name,email,phone,address,city,state,avatar,created_at FROM customers WHERE id=$id LIMIT 1");
    $cust = $res->fetch_assoc();
    // orders
    $ord = $db->query("SELECT o.*,c.brand,c.model,c.year,c.image FROM orders o JOIN cars c ON c.id=o.car_id WHERE o.customer_id=$id ORDER BY o.created_at DESC LIMIT 10");
    $orders = [];
    while ($row = $ord->fetch_assoc()) {
        $row['car_image_url'] = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $orders[] = $row;
    }
    $cust['orders'] = $orders;
    jsonRes(['success'=>true,'data'=>$cust]);
}

function update() {
    requireCustomer();
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db    = Database::getInstance();
    $id    = (int)$_SESSION['customer_id'];
    $name  = $db->esc(trim($input['full_name'] ?? ''));
    $phone = $db->esc(trim($input['phone']     ?? ''));
    $addr  = $db->esc(trim($input['address']   ?? ''));
    $city  = $db->esc(trim($input['city']      ?? ''));
    $state = $db->esc(trim($input['state']     ?? ''));
    $db->query("UPDATE customers SET full_name='$name',phone='$phone',address='$addr',city='$city',state='$state' WHERE id=$id");
    $_SESSION['customer_name'] = $name;
    jsonRes(['success'=>true,'message'=>'تم تحديث بياناتك بنجاح!']);
}
