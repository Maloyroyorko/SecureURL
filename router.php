<?php
declare(strict_types=1);
// Only for the local PHP development server. Never deploy this file.
if(PHP_SAPI!=='cli-server'||!in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)){http_response_code(403);exit;}
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
$allowed=['/index.php','/admin.php','/login.php','/logout.php','/report.php','/redirect.php','/captcha.php','/install.php','/style.css','/qrcode.js','/script.js'];
if(in_array($path,$allowed,true))return false;
if($path==='/'){require __DIR__.'/index.php';return true;}
if(is_string($path)&&preg_match('~\A/([a-z0-9][a-z0-9_-]{3,30}[a-z0-9])\z/D',$path,$m)){$_GET['c']=$m[1];require __DIR__.'/redirect.php';return true;}
http_response_code(404);echo 'Not found';return true;
