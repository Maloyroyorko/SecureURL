<?php
declare(strict_types=1);
require __DIR__.'/functions.php';
try{
    [$c,$db,$s]=boot(false);method(['GET']);checkBlock($db,$c);
    $p=field($_GET,'p',12);
    if(!in_array($p,['create','report','login','install'],true)||(!$s['installed']&&$p!=='install')||($s['installed']&&$p==='install'))stop(404,'Unavailable.');
    throttle($db,$c,'captcha',60,3600,6000);sessionOpen($c);
    $alphabet='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';$answer='';
    for($i=0;$i<6;$i++)$answer.=$alphabet[random_int(0,strlen($alphabet)-1)];
    $_SESSION['captcha'][$p]=['expires'=>time()+180,'hash'=>hash('sha256',$answer)];
    session_write_close();
    $im=imagecreatetruecolor(210,64);$bg=imagecolorallocate($im,240,245,246);
    imagefill($im,0,0,$bg);
    for($i=0;$i<18;$i++){ $color=imagecolorallocate($im,random_int(100,190),random_int(130,200),random_int(130,200));imageline($im,random_int(0,209),random_int(0,63),random_int(0,209),random_int(0,63),$color);}
    $ink=imagecolorallocate($im,15,38,40);
    for($i=0;$i<6;$i++){imagestring($im,5,12+$i*32,random_int(15,36),$answer[$i],$ink);}
    header('Content-Type: image/png');imagepng($im);imagedestroy($im);
}catch(Throwable $e){failSafe($e);}
