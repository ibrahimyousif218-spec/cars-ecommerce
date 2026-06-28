<?php
// ============================================================
// Public Cars API — E-Commerce Frontend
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
    case 'list':       listCars();      break;
    case 'get':        getCar();        break;
    case 'featured':   getFeatured();   break;
    case 'search':     searchCars();    break;
    case 'stats':      getStats();      break;
    case 'brands':     getBrands();     break;
    case 'settings':   getSettings();   break;
    case 'increment_view': incrementView(); break;
    default: jsonRes(['success'=>false,'message'=>'إجراء غير صالح'], 400);
}

// ── List cars with filters ───────────────────────────────────
function listCars() {
    $db     = Database::getInstance();
    $search = $db->esc($_GET['search'] ?? '');
    $brand  = $db->esc($_GET['brand']  ?? '');
    $fuel   = $db->esc($_GET['fuel']   ?? '');
    $trans  = $db->esc($_GET['trans']  ?? '');
    $status = $db->esc($_GET['status'] ?? 'متاح');
    $minP   = (float)($_GET['min_price'] ?? 0);
    $maxP   = (float)($_GET['max_price'] ?? 999999999);
    $sort   = $_GET['sort']  ?? 'created_at';
    $order  = strtoupper($_GET['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
    $page   = max(1, (int)($_GET['page']  ?? 1));
    $limit  = min(24, max(1, (int)($_GET['limit'] ?? 9)));
    $offset = ($page - 1) * $limit;
    $allowed = ['id','brand','model','year','price','mileage','views_count','created_at'];
    if (!in_array($sort, $allowed)) $sort = 'created_at';

    $where = "WHERE status='متاح'";
    if ($status && $status !== 'all') $where .= " AND status='$status'";
    if ($search) $where .= " AND (brand LIKE '%$search%' OR model LIKE '%$search%' OR color LIKE '%$search%' OR description LIKE '%$search%')";
    if ($brand)  $where .= " AND brand='$brand'";
    if ($fuel)   $where .= " AND fuel_type='$fuel'";
    if ($trans)  $where .= " AND transmission='$trans'";
    $where .= " AND price BETWEEN $minP AND $maxP";

    $total = $db->query("SELECT COUNT(*) c FROM cars $where")->fetch_assoc()['c'];
    $res   = $db->query("SELECT c.*, COALESCE(AVG(r.rating),0) avg_rating, COUNT(r.id) review_count
                         FROM cars c LEFT JOIN reviews r ON r.car_id=c.id AND r.is_approved=1
                         $where GROUP BY c.id ORDER BY $sort $order LIMIT $limit OFFSET $offset");
    $cars = [];
    while ($row = $res->fetch_assoc()) {
        $row['image_url'] = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $row['avg_rating']    = round((float)$row['avg_rating'], 1);
        $row['review_count']  = (int)$row['review_count'];
        $cars[] = $row;
    }
    jsonRes(['success'=>true,'data'=>$cars,'total'=>(int)$total,'page'=>$page,'pages'=>ceil($total/$limit)]);
}

// ── Single car detail ────────────────────────────────────────
function getCar() {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) jsonRes(['success'=>false,'message'=>'معرّف مطلوب'],400);
    $db  = Database::getInstance();
    $res = $db->query("SELECT c.*, COALESCE(AVG(r.rating),0) avg_rating, COUNT(r.id) review_count
                       FROM cars c LEFT JOIN reviews r ON r.car_id=c.id AND r.is_approved=1
                       WHERE c.id=$id GROUP BY c.id LIMIT 1");
    if (!$res || !$res->num_rows) jsonRes(['success'=>false,'message'=>'السيارة غير موجودة'],404);
    $car = $res->fetch_assoc();
    $car['image_url']    = $car['image'] ? UPLOAD_URL.$car['image'] : null;
    $car['avg_rating']   = round((float)$car['avg_rating'],1);
    $car['review_count'] = (int)$car['review_count'];
    // get reviews
    $rr = $db->query("SELECT r.*,c.full_name,c.avatar FROM reviews r JOIN customers c ON c.id=r.customer_id WHERE r.car_id=$id AND r.is_approved=1 ORDER BY r.created_at DESC LIMIT 10");
    $reviews = [];
    while ($row = $rr->fetch_assoc()) $reviews[] = $row;
    $car['reviews'] = $reviews;
    jsonRes(['success'=>true,'data'=>$car]);
}

// ── Featured cars ────────────────────────────────────────────
function getFeatured() {
    $db  = Database::getInstance();
    $res = $db->query("SELECT c.*, COALESCE(AVG(r.rating),0) avg_rating FROM cars c
                       LEFT JOIN reviews r ON r.car_id=c.id AND r.is_approved=1
                       WHERE c.is_featured=1 AND c.status='متاح'
                       GROUP BY c.id ORDER BY c.created_at DESC LIMIT 8");
    $cars = [];
    while ($row = $res->fetch_assoc()) {
        $row['image_url']  = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $row['avg_rating'] = round((float)$row['avg_rating'],1);
        $cars[] = $row;
    }
    jsonRes(['success'=>true,'data'=>$cars]);
}

// ── Search suggestions ───────────────────────────────────────
function searchCars() {
    $q  = $_GET['q'] ?? '';
    if (strlen($q) < 2) jsonRes(['success'=>true,'data'=>[]]);
    $db = Database::getInstance();
    $q  = $db->esc($q);
    $res = $db->query("SELECT id,brand,model,year,price,image FROM cars WHERE status='متاح' AND (brand LIKE '%$q%' OR model LIKE '%$q%') LIMIT 6");
    $cars = [];
    while ($row = $res->fetch_assoc()) {
        $row['image_url'] = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $cars[] = $row;
    }
    jsonRes(['success'=>true,'data'=>$cars]);
}

// ── Homepage stats ───────────────────────────────────────────
function getStats() {
    $db = Database::getInstance();
    $total     = $db->query("SELECT COUNT(*) c FROM cars WHERE status='متاح'")->fetch_assoc()['c'];
    $brands    = $db->query("SELECT COUNT(DISTINCT brand) c FROM cars")->fetch_assoc()['c'];
    $orders    = $db->query("SELECT COUNT(*) c FROM orders WHERE status='مكتمل'")->fetch_assoc()['c'];
    $customers = $db->query("SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'];
    jsonRes(['success'=>true,'data'=>['cars'=>$total,'brands'=>$brands,'orders'=>$orders,'customers'=>$customers]]);
}

// ── Brands list ───────────────────────────────────────────────
function getBrands() {
    $db  = Database::getInstance();
    $res = $db->query("SELECT brand, COUNT(*) cnt FROM cars WHERE status='متاح' GROUP BY brand ORDER BY cnt DESC");
    $brands = [];
    while ($row = $res->fetch_assoc()) $brands[] = $row;
    jsonRes(['success'=>true,'data'=>$brands]);
}

// ── Site settings ────────────────────────────────────────────
function getSettings() {
    $db  = Database::getInstance();
    $res = $db->query("SELECT setting_key, setting_val FROM site_settings");
    $settings = [];
    while ($row = $res->fetch_assoc()) $settings[$row['setting_key']] = $row['setting_val'];
    jsonRes(['success'=>true,'data'=>$settings]);
}

// ── Increment view count ─────────────────────────────────────
function incrementView() {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if (!$id) return;
    $db = Database::getInstance();
    $db->query("UPDATE cars SET views_count=views_count+1 WHERE id=$id");
    jsonRes(['success'=>true]);
}
