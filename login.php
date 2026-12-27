<?php
declare(strict_types=1);
require __DIR__.'/functions.php';
try{
    [$c,$db,$s]=boot();$m=method(['GET','POST']);checkBlock($db,$c);sessionOpen($c);
    if(adminCurrent($db))go('admin.php');
    if($m==='POST'){
        throttle($db,$c,'login',(int)$s['login_limit'],900,100);checkCsrf();checkCaptcha('login');
        $name=strtolower(field($_POST,'username',32));$pass=field($_POST,'password',72);
        if(!consume($db,$c,'account-login',$name,8,900)){rateDenied($db,900);}
        $a=usernameValid($name)?one($db,'SELECT * FROM admins WHERE username=? AND active=1',[$name]):null;
        // Fixed dummy hash for unknown accounts; no default account/password.
        $dummy='$2y$12$RUmwOL/oPlTQOSHyvG61h.440SmvW7y/qYwiueCYiciz4zT4pBaES';
        $ok=password_verify($pass,$a['password_hash']??$dummy);
        if(!$a||!$ok||!useTotp($db,$c,$a,field($_POST,'otp',6))){
            audit($db,null,'login_failed');stop(401,'Invalid credentials or verification code.');
        }
        startAdmin($a);audit($db,(int)$a['id'],'login_success');go('admin.php');
    }
    startPage('Administrator login',$s['site_name']);
    echo '<section class="card narrow"><div class="eyebrow">ADMINISTRATION</div><h1>Sign in.</h1><form method="post" action="login.php">'.csrf().'<label>Username<input name="username" maxlength="32" required autocomplete="username"></label><label>Password<input name="password" type="password" required maxlength="72" autocomplete="current-password"></label><label>Authenticator code (if enabled)<input name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code"></label>'.captchaFields('login').'<button>Sign in</button></form></section>';endPage();
}catch(Throwable $e){failSafe($e);}
