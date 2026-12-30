<?php
declare(strict_types=1);

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function token(): string { return bin2hex(random_bytes(20)); }
function go(string $url): never { header('Location: '.$url, true, 303); exit; }
function fail(string $message, int $code): never { http_response_code($code); exit(e($message)); }
function run(string $sql, array $args=[]): PDOStatement {
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function field(string $name, int $max): string {
    $v=$_POST[$name] ?? '';
    if (!is_string($v) || !preg_match('//u',$v) || preg_match_all('/./us',$v)>$max) {
        throw new DomainException('Please shorten the text and try again.');
    }
    return trim($v);
}
function readFrame(string $key): string {
    $file=$_FILES[$key] ?? [];
    if (($file['error'] ?? -1)!==UPLOAD_ERR_OK || $file['size']>6*1024*1024) {
        throw new DomainException('Choose two images under 6 MB each.');
    }
    $path=$file['tmp_name'];
    $info=@getimagesize($path);
    if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)
        || $info[0]*$info[1]>16000000) {
        throw new DomainException('Use JPEG, PNG or WebP images of up to 16 megapixels.');
    }
    $im=@imagecreatefromstring(file_get_contents($path));
    if (!$im) throw new DomainException('This image could not be opened.');
    if ($info[2]===IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $orientation=(int)(@exif_read_data($path)['Orientation'] ?? 1);
        if (in_array($orientation,[2,5,7],true)) imageflip($im,IMG_FLIP_HORIZONTAL);
        if ($orientation===4) imageflip($im,IMG_FLIP_VERTICAL);
        $angle=match($orientation){3=>180,5,8=>90,6,7=>-90,default=>0};
        if ($angle) $im=imagerotate($im,$angle,0);
    }
    $scale=min(1,2400/max(imagesx($im),imagesy($im)));
    $w=max(1,(int)round(imagesx($im)*$scale));
    $h=max(1,(int)round(imagesy($im)*$scale));
    $out=imagecreatetruecolor($w,$h);
    imagealphablending($out,false);
    imagesavealpha($out,true);
    imagecopyresampled($out,$im,0,0,0,0,$w,$h,imagesx($im),imagesy($im));
    ob_start();
    imagewebp($out,null,95);
    return base64_encode(ob_get_clean());
}

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
$_SESSION['csrf'] ??= token();
$csrf=$_SESSION['csrf'];
$voter=$_COOKIE['bc_browser'] ?? '';
if (!is_string($voter) || !preg_match('/^[a-f0-9]{40}$/D',$voter)) {
    $voter=token();
    setcookie('bc_browser',$voter,['expires'=>time()+31536000,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>session_get_cookie_params()['secure']]);
}
$dir=getenv('BY_EYE_DATA') ?: getenv('BLIND_CUT_DATA') ?: __DIR__.'/var';
if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) fail('Storage unavailable.',500);
$db=new PDO('sqlite:'.$dir.'/cuts.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA busy_timeout=5000;
CREATE TABLE IF NOT EXISTS cuts(id TEXT PRIMARY KEY, secret TEXT NOT NULL, question TEXT NOT NULL, closed INTEGER DEFAULT 0);
CREATE TABLE IF NOT EXISTS frames(id TEXT PRIMARY KEY, cut TEXT NOT NULL, label TEXT NOT NULL, data TEXT NOT NULL);
CREATE INDEX IF NOT EXISTS by_cut ON frames(cut);
CREATE TABLE IF NOT EXISTS votes(cut TEXT, browser TEXT, frame TEXT NOT NULL, note TEXT DEFAULT "", PRIMARY KEY(cut,browser));');
if (isset($_GET['image'])) {
    $data=run('SELECT data FROM frames WHERE id=?',[(string)$_GET['image']])->fetchColumn();
    if (!$data) fail('Image unavailable.',404);
    header('Content-Type: image/webp'); echo base64_decode($data); exit;
}
$id=(string)($_GET['cut'] ?? '');
$cut=$id ? run('SELECT * FROM cuts WHERE id=?',[$id])->fetch() : null;
if ($id && !$cut) fail('Comparison unavailable.',404);
$admin=$cut && hash_equals($cut['secret'],(string)($_GET['key'] ?? ''));
$url='?cut='.$id;
$here=$admin ? $url.'&key='.$cut['secret'] : $url;
$frames=$cut ? run('SELECT id,label FROM frames WHERE cut=? ORDER BY rowid',[$id])->fetchAll() : [];
if ($cut && (hexdec(substr(hash_hmac('sha256',$id,$voter),0,2))%2)) $frames=array_reverse($frames);
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($csrf,(string)($_POST['csrf'] ?? ''))) fail('Form expired or upload too large. Return and reload the page.',400);
    try {
        $action=$_POST['action'] ?? '';
        if (!$cut && $action==='create') {
            $q=field('question',160);
            if ($q==='') throw new DomainException('Enter a question for your voters.');
            $items=[];
            foreach (['a','b'] as $i=>$key) $items[]=[token(),field('label_'.$key,60) ?: 'Version '.($i+1),readFrame($key)];
            $new=token(); $secret=token();
            $db->beginTransaction();
            run('INSERT INTO cuts(id,secret,question) VALUES(?,?,?)',[$new,$secret,$q]);
            foreach ($items as [$image,$label,$data]) run('INSERT INTO frames VALUES(?,?,?,?)',[$image,$new,$label,$data]);
            $db->commit();
            go('?cut='.$new.'&key='.$secret);
        }
        if (!$cut) fail('Unknown action.',400);
        if ($action==='close' && $admin) run('UPDATE cuts SET closed=1 WHERE id=?',[$id]);
        elseif ($action==='vote' && in_array($_POST['slot'] ?? '',['0','1'],true)) {
            run('INSERT OR IGNORE INTO votes(cut,browser,frame) SELECT id,?,? FROM cuts WHERE id=? AND closed=0',[$voter,$frames[(int)$_POST['slot']]['id'],$id]);
        } elseif ($action==='note') {
            run('UPDATE votes SET note=? WHERE cut=? AND browser=? AND EXISTS(SELECT 1 FROM cuts WHERE id=? AND closed=0)',[field('note',240),$id,$voter,$id]);
        } else fail('Action unavailable.',403);
        go($action==="note" ? $here."&done=1" : $here);
    } catch (DomainException $ex) { $error=$ex->getMessage(); }
}
$vote=$cut ? run('SELECT frame,note FROM votes WHERE cut=? AND browser=?',[$id,$voter])->fetch() : null;
function hidden(string $action): void {
    global $csrf;
    echo '<input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="csrf" value="'.e($csrf).'">';
}
