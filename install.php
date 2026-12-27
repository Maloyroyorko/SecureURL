<?php
declare(strict_types=1);
require __DIR__.'/functions.php';
try{
    [$c,$db,$s]=boot(false);$m=method(['GET','POST']);
    if((int)$s['installed']||!preg_match('/\A[a-f0-9]{64}\z/D',$c['setup_hash']))stop(404,'Installation is disabled.');
    checkBlock($db,$c);sessionOpen($c);
    if($m==='POST'){
        throttle($db,$c,'install',5,3600,20);checkCsrf();checkCaptcha('install');
        $token=field($_POST,'setup_token',128);$name=strtolower(field($_POST,'username',32));$pass=field($_POST,'password',72);
        if(!hash_equals($c['setup_hash'],hash('sha256',$token))||!usernameValid($name)||!passwordValid($pass)||$pass!==field($_POST,'confirm',72))stop(422,'Invalid setup details.');
        $hash=makePassword($pass);$db->begin_transaction();
        try{
            $locked=one($db,'SELECT installed FROM settings WHERE id=1 FOR UPDATE');
            if((int)$locked['installed']||one($db,'SELECT id FROM admins LIMIT 1')){$db->rollback();stop(409,'Installation is already complete or contains existing administrators.');}
            run($db,"INSERT INTO admins(username,password_hash,role) VALUES(?,?,'owner')",[$name,$hash]);
            $id=$db->insert_id;run($db,'UPDATE settings SET installed=1 WHERE id=1');audit($db,(int)$id,'installed');$db->commit();
        }catch(Throwable $e){$db->rollback();throw $e;}
        $_SESSION=[];session_regenerate_id(true);go('login.php');
    }
    startPage('Install SecureURL');echo '<section class="card narrow"><h1>First-time setup</h1><p>Import the schema and supply the private one-time setup token. There are no default credentials.</p><form method="post" action="install.php">'.csrf().'<label>Setup token<input type="password" name="setup_token" required maxlength="128" autocomplete="off"></label><label>Owner username<input name="username" maxlength="32" required autocomplete="username"></label><label>Password (14–72 bytes)<input type="password" name="password" minlength="14" maxlength="72" required autocomplete="new-password"></label><label>Confirm password<input type="password" name="confirm" required maxlength="72" autocomplete="new-password"></label>'.captchaFields('install').'<button>Install securely</button></form></section>';endPage();
}catch(Throwable $e){failSafe($e);}
