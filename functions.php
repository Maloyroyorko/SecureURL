<?php
declare(strict_types=1);
ini_set('display_errors', '0');

function h(mixed $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function field(array $source, string $name, int $max=2048): string {
    $v = $source[$name] ?? '';
    return is_string($v) && strlen($v) <= $max ? $v : '';
}
function headersSafe(): void {
    header('Content-Type: text/html; charset=UTF-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' blob:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'; connect-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
}
function startPage(string $title, string $brand='SecureURL', bool $admin=false): void {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<title>'.h($title).' | '.h($brand).'</title><link rel="stylesheet" href="style.css"><script defer src="qrcode.js"></script><script defer src="script.js"></script></head><body><header class="top">'
        .'<a class="brand" href="index.php"><span class="logo">↗</span> '.h($brand).'</a><nav><a href="index.php">Home</a><a href="report.php">Report a link</a>'
        .($admin?'<a href="admin.php">Dashboard</a>':'<a href="login.php">Admin</a>').'<button class="theme" type="button" id="theme">Theme</button></nav></header><main>';
}
function endPage(): void {
    echo '</main><footer>Credit to: <strong>Maloy Roy Orko - Web Security Insights</strong><nav>'
        .'<a href="https://websecurityinsights.my.id/" rel="noreferrer noopener">Website</a>'
        .'<a href="https://www.linkedin.com/in/maloyroyorko/" rel="noreferrer noopener">LinkedIn</a>'
        .'<a href="https://github.com/Maloyroyorko" rel="noreferrer noopener">GitHub</a></nav></footer></body></html>';
}
function stop(int $status, string $message): never {
    http_response_code($status); startPage('Request unavailable');
    echo '<section class="card"><h1>Request unavailable</h1><p>'.h($message).'</p><a href="index.php">Return home</a></section>';
    endPage(); exit;
}
function go(string $path): never {
    // Only constants used by application call sites, never request data.
    header('Location: '.$path, true, 303); exit;
}
function failSafe(Throwable $e): never {
    error_log('SecureURL failure: '.get_class($e));
    stop(503, 'The service is temporarily unavailable.');
}
function hostValid(string $host): bool {
    return strlen($host)<=253
        && preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/D', $host)===1
        && !preg_match('/(?:\A|\.)xn--/i', $host)
        && !preg_match('/\.(?:local|localhost|internal|test|invalid|example|onion|lan|home|arpa)\z/D', $host);
}
function urlHost(mixed $url): ?string {
    if (!is_string($url)||strlen($url)>2048||$url===''||preg_match('/[^\x21-\x7e]/',$url)
        ||str_contains($url,"\\")||strpbrk($url,'<>"')!==false
        ||preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f)/i',$url)||preg_match('/%(?![0-9a-f]{2})/i',$url)) return null;
    if (!preg_match('~\Ahttps?://([^/?#]+)(?:[/?#].*)?\z~iD',$url,$m)) return null;
    $host=strtolower($m[1]);
    if (!hostValid($host)) return null;
    $p=parse_url($url);
    return is_array($p)&&isset($p['host'],$p['scheme'])&&strtolower($p['host'])===$host
        &&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['port'])
        &&filter_var($url,FILTER_VALIDATE_URL)!==false ? $host : null;
}
function codeValid(mixed $v): bool {
    return is_string($v)&&preg_match('/\A[a-z0-9][a-z0-9_-]{3,30}[a-z0-9]\z/D',$v)===1
        &&!in_array($v,['admin','login','logout','install','report','redirect','index','captcha','functions','config','tests','robots','sitemap','assets','favicon','security','privacy','api','health','healthcheck','status'],true);
}
function newCode(int $length): string {
    $alphabet='abcdefghjkmnpqrstuvwxyz23456789'; $out='';
    for($i=0;$i<$length;$i++) $out.=$alphabet[random_int(0,strlen($alphabet)-1)];
    return $out;
}
function config(): array {
    $c=require __DIR__.'/config.php';
    $base=$c['base_url'];
    $valid=$c['local_development']
        ? preg_match('~\Ahttp://(?:127\.0\.0\.1|localhost)(?::[0-9]{1,5})?(?:/[a-zA-Z0-9_-]+)*\z~D',$base)
        : urlHost($base)!==null&&preg_match('~\Ahttps://[a-zA-Z0-9.-]+(?:/[a-zA-Z0-9_-]+)*\z~D',$base);
    if (!$valid||strlen($base)>180||!preg_match('/\A[a-f0-9]{64}\z/D',$c['app_key'])
        ||$c['db_name']===''||$c['db_user']===''||$c['db_user']==='root'||$c['db_password']==='') stop(503,'Complete the private configuration first.');
    if ($c['local_development']) {
        if (!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)) stop(403,'Local mode is loopback-only.');
    } else {
        if (!in_array(strtolower((string)($_SERVER['HTTPS']??'')),['on','1'],true)) stop(403,'HTTPS is required.');
        header('Strict-Transport-Security: max-age=31536000');
    }
    return $c;
}
function connect(array $c): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $db=new mysqli($c['db_host'],$c['db_user'],$c['db_password'],$c['db_name']);
    $db->set_charset('utf8mb4'); $db->query("SET time_zone = '+00:00'"); return $db;
}
function one(mysqli $db,string $sql,array $params=[]): ?array {
    $r=$db->execute_query($sql,$params); return $r->fetch_assoc() ?: null;
}
function allRows(mysqli $db,string $sql,array $params=[]): array {
    return $db->execute_query($sql,$params)->fetch_all(MYSQLI_ASSOC);
}
function run(mysqli $db,string $sql,array $params=[]): int {
    $db->execute_query($sql,$params); return $db->affected_rows;
}
function settings(mysqli $db): array {
    $s=one($db,'SELECT * FROM settings WHERE id=1');
    if (!$s) throw new RuntimeException('Settings missing'); return $s;
}
function boot(bool $needInstalled=true): array {
    headersSafe(); $c=config(); $db=connect($c); $s=settings($db);
    if ($needInstalled && !(int)$s['installed']) stop(503,'Installation is not complete.');
    return [$c,$db,$s];
}
function ipDigest(array $c,string $ip): string {
    $bytes=inet_pton($ip);
    if ($bytes===false) throw new InvalidArgumentException('Invalid address');
    if (strlen($bytes)===16&&substr($bytes,0,12)===str_repeat("\0",10)."\xff\xff") $bytes=substr($bytes,12);
    return hash_hmac('sha256','ip:'.$bytes,hex2bin($c['app_key']),true);
}
function visitor(array $c): string {
    $ip=$_SERVER['REMOTE_ADDR']??'';
    if (!is_string($ip)||!filter_var($ip,FILTER_VALIDATE_IP)) stop(403,'Unknown client address.');
    return ipDigest($c,$ip);
}
function checkBlock(mysqli $db,array $c): void {
    if (one($db,'SELECT 1 FROM blocked_ips WHERE ip_key=? AND (expires_at IS NULL OR expires_at>UTC_TIMESTAMP())',[visitor($c)])) {
        run($db,'INSERT INTO security_daily(day,ip_denied) VALUES(UTC_DATE(),1) ON DUPLICATE KEY UPDATE ip_denied=ip_denied+1');
        stop(403,'Access is restricted.');
    }
}
// Atomic fixed window. Each bucket is locked until the count and decision commit.
function consume(mysqli $db,array $c,string $scope,string $subject,int $max,int $seconds): bool {
    if ($max<1||$seconds<1) return false;
    $slot=intdiv(time(),$seconds); $end=($slot+1)*$seconds;
    $key=hash_hmac('sha256',$scope.':'.$slot.':'.$subject,hex2bin($c['app_key']),true);
    $db->begin_transaction();
    try {
        run($db,'INSERT INTO limits(bucket,hits,expires_at) VALUES(?,1,FROM_UNIXTIME(?)) ON DUPLICATE KEY UPDATE hits=LEAST(hits+1,1000000)',[$key,$end]);
        $row=one($db,'SELECT hits FROM limits WHERE bucket=? FOR UPDATE',[$key]);
        $db->commit(); return (int)$row['hits']<=$max;
    } catch(Throwable $e){$db->rollback();throw $e;}
}
function throttle(mysqli $db,array $c,string $scope,int $max,int $seconds=3600,int $global=500): void {
    if (!consume($db,$c,$scope,visitor($c),$max,$seconds)||!consume($db,$c,$scope.'-global','all',$global,$seconds)) {
        rateDenied($db,$seconds);
    }
}
function rateDenied(mysqli $db,int $seconds): never {
    run($db,'INSERT INTO security_daily(day,rate_denied) VALUES(UTC_DATE(),1) ON DUPLICATE KEY UPDATE rate_denied=rate_denied+1');
    header('Retry-After: '.($seconds-time()%$seconds));
    stop(429,'Too many requests. Try again later.');
}
function sessionOpen(array $c): void {
    if (session_status()===PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); ini_set('session.use_trans_sid','0');
    session_name($c['local_development']?'SecureURLDev':'__Host-SecureURL');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','domain'=>'','secure'=>!$c['local_development'],'httponly'=>true,'samesite'=>'Strict']);
    session_cache_limiter('');
    if (!session_start()) throw new RuntimeException('Session unavailable');
    if (!isset($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
}
function csrf(): string { return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function validCsrf(mixed $actual,mixed $expected): bool {return is_string($actual)&&is_string($expected)&&hash_equals($expected,$actual);}
function checkCsrf(): void {if (!validCsrf($_POST['csrf']??null,$_SESSION['csrf']??null)) stop(403,'Invalid form token. Reload the page.');}
function method(array $allowed): string {
    $m=$_SERVER['REQUEST_METHOD']??'';
    if(!in_array($m,$allowed,true)){header('Allow: '.implode(', ',$allowed));stop(405,'Method not allowed.');} return $m;
}
function captchaFields(string $purpose): string {
    return '<label>Enter the image code<input name="captcha" maxlength="6" autocomplete="off" required></label><img class="captcha" src="captcha.php?p='.h($purpose).'" width="210" height="64" alt="CAPTCHA security challenge"><button type="button" class="secondary refresh-captcha">New image</button>';
}
function captchaValid(array &$session,string $purpose,string $answer,int $now): bool {
    $record=$session['captcha'][$purpose]??null; unset($session['captcha'][$purpose]);
    return is_array($record)&&isset($record['expires'],$record['hash'])&&$record['expires']>=$now
        &&preg_match('/\A[A-Z2-9]{6}\z/D',strtoupper($answer))===1
        &&hash_equals($record['hash'],hash('sha256',strtoupper($answer)));
}
function checkCaptcha(string $purpose): void {
    if(!captchaValid($_SESSION,$purpose,field($_POST,'captcha',6),time()))stop(422,'Incorrect or expired CAPTCHA. Reload the form.');
}
function usernameValid(string $name): bool {return preg_match('/\A[a-z0-9][a-z0-9._-]{2,31}\z/D',$name)===1;}
function passwordValid(string $password): bool {return strlen($password)>=14&&strlen($password)<=72&&!str_contains($password,"\0");}
function makePassword(string $password): string {
    if(!passwordValid($password))throw new InvalidArgumentException('Password length');
    return password_hash($password,defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_BCRYPT);
}
function audit(mysqli $db,?int $admin,string $event,string $detail=''): void {
    run($db,'INSERT INTO audit(admin_id,event,detail) VALUES(?,?,?)',[$admin,$event,$detail]);
}
function adminCurrent(mysqli $db): ?array {
    $id=$_SESSION['admin_id']??null; $now=time();
    if(!is_int($id)||$now-(int)($_SESSION['seen']??0)>1800||$now-(int)($_SESSION['login_at']??0)>28800)return null;
    $a=one($db,'SELECT id,username,role,session_version,active,totp_secret FROM admins WHERE id=?',[$id]);
    if(!$a||!(int)$a['active']||(int)$a['session_version']!==($_SESSION['version']??null))return null;
    $_SESSION['seen']=$now;return $a;
}
function requireAdmin(mysqli $db): array {
    $a=adminCurrent($db);
    if(!$a){unset($_SESSION['admin_id'],$_SESSION['version']);go('login.php');}return $a;
}
function owner(array $a): void {if($a['role']!=='owner')stop(403,'Owner permission is required.');}
function startAdmin(array $a): void {
    if(!session_regenerate_id(true))throw new RuntimeException('Session rotation failed');
    $_SESSION=['admin_id'=>(int)$a['id'],'version'=>(int)$a['session_version'],'seen'=>time(),'login_at'=>time(),'csrf'=>bin2hex(random_bytes(32))];
}
function verifyReauth(mysqli $db,array $c,array $a): void {
    $fresh=one($db,'SELECT * FROM admins WHERE id=? AND active=1',[(int)$a['id']]);
    if(!$fresh||(int)$fresh['session_version']!==(int)$a['session_version']||!password_verify(field($_POST,'current_password',72),$fresh['password_hash'])
        ||($fresh['totp_secret']!==null&&!useTotp($db,$c,$fresh,field($_POST,'current_otp',6))))stop(403,'Reauthentication failed.');
}
function reauthFields(array $a): string {
    return '<label>Current password<input type="password" name="current_password" required maxlength="72" autocomplete="current-password"></label>'
        .($a['totp_secret']===null?'':'<label>Authenticator code<input name="current_otp" inputmode="numeric" maxlength="6" required></label>');
}
function base32(string $bytes): string {
    $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$bits=0;$buffer=0;$out='';
    foreach(str_split($bytes) as $ch){$buffer=($buffer<<8)|ord($ch);$bits+=8;while($bits>=5){$bits-=5;$out.=$alphabet[($buffer>>$bits)&31];}$buffer&=(1<<$bits)-1;}
    if($bits)$out.=$alphabet[($buffer<<(5-$bits))&31];return $out;
}
function totpCode(string $secret,int $step): string {
    $mac=hash_hmac('sha1',pack('N2',intdiv($step,4294967296),$step%4294967296),$secret,true);
    $offset=ord($mac[19])&15;$n=unpack('N',substr($mac,$offset,4))[1]&0x7fffffff;
    return str_pad((string)($n%1000000),6,'0',STR_PAD_LEFT);
}
function matchTotp(string $secret,string $code,int $now): ?int {
    if(!preg_match('/\A[0-9]{6}\z/D',$code))return null;
    $step=intdiv($now,30);
    foreach([$step,$step-1,$step+1] as $i)if(hash_equals(totpCode($secret,$i),$code))return $i;
    return null;
}
function sealSecret(array $c,string $raw): string {
    $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $key=hash_hmac('sha256','totp-key',hex2bin($c['app_key']),true);
    return base64_encode($nonce.sodium_crypto_secretbox($raw,$nonce,$key));
}
function openSecret(array $c,string $cipher): string {
    $bin=base64_decode($cipher,true);
    if($bin===false||strlen($bin)<40)throw new RuntimeException('Invalid secret');
    $key=hash_hmac('sha256','totp-key',hex2bin($c['app_key']),true);
    $out=sodium_crypto_secretbox_open(substr($bin,24),substr($bin,0,24),$key);
    if($out===false)throw new RuntimeException('Cannot decrypt secret');return $out;
}
function useTotp(mysqli $db,array $c,array $a,string $code): bool {
    if($a['totp_secret']===null)return true;
    $step=matchTotp(openSecret($c,$a['totp_secret']),$code,time());
    return $step!==null&&run($db,'UPDATE admins SET totp_last=? WHERE id=? AND totp_last<? AND totp_secret=? AND session_version=? AND active=1',[$step,$a['id'],$step,$a['totp_secret'],$a['session_version']])===1;
}
function policy(mysqli $db,string $host): string {
    return one($db,'SELECT policy FROM domains WHERE host=?',[$host])['policy']??'none';
}
function destinationAllowed(mysqli $db,array $c,array $s,string $url): ?string {
    $host=urlHost($url); if($host===null||$host===strtolower((string)parse_url($c['base_url'],PHP_URL_HOST)))return null;
    $p=policy($db,$host);
    return $p==='block'||((int)$s['allowlist_only']&&$p!=='allow')?null:$host;
}
function expiryValid(string $v): bool {return in_array($v,['7','30','90'],true);}
function linkActive(array $link): bool {return $link['status']==='active'&&(int)$link['is_live']===1;}
function codeFromInput(string $input,string $base): string {
    if(str_starts_with($input,$base.'/'))$input=substr($input,strlen($base)+1);
    return codeValid($input)?$input:'';
}
function createShort(mysqli $db,array $c,array $s,string $url,string $alias,int $days): ?string {
    $host=destinationAllowed($db,$c,$s,$url);
    if(!$host||!in_array($days,[7,30,90],true)||($alias!==''&&!codeValid($alias)))return null;
    for($i=0;$i<5;$i++){
        $code=$alias!==''?$alias:newCode((int)$s['code_length']);
        if(!codeValid($code))continue;
        try{run($db,'INSERT INTO links(code,destination,host,expires_at) VALUES(?,?,?,UTC_TIMESTAMP()+INTERVAL ? DAY)',[$code,$url,$host,$days]);return $code;}
        catch(mysqli_sql_exception $e){if($e->getCode()!==1062)throw $e;if($alias!=='')return null;}
    }return null;
}
