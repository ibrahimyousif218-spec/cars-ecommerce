<?php
// ============================================================
// Orders API — Cart / Wishlist / Orders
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
    case 'place':          placeOrder();   break;
    case 'my_orders':      myOrders();     break;
    case 'cart_add':       cartAdd();      break;
    case 'cart_remove':    cartRemove();   break;
    case 'cart_list':      cartList();     break;
    case 'wish_add':       wishAdd();      break;
    case 'wish_remove':    wishRemove();   break;
    case 'wish_list':      wishList();     break;
    case 'add_review':     addReview();    break;
    default: jsonRes(['success'=>false,'message'=>'إجراء غير صالح'],400);
}

function placeOrder() {
    requireCustomer();
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db     = Database::getInstance();
    $custId = (int)$_SESSION['customer_id'];
    $carId  = (int)($input['car_id']   ?? 0);
    $type   = $db->esc($input['order_type'] ?? 'حجز');
    $notes  = $db->esc(trim($input['notes'] ?? ''));
    $phone  = $db->esc(trim($input['phone'] ?? ''));

    if (!$carId) jsonRes(['success'=>false,'message'=>'معرّف السيارة مطلوب'],400);
    if (!$phone) jsonRes(['success'=>false,'message'=>'رقم الهاتف مطلوب'],400);

    // Check car available
    $car = $db->query("SELECT * FROM cars WHERE id=$carId AND status='متاح' LIMIT 1");
    if (!$car || !$car->num_rows) jsonRes(['success'=>false,'message'=>'السيارة غير متاحة للحجز'],400);
    $carData = $car->fetch_assoc();

    // Check no existing order
    $exists = $db->query("SELECT id FROM orders WHERE customer_id=$custId AND car_id=$carId AND status IN ('انتظار','مؤكد') LIMIT 1");
    if ($exists && $exists->num_rows) jsonRes(['success'=>false,'message'=>'لديك طلب قائم على هذه السيارة بالفعل'],409);

    $orderNum = generateOrderNumber();
    $price    = (float)$carData['price'];
    $deposit  = $type === 'حجز' ? round($price * 0.1, 2) : 0;
    $cName    = $db->esc($_SESSION['customer_name']);
    $cEmail   = $db->esc($_SESSION['customer_email']);

    $db->query("INSERT INTO orders (order_number,customer_id,car_id,order_type,total_price,deposit_amount,notes,customer_name,customer_phone,customer_email)
                VALUES ('$orderNum',$custId,$carId,'$type',$price,$deposit,'$notes','$cName','$phone','$cEmail')");

    // Update car status
    $newStatus = $type === 'شراء' ? 'مباع' : 'محجوز';
    $db->query("UPDATE cars SET status='$newStatus' WHERE id=$carId");

    jsonRes(['success'=>true,'message'=>'تم تقديم طلبك بنجاح!','order_number'=>$orderNum,'deposit'=>$deposit]);
}

function myOrders() {
    requireCustomer();
    $db  = Database::getInstance();
    $id  = (int)$_SESSION['customer_id'];
    $res = $db->query("SELECT o.*,c.brand,c.model,c.year,c.image,c.color FROM orders o JOIN cars c ON c.id=o.car_id WHERE o.customer_id=$id ORDER BY o.created_at DESC");
    $orders = [];
    while ($row = $res->fetch_assoc()) {
        $row['car_image_url'] = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $orders[] = $row;
    }
    jsonRes(['success'=>true,'data'=>$orders]);
}

function cartAdd() {
    requireCustomer();
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db     = Database::getInstance();
    $custId = (int)$_SESSION['customer_id'];
    $carId  = (int)($input['car_id'] ?? 0);
    if (!$carId) jsonRes(['success'=>false,'message'=>'معرّف السيارة مطلوب'],400);
    $db->query("INSERT IGNORE INTO cart (customer_id,car_id) VALUES ($custId,$carId)");
    jsonRes(['success'=>true,'message'=>'تمت الإضافة إلى السلة']);
}

function cartRemove() {
    requireCustomer();
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db     = Database::getInstance();
    $custId = (int)$_SESSION['customer_id'];
    $carId  = (int)($input['car_id'] ?? 0);
    $db->query("DELETE FROM cart WHERE customer_id=$custId AND car_id=$carId");
    jsonRes(['success'=>true,'message'=>'تمت الإزالة من السلة']);
}

function cartList() {
    requireCustomer();
    $db  = Database::getInstance();
    $id  = (int)$_SESSION['customer_id'];
    $res = $db->query("SELECT c.*,cr.brand,cr.model,cr.year,cr.price,cr.image,cr.status FROM cart c JOIN cars cr ON cr.id=c.car_id WHERE c.customer_id=$id");
    $items = [];
    while ($row = $res->fetch_assoc()) {
        $row['image_url'] = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $items[] = $row;
    }
    jsonRes(['success'=>true,'data'=>$items,'count'=>count($items)]);
}

function wishAdd() {
    requireCustomer();
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db     = Database::getInstance();
    $custId = (int)$_SESSION['customer_id'];
    $carId  = (int)($input['car_id'] ?? 0);
    $db->query("INSERT IGNORE INTO wishlist (customer_id,car_id) VALUES ($custId,$carId)");
    jsonRes(['success'=>true,'message'=>'أُضيف إلى المفضلة']);
}

function wishRemove() {
    requireCustomer();
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db     = Database::getInstance();
    $custId = (int)$_SESSION['customer_id'];
    $carId  = (int)($input['car_id'] ?? 0);
    $db->query("DELETE FROM wishlist WHERE customer_id=$custId AND car_id=$carId");
    jsonRes(['success'=>true,'message'=>'حُذف من المفضلة']);
}

function wishList() {
    requireCustomer();
    $db  = Database::getInstance();
    $id  = (int)$_SESSION['customer_id'];
    $res = $db->query("SELECT w.*,c.brand,c.model,c.year,c.price,c.image,c.status FROM wishlist w JOIN cars c ON c.id=w.car_id WHERE w.customer_id=$id ORDER BY w.added_at DESC");
    $items = [];
    while ($row = $res->fetch_assoc()) {
        $row['image_url'] = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $items[] = $row;
    }
    jsonRes(['success'=>true,'data'=>$items]);
}

function addReview() {
    requireCustomer();
    $input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $db     = Database::getInstance();
    $custId = (int)$_SESSION['customer_id'];
    $carId  = (int)($input['car_id'] ?? 0);
    $rating = (int)($input['rating'] ?? 0);
    $comment = $db->esc(trim($input['comment'] ?? ''));
    if (!$carId || $rating < 1 || $rating > 5) jsonRes(['success'=>false,'message'=>'بيانات التقييم غير صحيحة'],400);
    $db->query("INSERT INTO reviews (car_id,customer_id,rating,comment) VALUES ($carId,$custId,$rating,'$comment') ON DUPLICATE KEY UPDATE rating=$rating,comment='$comment'");
    jsonRes(['success'=>true,'message'=>'شكراً لتقييمك! سيُنشر بعد المراجعة']);
}
