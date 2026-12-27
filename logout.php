<?php
declare(strict_types=1);
require __DIR__.'/functions.php';
try{
    [$c,$db,$s]=boot();method(['POST']);sessionOpen($c);checkCsrf();$a=adminCurrent($db);
    if($a)audit($db,(int)$a['id'],'logout');
    $_SESSION=[];$cookie=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$cookie['path'],'domain'=>$cookie['domain'],'secure'=>$cookie['secure'],'httponly'=>true,'samesite'=>'Strict']);
    session_destroy();go('login.php');
}catch(Throwable $e){failSafe($e);}
