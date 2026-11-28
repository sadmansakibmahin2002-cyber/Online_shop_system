<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
function db():PDO{
    static $pdo=null;
    if($pdo instanceof PDO)return $pdo;
    $host=getenv('DB_HOST')?:'127.0.0.1';
    $name=getenv('DB_NAME')?:'freshcart';
    $user=getenv('DB_USER')?:'root';
    $pass=getenv('DB_PASS')?:'';
    $pdo=new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false]);
    return $pdo;
}

function out(array $d, int $s=200):never{
    http_response_code($s);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

function base_url():string{
    $b=getenv('APP_BASE_URL');
    if($b)return rtrim($b, '/');
    $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
    $path=str_replace(' ', '%20', dirname($_SERVER['SCRIPT_NAME']??'/'));
    return $scheme.'://'.($_SERVER['HTTP_HOST']??'localhost').rtrim($path==='/'?'':$path, '/');
}

function go(string $s, string $ref=''):never{
    $url=base_url().'/index.php?payment='.rawurlencode($s);
    if($ref!=='')$url.='&order='.rawurlencode($ref);
    header('Location: '.$url, true, 303);
    exit;
}

function new_ref():string{
    return 'FC'.date('ymd').strtoupper(bin2hex(random_bytes(3)));
}

function get_items(PDO $pdo, array $items):array{
    $ids=array_keys($items);
    if(!$ids)throw new RuntimeException('Your basket is empty.');
    $marks=implode(',', array_fill(0, count($ids), '?'));
    $q=$pdo->prepare("SELECT id,name,price,stock,unit FROM products WHERE id IN ({$marks}) FOR UPDATE");
    $q->execute($ids);
    $rows=[];
    foreach($q->fetchAll() as $r)$rows[(int)$r['id']]=$r;
    if(count($rows)!==count($items))throw new RuntimeException('A product is no longer available.');
    foreach($items as $id=>$qty){
        if((int)$rows[$id]['stock']<$qty){
            $message=(int)$rows[$id]['stock']<1
                ?'Out of stock: '
                :'Only '.(int)$rows[$id]['stock'].' left: ';
            throw new RuntimeException($message.$rows[$id]['name'].'. Update your basket.');
        }
    }
    return $rows;
}

function save_order(PDO $pdo, array $c, array $items, array $rows, string $method, string $status, int $sub, int $delivery, int $total, string $ref):void{
    $q=$pdo->prepare('INSERT INTO orders (
        order_ref,customer_name,customer_phone,customer_email,delivery_address,
        payment_method,status,payment_status,subtotal,delivery_fee,total,created_at,updated_at
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
    $q->execute([$ref,
        $c['name'],
        $c['phone'],
        $c['email'],
        $c['address'],
        $method,
        $status,
        'unpaid',
        $sub,
        $delivery,
        $total]);
    $oid=(int)$pdo->lastInsertId();
    $line=$pdo->prepare('INSERT INTO order_items (
        order_id,product_id,product_name,unit,unit_price,quantity,line_total
    ) VALUES (?,?,?,?,?,?,?)');
    foreach($items as $id=>$qty)$line->execute([$oid,
        $id,
        $rows[$id]['name'],
        $rows[$id]['unit'],
        $rows[$id]['price'],
        $qty,
        round((float)$rows[$id]['price']*$qty,
        2)]);
}

function callback(bool $ipn=false):never{
    $ref=trim((string)($_POST['tran_id']??$_GET['tran_id']??''));
    if($ref===''){
        if($ipn)out(['ok'=>false], 400);
        go('failed');
    }
    try{
        $pdo=db();
        $q=$pdo->prepare("SELECT id,total,payment_status FROM orders WHERE order_ref=? AND payment_method='sslcommerz'");
        $q->execute([$ref]);
        $order=$q->fetch();
        if(!$order){
            if($ipn)out(['ok'=>false], 404);
            go('failed');
        }
        if($order['payment_status']==='paid'){
            if($ipn)out(['ok'=>true]);
            go('success', $ref);
        }
        $val=trim((string)($_POST['val_id']??$_GET['val_id']??''));
        if($val===''||!function_exists('curl_init'))throw new RuntimeException('Payment validation unavailable.');
        $url='https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php?'.http_build_query(['val_id'=>$val,
            'store_id'=>getenv('SSLCOMMERZ_STORE_ID')?:'testbox',
            'store_passwd'=>getenv('SSLCOMMERZ_STORE_PASSWORD')?:'qwerty',
            'format'=>'json']);
        $ch=curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_TIMEOUT=>20,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2]);
        $raw=curl_exec($ch);
        $http=(int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $v=is_string($raw)?json_decode($raw, true):null;
        if(
            $http!==200
            ||!is_array($v)
            ||!in_array($v['status']??'', ['VALID','VALIDATED'], true)
            ||($v['tran_id']??'')!==$ref
            ||strtoupper((string)($v['currency']??''))!=='BDT'
            ||abs((float)($v['amount']??0)-(float)$order['total'])>.01
        ){
            throw new RuntimeException('Payment could not be verified.');
        }
        if((string)($v['risk_level']??'0')==='1'){
            $pdo->prepare("UPDATE orders SET status='review',payment_status='review',updated_at=NOW() WHERE order_ref=?")->execute([$ref]);
            if($ipn)out(['ok'=>true,
                'review'=>true]);
            go('review', $ref);
        }
        $pdo->beginTransaction();
        $lock=$pdo->prepare('SELECT id,payment_status FROM orders WHERE order_ref=? FOR UPDATE');
        $lock->execute([$ref]);
        $o=$lock->fetch();
        if($o&&$o['payment_status']!=='paid'){
            $lines=$pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?');
            $lines->execute([(int)$o['id']]);
            foreach($lines->fetchAll() as $line){
                $s=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');
                $s->execute([(int)$line['product_id']]);
                if((int)$s->fetchColumn()<(int)$line['quantity'])throw new RuntimeException('Paid order needs stock review.');
                $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([(int)$line['quantity'],
                    (int)$line['product_id']]);
            }
            $pdo->prepare("UPDATE orders SET status='confirmed',payment_status='paid',updated_at=NOW() WHERE order_ref=?")->execute([$ref]);
        }
        $pdo->commit();
        if($ipn)out(['ok'=>true]);
        go('success', $ref);
    }
    catch(Throwable $e){
        if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
        if($ipn)out(['ok'=>false], 400);
        go('review', $ref);
    }
}
$action=(string)($_GET['action']??'');
if($action==='ssl-success'||$action==='ssl-ipn')callback($action==='ssl-ipn');
if($action==='ssl-fail'||$action==='ssl-cancel'){
    $ref=trim((string)($_POST['tran_id']??$_GET['tran_id']??''));
    if($ref!==''){
        try{
            $pdo=db();
            $pdo->prepare("UPDATE orders SET status='payment_failed',updated_at=NOW() WHERE order_ref=? AND payment_status='unpaid'")->execute([$ref]);
        }
        catch(Throwable $e){
        }
    }
    go($action==='ssl-cancel'?'cancelled':'failed', $ref);
}
if($action==='products'&&$_SERVER['REQUEST_METHOD']==='GET'){
    try{
        $pdo=db();
        $products=$pdo->query('SELECT p.id,p.name,p.description,p.price,p.unit,p.stock,p.emoji,p.badge,
            c.id category_id,c.name category_name,c.slug category_slug
            FROM products p JOIN categories c ON c.id=p.category_id
            WHERE p.active=1 AND c.active=1 ORDER BY p.sort_order,p.name')->fetchAll();
        $cats=$pdo->query('SELECT id,name,slug,icon FROM categories WHERE active=1 ORDER BY sort_order,name')->fetchAll();
        out(['products'=>$products,
            'categories'=>$cats]);
    }
    catch(Throwable $e){
        out(['error'=>'Could not connect to the grocery database. Import database.sql and check DB settings.'], 503);
    }
}
if($action==='checkout'&&$_SERVER['REQUEST_METHOD']==='POST'){
    $input=json_decode(file_get_contents('php://input'), true);
    if(!is_array($input))out(['error'=>'Please try again.'], 400);
    $c=['name'=>trim((string)($input['customer']['name']??'')),
        'phone'=>trim((string)($input['customer']['phone']??'')),
        'email'=>trim((string)($input['customer']['email']??'')),
        'address'=>trim((string)($input['customer']['address']??''))];
    foreach($c as $k=>$v)if($v===''||strlen($v)>($k==='address'?220:120))out(['error'=>'Please complete all delivery details.'], 422);
    if(!filter_var($c['email'], FILTER_VALIDATE_EMAIL))out(['error'=>'Enter a valid email address.'], 422);
    $raw=$input['items']??[];
    if(!is_array($raw)||count($raw)<1||count($raw)>40)out(['error'=>'Your basket is empty or too large.'], 422);
    $items=[];
    foreach($raw as $line){
        $id=filter_var($line['id']??null, FILTER_VALIDATE_INT);
        $qty=filter_var($line['quantity']??null, FILTER_VALIDATE_INT);
        if(!$id||!$qty||$qty<1||$qty>99)out(['error'=>'Check basket quantities.'], 422);
        $items[(int)$id]=($items[(int)$id]??0)+(int)$qty;
    }
    foreach($items as $qty)if($qty>99)out(['error'=>'A basket quantity is too high.'], 422);
    $method=(string)($input['payment_method']??'');
    if(!in_array($method, ['cod',
        'sslcommerz'], true))out(['error'=>'Choose a payment method.'], 422);
    try{
        $pdo=db();
        $pdo->beginTransaction();
        $rows=get_items($pdo, $items);
        $sub=0;
        foreach($items as $id=>$qty)$sub+=(int)round((float)$rows[$id]['price']*100)*$qty;
        $sub=(int)round($sub/100);
        $delivery=$sub>=1500?0:60;
        $total=$sub+$delivery;
        $ref=new_ref();
        if($method==='cod'){
            save_order($pdo, $c, $items, $rows, 'cod', 'confirmed', $sub, $delivery, $total, $ref);
            $take=$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
            foreach($items as $id=>$qty)$take->execute([$qty,
                $id,
                $qty]);
            $pdo->commit();
            out(['ok'=>true,
                'method'=>'cod',
                'order_ref'=>$ref,
                'total'=>$total]);
        }
        save_order($pdo, $c, $items, $rows, 'sslcommerz', 'pending_payment', $sub, $delivery, $total, $ref);
        $pdo->commit();
        $base=base_url().'/api.php?action=';
        $name=substr($c['name'], 0, 50);
        $addr=substr($c['address'], 0, 50);
        $payload=['store_id'=>getenv('SSLCOMMERZ_STORE_ID')?:'testbox',
            'store_passwd'=>getenv('SSLCOMMERZ_STORE_PASSWORD')?:'qwerty',
            'total_amount'=>number_format($total,
            2,
            '.',
            ''),
            'currency'=>'BDT',
            'tran_id'=>$ref,
            'success_url'=>$base.'ssl-success',
            'fail_url'=>$base.'ssl-fail',
            'cancel_url'=>$base.'ssl-cancel',
            'ipn_url'=>$base.'ssl-ipn',
            'cus_name'=>$name,
            'cus_email'=>$c['email'],
            'cus_add1'=>$addr,
            'cus_city'=>'Dhaka',
            'cus_postcode'=>'1207',
            'cus_country'=>'Bangladesh',
            'cus_phone'=>substr($c['phone'],
            0,
            20),
            'shipping_method'=>'YES',
            'ship_name'=>$name,
            'ship_add1'=>$addr,
            'ship_city'=>'Dhaka',
            'ship_postcode'=>'1207',
            'ship_country'=>'Bangladesh',
            'product_name'=>'FreshCart grocery order',
            'product_category'=>'grocery',
            'product_profile'=>'general'];
        if(!function_exists('curl_init')){
            $pdo->prepare("UPDATE orders SET status='payment_failed' WHERE order_ref=?")->execute([$ref]);
            out(['error'=>'PHP cURL is required for SSLCommerz. Enable it and retry.'], 503);
        }
        $ch=curl_init('https://sandbox.sslcommerz.com/gwprocess/v4/api.php');
        curl_setopt_array($ch, [CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>http_build_query($payload),
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_TIMEOUT=>25,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2]);
        $raw=curl_exec($ch);
        $http=(int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $g=is_string($raw)?json_decode($raw, true):null;
        if($http<200||$http>=300||!is_array($g)||empty($g['GatewayPageURL'])){
            $pdo->prepare("UPDATE orders SET status='payment_failed' WHERE order_ref=?")->execute([$ref]);
            out(['error'=>'SSLCommerz could not start payment. Check sandbox credentials and public site URL.'], 502);
        }
        out(['ok'=>true,
            'method'=>'sslcommerz',
            'gateway_url'=>$g['GatewayPageURL'],
            'order_ref'=>$ref]);
    }
    catch(Throwable $e){
        if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
        out(['error'=>$e instanceof RuntimeException?$e->getMessage():'We could not place your order. Please try again.'], 409);
    }
}
out(['error'=>'Unknown request.'], 404);
