<?php
// ============================================================
// Admin Cars API — Full CRUD + Upload + Export
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
header('Access-Control-Allow-Headers: Content-Type,X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

requireAdmin();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':         adminListCars();    break;
    case 'get':          adminGetCar();      break;
    case 'create':       adminCreateCar();   break;
    case 'update':       adminUpdateCar();   break;
    case 'delete':       adminDeleteCar();   break;
    case 'upload_image': adminUploadImage(); break;
    case 'stats':        adminStats();       break;
    case 'orders_list':  adminOrders();      break;
    case 'update_order': adminUpdateOrder(); break;
    case 'reviews_list': adminReviews();     break;
    case 'approve_review': adminApproveReview(); break;
    case 'customers':    adminCustomers();   break;
    case 'export_csv':   adminExportCsv();   break;
    default: jsonRes(['success'=>false,'message'=>'إجراء غير صالح'],400);
}

function adminListCars() {
    $db     = Database::getInstance();
    $search = $db->esc($_GET['search'] ?? '');
    $status = $db->esc($_GET['status'] ?? '');
    $sort   = in_array($_GET['sort']??'', ['id','brand','model','year','price','status','created_at']) ? $_GET['sort'] : 'created_at';
    $order  = strtoupper($_GET['order']??'DESC')==='ASC'?'ASC':'DESC';
    $page   = max(1,(int)($_GET['page']??1));
    $limit  = min(50,max(1,(int)($_GET['limit']??15)));
    $offset = ($page-1)*$limit;
    $where  = 'WHERE 1=1';
    if ($search) $where .= " AND (brand LIKE '%$search%' OR model LIKE '%$search%' OR vin LIKE '%$search%')";
    if ($status) $where .= " AND status='$status'";
    $total = $db->query("SELECT COUNT(*) c FROM cars $where")->fetch_assoc()['c'];
    $res   = $db->query("SELECT c.*, COALESCE(AVG(r.rating),0) avg_rating FROM cars c LEFT JOIN reviews r ON r.car_id=c.id AND r.is_approved=1 $where GROUP BY c.id ORDER BY $sort $order LIMIT $limit OFFSET $offset");
    $cars = [];
    while ($row = $res->fetch_assoc()) {
        $row['image_url'] = $row['image'] ? UPLOAD_URL.$row['image'] : null;
        $cars[] = $row;
    }
    jsonRes(['success'=>true,'data'=>$cars,'total'=>(int)$total,'pages'=>ceil($total/$limit),'page'=>$page]);
}

function adminGetCar() {
    $id = (int)($_GET['id']??0);
    if (!$id) jsonRes(['success'=>false,'message'=>'ID مطلوب'],400);
    $db  = Database::getInstance();
    $res = $db->query("SELECT * FROM cars WHERE id=$id LIMIT 1");
    if (!$res||!$res->num_rows) jsonRes(['success'=>false,'message'=>'غير موجود'],404);
    $car = $res->fetch_assoc();
    $car['image_url'] = $car['image'] ? UPLOAD_URL.$car['image'] : null;
    jsonRes(['success'=>true,'data'=>$car]);
}

function adminCreateCar() {
    $db    = Database::getInstance();
    $admin = getCurrentAdmin() ?? ['id'=>$_SESSION['admin_id'],'username'=>$_SESSION['admin_username'],'full_name'=>$_SESSION['admin_name']];
    $in    = json_decode(file_get_contents('php://input'),true) ?? $_POST;
    $req   = ['brand','model','year','color','price','fuel_type','transmission'];
    foreach ($req as $f) if (empty($in[$f])) jsonRes(['success'=>false,'message'=>"الحقل $f مطلوب"],400);
    $f = array_map(fn($v)=>$db->esc(trim((string)$v)), $in);
    $vin = !empty($in['vin']) ? "'".$db->esc(trim($in['vin']))."'" : 'NULL';
    $db->query("INSERT INTO cars (brand,model,year,color,price,mileage,fuel_type,transmission,status,description,vin,image,engine_size,doors,seats,is_featured)
      VALUES ('{$f['brand']}','{$f['model']}',".(int)$in['year'].",'{$f['color']}',".(float)$in['price'].",".(int)($in['mileage']??0).",'{$f['fuel_type']}','{$f['transmission']}','"
      .$db->esc($in['status']??'متاح')."','".$db->esc($in['description']??'')."',$vin,'".$db->esc($in['image']??'')."','"
      .$db->esc($in['engine_size']??'')."',".(int)($in['doors']??4).",".(int)($in['seats']??5).",".(int)($in['is_featured']??0).")");
    $id = $db->lastId();
    logActivity($admin['id'],'create_car',"إضافة سيارة ID:$id {$in['brand']} {$in['model']}");
    $car = $db->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();
    $car['image_url'] = $car['image'] ? UPLOAD_URL.$car['image'] : null;
    jsonRes(['success'=>true,'message'=>'تمت الإضافة بنجاح!','data'=>$car]);
}

function adminUpdateCar() {
    $db    = Database::getInstance();
    $admin = ['id'=>$_SESSION['admin_id']];
    $in    = json_decode(file_get_contents('php://input'),true) ?? $_POST;
    $id    = (int)($in['id']??$_GET['id']??0);
    if (!$id) jsonRes(['success'=>false,'message'=>'ID مطلوب'],400);
    if (!$db->query("SELECT id FROM cars WHERE id=$id")->num_rows) jsonRes(['success'=>false,'message'=>'غير موجود'],404);
    $fields = [];
    $allowed = ['brand','model','year','color','price','mileage','fuel_type','transmission','status','description','vin','image','engine_size','doors','seats','is_featured'];
    foreach ($allowed as $key) {
        if (!isset($in[$key])) continue;
        if (in_array($key,['year','mileage','doors','seats','is_featured'])) $fields[] = "$key=".(int)$in[$key];
        elseif ($key==='price') $fields[] = "$key=".(float)$in[$key];
        else $fields[] = "$key='".$db->esc(trim($in[$key]))."'";
    }
    if (!$fields) jsonRes(['success'=>false,'message'=>'لا بيانات للتحديث'],400);
    $db->query("UPDATE cars SET ".implode(',',$fields)." WHERE id=$id");
    logActivity($admin['id'],'update_car',"تحديث سيارة ID:$id");
    $car = $db->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();
    $car['image_url'] = $car['image'] ? UPLOAD_URL.$car['image'] : null;
    jsonRes(['success'=>true,'message'=>'تم التحديث بنجاح!','data'=>$car]);
}

function adminDeleteCar() {
    $db    = Database::getInstance();
    $admin = ['id'=>$_SESSION['admin_id']];
    $in    = json_decode(file_get_contents('php://input'),true) ?? [];
    $id    = (int)($in['id']??$_GET['id']??0);
    if (!$id) jsonRes(['success'=>false,'message'=>'ID مطلوب'],400);
    $car = $db->query("SELECT brand,model,image FROM cars WHERE id=$id")->fetch_assoc();
    if (!$car) jsonRes(['success'=>false,'message'=>'غير موجود'],404);
    if ($car['image'] && file_exists(UPLOAD_DIR.$car['image'])) unlink(UPLOAD_DIR.$car['image']);
    $db->query("DELETE FROM cars WHERE id=$id");
    logActivity($admin['id'],'delete_car',"حذف سيارة ID:$id {$car['brand']} {$car['model']}");
    jsonRes(['success'=>true,'message'=>'تم الحذف بنجاح!']);
}

function adminUploadImage() {
    if (!isset($_FILES['image'])) jsonRes(['success'=>false,'message'=>'لم يُرسل ملف'],400);
    $file = $_FILES['image'];
    if ($file['error'] !== UPLOAD_ERR_OK) jsonRes(['success'=>false,'message'=>'خطأ في الرفع'],400);
    if ($file['size'] > MAX_FILE_SIZE) jsonRes(['success'=>false,'message'=>'الحجم يتجاوز 5MB'],400);
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']); finfo_close($finfo);
    if (!in_array($mime, ALLOWED_TYPES)) jsonRes(['success'=>false,'message'=>'نوع الملف غير مسموح'],400);
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR,0755,true);
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $name = 'car_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR.$name)) {
        jsonRes(['success'=>true,'filename'=>$name,'url'=>UPLOAD_URL.$name,'message'=>'تم الرفع بنجاح!']);
    }
    jsonRes(['success'=>false,'message'=>'فشل حفظ الملف'],500);
}

function adminStats() {
    $db = Database::getInstance();
    $total    = $db->query("SELECT COUNT(*) c FROM cars")->fetch_assoc()['c'];
    $avail    = $db->query("SELECT COUNT(*) c FROM cars WHERE status='متاح'")->fetch_assoc()['c'];
    $reserv   = $db->query("SELECT COUNT(*) c FROM cars WHERE status='محجوز'")->fetch_assoc()['c'];
    $sold     = $db->query("SELECT COUNT(*) c FROM cars WHERE status='مباع'")->fetch_assoc()['c'];
    $value    = $db->query("SELECT SUM(price) s FROM cars WHERE status!='مباع'")->fetch_assoc()['s'];
    $orders   = $db->query("SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'];
    $customers= $db->query("SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'];
    $revenue  = $db->query("SELECT SUM(total_price) s FROM orders WHERE status='مكتمل'")->fetch_assoc()['s'];
    $brands   = $db->query("SELECT brand,COUNT(*) cnt FROM cars GROUP BY brand ORDER BY cnt DESC LIMIT 6");
    $bArr=[];
    while ($r=$brands->fetch_assoc()) $bArr[]=$r;
    jsonRes(['success'=>true,'data'=>['total'=>(int)$total,'available'=>(int)$avail,'reserved'=>(int)$reserv,'sold'=>(int)$sold,
      'inventory_value'=>(float)($value??0),'orders'=>(int)$orders,'customers'=>(int)$customers,'revenue'=>(float)($revenue??0),'top_brands'=>$bArr]]);
}

function adminOrders() {
    $db    = Database::getInstance();
    $status= $db->esc($_GET['status']??'');
    $page  = max(1,(int)($_GET['page']??1));
    $limit = 15; $offset=($page-1)*$limit;
    $where = $status ? "WHERE o.status='$status'" : '';
    $total = $db->query("SELECT COUNT(*) c FROM orders o $where")->fetch_assoc()['c'];
    $res   = $db->query("SELECT o.*,c.brand,c.model,c.year FROM orders o JOIN cars c ON c.id=o.car_id $where ORDER BY o.created_at DESC LIMIT $limit OFFSET $offset");
    $orders=[];
    while ($r=$res->fetch_assoc()) $orders[]=$r;
    jsonRes(['success'=>true,'data'=>$orders,'total'=>(int)$total,'pages'=>ceil($total/$limit)]);
}

function adminUpdateOrder() {
    $db    = Database::getInstance();
    $admin = ['id'=>$_SESSION['admin_id']];
    $in    = json_decode(file_get_contents('php://input'),true)??$_POST;
    $id    = (int)($in['id']??0);
    $status= $db->esc($in['status']??'');
    $notes = $db->esc($in['admin_notes']??'');
    if (!$id||!$status) jsonRes(['success'=>false,'message'=>'بيانات ناقصة'],400);
    $db->query("UPDATE orders SET status='$status',admin_notes='$notes' WHERE id=$id");
    logActivity($admin['id'],'update_order',"تحديث طلب ID:$id إلى $status");
    jsonRes(['success'=>true,'message'=>'تم تحديث الطلب بنجاح!']);
}

function adminReviews() {
    $db  = Database::getInstance();
    $res = $db->query("SELECT r.*,c.brand,c.model,cu.full_name FROM reviews r JOIN cars c ON c.id=r.car_id JOIN customers cu ON cu.id=r.customer_id ORDER BY r.created_at DESC LIMIT 50");
    $arr=[];
    while ($row=$res->fetch_assoc()) $arr[]=$row;
    jsonRes(['success'=>true,'data'=>$arr]);
}

function adminApproveReview() {
    $db = Database::getInstance();
    $in = json_decode(file_get_contents('php://input'),true)??$_POST;
    $id = (int)($in['id']??0);
    $ap = (int)($in['approved']??1);
    $db->query("UPDATE reviews SET is_approved=$ap WHERE id=$id");
    jsonRes(['success'=>true,'message'=>$ap?'تمت الموافقة':'تم الرفض']);
}

function adminCustomers() {
    $db   = Database::getInstance();
    $page = max(1,(int)($_GET['page']??1));
    $limit= 20; $offset=($page-1)*$limit;
    $total= $db->query("SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'];
    $res  = $db->query("SELECT id,full_name,email,phone,city,status,created_at,(SELECT COUNT(*) FROM orders WHERE customer_id=customers.id) order_count FROM customers ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $arr=[];
    while ($row=$res->fetch_assoc()) $arr[]=$row;
    jsonRes(['success'=>true,'data'=>$arr,'total'=>(int)$total,'pages'=>ceil($total/$limit)]);
}

function adminExportCsv() {
    $db = Database::getInstance();
    $res = $db->query("SELECT id,brand,model,year,color,price,mileage,fuel_type,transmission,status,vin,engine_size,doors,seats,views_count,created_at FROM cars ORDER BY created_at DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cars_'.date('Y-m-d').'.csv"');
    $out = fopen('php://output','w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out,['المعرف','الماركة','الموديل','السنة','اللون','السعر','المسافة','الوقود','ناقل الحركة','الحالة','رقم الهيكل','المحرك','الأبواب','المقاعد','المشاهدات','تاريخ الإضافة']);
    while ($r=$res->fetch_assoc()) fputcsv($out,array_values($r));
    fclose($out); exit;
}
