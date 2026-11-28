<?php
declare(strict_types=1);
session_name('freshcart_admin');
session_set_cookie_params(['lifetime'=>0,
    'path'=>'/',
    'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off',
    'httponly'=>true,
    'samesite'=>'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
function json_out(array $data, int $status=200):never{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

function shop_db():PDO{
    static $pdo=null;
    if($pdo)return $pdo;
    $dsn='mysql:host='.(getenv('DB_HOST')?:'127.0.0.1')
        .';dbname='.(getenv('DB_NAME')?:'freshcart')
        .';charset=utf8mb4';
    $pdo=new PDO($dsn, getenv('DB_USER')?:'root', getenv('DB_PASS')?:'', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false]);
    return $pdo;
}

function require_csrf():void{
    if(empty($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'], (string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))json_out(['error'=>'Session expired. Refresh and try again.'], 419);
}

function require_admin():void{
    if(empty($_SESSION['admin']))json_out(['error'=>'Please sign in again.'], 401);
}

function admin_credentials():?array{
    $username=getenv('ADMIN_USERNAME');
    $password=getenv('ADMIN_PASSWORD');
    if($username!==false||$password!==false)return is_string($username)&&$username!==''&&is_string($password)&&$password!==''?[$username,$password]:null;
    return in_array((string)($_SERVER['REMOTE_ADDR']??''), ['127.0.0.1','::1'], true)?['admin','admin123']:null;
}
function admin_demo_mode():bool{
    return getenv('ADMIN_USERNAME')===false&&getenv('ADMIN_PASSWORD')===false&&in_array((string)($_SERVER['REMOTE_ADDR']??''), ['127.0.0.1','::1'], true);
}
function input_json():array{
    $v=json_decode(file_get_contents('php://input'), true);
    return is_array($v)?$v:[];
}

function check(bool $ok, string $message):void{
    if(!$ok)throw new RuntimeException($message);
}

function chars(string $s):int{
    return function_exists('mb_strlen')?mb_strlen($s, 'UTF-8'):strlen($s);
}

function dashboard_data():array{
    $pdo=shop_db();
    $stats=$pdo->query("SELECT
        (SELECT COUNT(*) FROM products WHERE active=1) products,
        (SELECT COUNT(*) FROM products WHERE active=1 AND stock=0) outstock,
        (SELECT COUNT(*) FROM categories WHERE active=1) categories,
        (SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()) today,
        (SELECT COUNT(*) FROM orders WHERE status IN ('pending_payment','review')) attention,
        (SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid') sales,
        (SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE(created_at)=CURDATE()) today_sales,
        (SELECT COUNT(*) FROM products WHERE active=1 AND stock BETWEEN 1 AND 5) lowstock")->fetch();
    $trend=[];
    for($offset=6;$offset>=0;$offset--){
        $day=date('Y-m-d', strtotime('-'.$offset.' days'));
        $trend[$day]=['date'=>$day,'label'=>date('D', strtotime($day)),'sales'=>0];
    }
    $q=$pdo->query("SELECT DATE(created_at) day,COALESCE(SUM(total),0) sales FROM orders WHERE payment_status='paid' AND created_at>=CURDATE()-INTERVAL 6 DAY GROUP BY DATE(created_at)");
    foreach($q->fetchAll() as $row)if(isset($trend[$row['day']]))$trend[$row['day']]['sales']=(float)$row['sales'];
    $trend=array_values($trend);
    $categories=$pdo->query('SELECT id,name,icon,slug,sort_order,active FROM categories ORDER BY sort_order,name')->fetchAll();
    $products=$pdo->query('SELECT p.id,p.category_id,p.name,p.description,p.price,p.unit,p.stock,
        p.emoji,p.badge,p.sort_order,p.active,c.name category_name
        FROM products p JOIN categories c ON c.id=p.category_id
        ORDER BY p.active DESC,p.sort_order,p.name')->fetchAll();
    $orders=$pdo->query('SELECT id,order_ref,customer_name,customer_phone,customer_email,
        delivery_address,payment_method,status,payment_status,total,created_at
        FROM orders ORDER BY id DESC LIMIT 100')->fetchAll();
    if($orders){
        $ids=array_column($orders, 'id');
        $marks=implode(',', array_fill(0, count($ids), '?'));
        $q=$pdo->prepare("SELECT order_id,product_name,quantity,unit,unit_price,line_total
            FROM order_items WHERE order_id IN ($marks)");
        $q->execute($ids);
        $lines=[];
        foreach($q->fetchAll() as $line)$lines[$line['order_id']][]=$line;
        foreach($orders as &$order)$order['items']=$lines[$order['id']]??[];
        unset($order);
    }
    return ['stats'=>$stats,
        'categories'=>$categories,
        'products'=>$products,
        'orders'=>$orders,
        'sales_trend'=>$trend];
}
$action=(string)($_GET['action']??'');
if($action!==''){
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if($action==='auth'&&$method==='GET'){
        $_SESSION['csrf']??=bin2hex(random_bytes(32));
        json_out(['authenticated'=>!empty($_SESSION['admin']),'configured'=>admin_credentials()!==null,'demo'=>admin_demo_mode(),'csrf'=>$_SESSION['csrf']]);
    }
    if($action==='login'&&$method==='POST'){
        require_csrf();
        if((int)($_SESSION['locked_until']??0)>time())json_out(['error'=>'Too many attempts. Wait one minute and retry.'], 429);
        $i=input_json();
        $u=trim((string)($i['username']??''));
        $pw=(string)($i['password']??'');
        $credentials=admin_credentials();
        if($credentials!==null&&$u!==''&&$pw!==''&&hash_equals($credentials[0], $u)&&hash_equals($credentials[1], $pw)){
            session_regenerate_id(true);
            $_SESSION['admin']=true;
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            unset($_SESSION['locked_until'], $_SESSION['attempts']);
            json_out(['ok'=>true,
                'csrf'=>$_SESSION['csrf']]);
        }
        $_SESSION['attempts']=(int)($_SESSION['attempts']??0)+1;
        if($_SESSION['attempts']>=5){
            $_SESSION['locked_until']=time()+60;
            $_SESSION['attempts']=0;
        }
        json_out(['error'=>'Username or password is incorrect.'], 401);
    }
    if($action==='dashboard'&&$method==='GET'){
        require_admin();
        try{
            json_out(dashboard_data());
        }
        catch(Throwable $e){
            json_out(['error'=>'Could not load the database. Import database.sql and check DB settings.'], 503);
        }
    }
    if($method!=='POST')json_out(['error'=>'Unsupported request.'], 405);
    require_csrf();
    require_admin();
    $i=input_json();
    if($action==='logout'){
        $_SESSION=[];
        session_destroy();
        json_out(['ok'=>true]);
    }
    try{
        $pdo=shop_db();
        if($action==='save-product'){
            $id=(int)($i['id']??0);
            $cat=filter_var($i['category_id']??null, FILTER_VALIDATE_INT);
            $name=trim((string)($i['name']??''));
            $desc=trim((string)($i['description']??''));
            $price=$i['price']??null;
            $unit=trim((string)($i['unit']??''));
            $stock=filter_var($i['stock']??null, FILTER_VALIDATE_INT);
            $emoji=trim((string)($i['emoji']??''));
            $badge=trim((string)($i['badge']??''));
            $sort=filter_var($i['sort_order']??0, FILTER_VALIDATE_INT);
            $active=(int)filter_var($i['active']??true, FILTER_VALIDATE_BOOLEAN);
            check($name!==''&&chars($name)<=100, 'Product name is required (100 characters maximum).');
            check(chars($desc)<=220, 'Description is too long.');
            check(is_numeric($price)&&(float)$price>0, 'Enter a valid price.');
            check($unit!==''&&chars($unit)<=32, 'Enter a unit such as 1 kg.');
            check($stock!==false&&$stock>=0&&$stock<=1000000, 'Stock must be between 0 and 1,000,000.');
            check($cat!==false&&$cat>0, 'Choose a category.');
            check($emoji!==''&&chars($emoji)<=12, 'Enter a short emoji.');
            check(chars($badge)<=32, 'Badge must be 32 characters or fewer.');
            check($sort!==false&&$sort>=0, 'Sort order must be zero or greater.');
            $q=$pdo->prepare('SELECT COUNT(*) FROM categories WHERE id=? AND (active=1 OR ?=0)');
            $q->execute([$cat,$active]);
            check((int)$q->fetchColumn()>0, 'Choose an active category for active products.');
            $values=[$cat,
                $name,
                $desc,
                number_format((float)$price,
                2,
                '.',
                ''),
                $unit,
                $stock,
                $emoji,
                $badge?:null,
                $sort,
                $active];
            if($id){
                $q=$pdo->prepare('UPDATE products SET category_id=?,name=?,description=?,price=?,unit=?,stock=?,emoji=?,badge=?,sort_order=?,active=? WHERE id=?');
                $q->execute([...$values,
                    $id]);
                check($q->rowCount()>0||(int)$pdo->query('SELECT COUNT(*) FROM products WHERE id='.(int)$id)->fetchColumn()>0, 'Product not found.');
            }
            else{
                $q=$pdo->prepare('INSERT INTO products(category_id,name,description,price,unit,stock,emoji,badge,sort_order,active) VALUES(?,?,?,?,?,?,?,?,?,?)');
                $q->execute($values);
            }
            json_out(['ok'=>true]);
        }
        if($action==='archive-product'){
            $id=filter_var($i['id']??null, FILTER_VALIDATE_INT);
            check($id!==false&&$id>0, 'Choose a product.');
            $q=$pdo->prepare('UPDATE products SET active=0 WHERE id=?');
            $q->execute([$id]);
            check($q->rowCount()===1, 'Product not found or already archived.');
            json_out(['ok'=>true]);
        }
        if($action==='save-category'){
            $id=(int)($i['id']??0);
            $name=trim((string)($i['name']??''));
            $icon=trim((string)($i['icon']??''));
            $sort=filter_var($i['sort_order']??0, FILTER_VALIDATE_INT);
            $active=(int)filter_var($i['active']??true, FILTER_VALIDATE_BOOLEAN);
            check($name!==''&&chars($name)<=60, 'Category name is required (60 characters maximum).');
            check($icon!==''&&chars($icon)<=12, 'Add a short icon or emoji.');
            check($sort!==false&&$sort>=0, 'Sort order must be zero or greater.');
            if(!$active){
                $q=$pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id=? AND active=1');
                $q->execute([$id]);
                check((int)$q->fetchColumn()===0, 'Archive or move active products before archiving this category.');
            }
            $ascii=function_exists('iconv')?iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name):$name;
            $slug=strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', (string)$ascii), '-'));
            if(!$slug)$slug='category-'.bin2hex(random_bytes(3));
            if($id){
                $q=$pdo->prepare('UPDATE categories SET name=?,slug=?,icon=?,sort_order=?,active=? WHERE id=?');
                $q->execute([$name,$slug,$icon,$sort,$active,$id]);
                check($q->rowCount()>0||(int)$pdo->query('SELECT COUNT(*) FROM categories WHERE id='.(int)$id)->fetchColumn()>0, 'Category not found.');
            }else{
                $q=$pdo->prepare('INSERT INTO categories(name,slug,icon,sort_order,active) VALUES(?,?,?,?,?)');
                $q->execute([$name,$slug,$icon,$sort,$active]);
            }
            json_out(['ok'=>true]);
        }
        if($action==='update-order'){
            $id=filter_var($i['id']??null, FILTER_VALIDATE_INT);
            $next=(string)($i['status']??'');
            check($id!==false&&$id>0, 'Choose an order.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT status,payment_method,payment_status FROM orders WHERE id=? FOR UPDATE');
            $q->execute([$id]);
            $order=$q->fetch();
            $steps=['confirmed'=>['processing'],
                'processing'=>['shipped'],
                'shipped'=>['delivered']];
            if($order&&$order['payment_method']==='cod'&&$order['payment_status']==='unpaid'&&in_array($order['status'], ['confirmed',
                'processing'], true))$steps[$order['status']][]='cancelled';
            check($order&&in_array($next, $steps[$order['status']]??[], true), 'That order status change is not allowed.');
            if($next==='cancelled'){
                $lines=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?');
                $lines->execute([$id]);
                $restore=$pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?');
                foreach($lines->fetchAll() as $line)$restore->execute([(int)$line['quantity'],
                    (int)$line['product_id']]);
            }
            $pdo->prepare('UPDATE orders SET status=?,updated_at=NOW() WHERE id=?')->execute([$next,
                $id]);
            $pdo->commit();
            json_out(['ok'=>true]);
        }
        if($action==='approve-review'){
            $id=filter_var($i['id']??null, FILTER_VALIDATE_INT);
            check($id!==false&&$id>0, 'Choose an order.');
            $pdo->beginTransaction();
            $q=$pdo->prepare("SELECT id FROM orders WHERE id=? AND payment_method='sslcommerz' AND status='review' AND payment_status='review' FOR UPDATE");
            $q->execute([$id]);
            check((bool)$q->fetch(), 'This order is not awaiting payment review.');
            $lines=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?');
            $lines->execute([$id]);
            $items=$lines->fetchAll();
            $lock=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');
            $take=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
            foreach($items as $line){
                $lock->execute([(int)$line['product_id']]);
                check((int)$lock->fetchColumn()>=(int)$line['quantity'], 'Not enough stock to approve this order. Restock the products and retry.');
                $take->execute([(int)$line['quantity'],
                    (int)$line['product_id'],
                    (int)$line['quantity']]);
            }
            $pdo->prepare("UPDATE orders SET status='confirmed',payment_status='paid',updated_at=NOW() WHERE id=?")->execute([$id]);
            $pdo->commit();
            json_out(['ok'=>true]);
        }
        if($action==='mark-cod-paid'){
            $id=filter_var($i['id']??null, FILTER_VALIDATE_INT);
            check($id!==false&&$id>0, 'Choose an order.');
            $q=$pdo->prepare("UPDATE orders SET payment_status='paid',updated_at=NOW() WHERE id=? AND payment_method='cod' AND status='delivered' AND payment_status='unpaid'");
            $q->execute([$id]);
            check($q->rowCount()===1, 'Only delivered, unpaid cash orders can be marked paid.');
            json_out(['ok'=>true]);
        }
        json_out(['error'=>'Unknown request.'], 404);
    }
    catch(RuntimeException $e){
        if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
        json_out(['error'=>$e->getMessage()], 422);
    }
    catch(Throwable $e){
        if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
        json_out(['error'=>'Could not save. Check database settings and make sure category names are unique.'], 409);
    }
}
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#f6f8f3">
<title>FreshCart admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="assets/css/style.css" rel="stylesheet"><link href="assets/css/admin.css" rel="stylesheet">
</head><body class="admin-page">
<header class="top"><div class="top-inner">
<a class="brand" href="index.php"><span class="brand-mark"><i class="bi bi-basket2-fill"></i></span><span>fresh<span>cart</span><small>SHOP ADMIN</small></span></a>
<div class="top-actions"><a class="store-link" href="index.php"><i class="bi bi-arrow-up-right"></i> View shop</a><button id="logout" class="smallbtn d-none"><i class="bi bi-box-arrow-right"></i> Sign out</button></div>
</div></header>
<main class="admin">
<section id="loginBox" class="login d-none">
<div class="login-icon"><i class="bi bi-basket2-fill"></i></div><div class="eyebrow">FRESHCART MANAGEMENT</div><h1>Welcome back.</h1>
<p class="muted">Sign in to manage your shop, inventory and customer orders.</p>
<form id="loginForm"><label>Username<input name="username" autocomplete="username" required></label><label>Password<input name="password" type="password" autocomplete="current-password" required></label><div id="loginError" class="notice d-none" role="alert"></div><button class="btn btn-forest w-100">Sign in <i class="bi bi-arrow-right"></i></button></form>
<p id="loginHelp" class="login-help muted"></p></section>
<section id="app" class="d-none">
<div class="heading"><div><div class="eyebrow">YOUR MARKET, AT A GLANCE</div><h1>Shop dashboard.</h1><p class="muted">A clear view of sales, stock and the orders that need you.</p></div><button id="refresh" class="smallbtn"><i class="bi bi-arrow-clockwise"></i> Refresh</button></div>
<div id="error" class="notice d-none" role="alert"></div><div id="cards" class="cards"></div>
<nav class="tabs" aria-label="Admin sections"><button class="on" data-tab="overview"><i class="bi bi-grid"></i> Overview</button><button data-tab="orders"><i class="bi bi-receipt"></i> Orders <span id="attentionBadge" class="tab-badge"></span></button><button data-tab="products"><i class="bi bi-box-seam"></i> Products</button><button data-tab="categories"><i class="bi bi-tags"></i> Categories</button></nav>
<section class="pane on" data-pane="overview"><div class="overview-grid">
<div class="panel chart-panel"><div class="section-head"><div><span class="eyebrow">PAID ORDERS</span><h2>Sales this week</h2></div><span id="weekSales" class="week-total"></span></div><div id="salesChart" class="sales-chart"></div></div>
<div class="panel"><div class="section-head"><div><span class="eyebrow">INVENTORY WATCH</span><h2>Running low</h2></div><button class="text-action" data-open-tab="products">View products <i class="bi bi-arrow-right"></i></button></div><div id="lowStock" class="list-stack"></div></div>
<div class="panel recent-panel"><div class="section-head"><div><span class="eyebrow">LATEST ACTIVITY</span><h2>Recent orders</h2></div><button class="text-action" data-open-tab="orders">All orders <i class="bi bi-arrow-right"></i></button></div><div id="recentOrders" class="recent-list"></div></div>
</div></section>
<section class="pane" data-pane="orders"><div class="panel">
<div class="section-head"><div><span class="eyebrow">FULFILLMENT</span><h2>Customer orders</h2><span id="orderCount" class="muted"></span></div><button id="exportOrders" class="smallbtn"><i class="bi bi-download"></i> Export CSV</button></div>
<div class="toolbar"><label class="searchbox"><i class="bi bi-search"></i><input id="orderSearch" type="search" placeholder="Search orders or customers"></label>
<select id="orderStatus" aria-label="Filter by order status"><option value="">All statuses</option><option value="pending_payment">Pending payment</option><option value="review">Needs review</option><option value="confirmed">Confirmed</option><option value="processing">Processing</option><option value="shipped">Shipped</option><option value="delivered">Delivered</option><option value="payment_failed">Payment failed</option><option value="cancelled">Cancelled</option></select>
<select id="orderPayment" aria-label="Filter by payment method"><option value="">All payment methods</option><option value="cod">Cash on delivery</option><option value="sslcommerz">SSLCommerz</option></select></div><div id="orders" class="tables"></div></div></section>
<section class="pane" data-pane="products"><div class="panel">
<div class="section-head"><div><span class="eyebrow">CATALOGUE</span><h2>Products</h2><span id="productCount" class="muted"></span></div><button id="newProduct" class="btn btn-forest"><i class="bi bi-plus-lg"></i> Add product</button></div>
<form id="productForm" class="form d-none"><input name="id" type="hidden"><div class="grid">
<label>Product name<input name="name" maxlength="100" required></label><label>Category<select name="category_id" required></select></label>
<label>Price (BDT)<input name="price" type="number" min=".01" step=".01" required></label><label>Unit<input name="unit" maxlength="32" placeholder="1 kg" required></label>
<label>Stock quantity<input name="stock" type="number" min="0" max="1000000" required></label><label>Emoji<input name="emoji" maxlength="12" required></label>
<label>Badge<input name="badge" maxlength="32" placeholder="Optional"></label><label>Display order<input name="sort_order" type="number" min="0" value="0"></label>
<label class="wide">Description<textarea name="description" maxlength="220" rows="2"></textarea></label><label>Status<select name="active"><option value="1">Active</option><option value="0">Archived</option></select></label></div>
<div class="form-actions"><button class="btn btn-forest">Save product</button><button id="cancelProduct" class="smallbtn" type="button">Cancel</button></div></form>
<div class="toolbar"><label class="searchbox"><i class="bi bi-search"></i><input id="productSearch" type="search" placeholder="Search products"></label><select id="productStatus" aria-label="Filter products"><option value="">All products</option><option value="active">Active</option><option value="archived">Archived</option><option value="low">Low stock</option></select></div>
<div id="products" class="tables"></div></div></section>
<section class="pane" data-pane="categories"><div class="panel"><div class="section-head"><div><span class="eyebrow">SHOP ORGANIZATION</span><h2>Categories</h2></div></div>
<form id="categoryForm" class="form category-form"><input name="id" type="hidden"><div class="grid">
<label>Category name<input name="name" maxlength="60" required></label><label>Icon or emoji<input name="icon" maxlength="12" required></label>
<label>Display order<input name="sort_order" type="number" min="0" value="1"></label><label>Status<select name="active"><option value="1">Active</option><option value="0">Archived</option></select></label></div>
<div class="form-actions"><button class="btn btn-forest">Save category</button><button id="cancelCategory" class="smallbtn" type="button">Clear</button></div><p class="muted category-hint">Archive active products before archiving their category.</p></form>
<div id="categories" class="tables"></div></div></section>
</section></main><script src="assets/js/admin.js"></script></body></html>