<?php
declare(strict_types=1);
require __DIR__.'/functions.php';
try{
    [$c,$db,$s]=boot();$m=method(['GET','POST']);checkBlock($db,$c);sessionOpen($c);
    if($m==='POST'){
        if(!(int)$s['public_enabled'])stop(403,'Public creation is temporarily disabled.');
        throttle($db,$c,'create',(int)$s['create_limit'],3600,300);checkCsrf();checkCaptcha('create');
        $url=field($_POST,'url');$alias=field($_POST,'alias',32);$days=field($_POST,'days',2);
        if(!expiryValid($days)||($alias===''&&isset($_POST['alias'])&&$_POST['alias']!=='')||!destinationAllowed($db,$c,$s,$url))stop(422,'Choose an allowed HTTP(S) destination, valid alias and expiration.');
        $code=createShort($db,$c,$s,$url,$alias,(int)$days);
        if(!$code)stop(409,'That alias is unavailable or invalid. Choose another.');
        $_SESSION['created']=$code;go('index.php');
    }
    $code=$_SESSION['created']??null;unset($_SESSION['created']);
    startPage('Shorten a link',$s['site_name']);
    echo '<section class="hero"><div class="eyebrow">LINK SHORTENING</div><h1>Make every link<br>short and simple.</h1><p>Create a shareable link without an account. Your destination stays visible to visitors before they continue.</p></section>';
    if(codeValid($code)){
        $short=$c['base_url'].'/'.$code;
        echo '<section class="card result"><h2>Your short link is ready</h2><label>Short URL<input id="short-url" readonly value="'.h($short).'"></label><div class="actions"><button type="button" id="copy">Copy URL</button><a class="button secondary" href="'.h($short).'">Open</a></div><p id="copy-status" role="status"></p><canvas id="qr" width="240" height="240" aria-label="QR code"></canvas><button type="button" id="qr-download" class="secondary">Download QR code</button><p class="muted">Keep the link to submit a deletion request later.</p></section>';
    }
    if((int)$s['public_enabled']){
        echo '<section class="card"><h2>Shorten a URL</h2><form method="post" action="index.php">'.csrf().'<label>Destination URL<input type="url" name="url" maxlength="2048" placeholder="https://example.com/long-link" required></label><div class="two"><label>Custom alias (optional)<input name="alias" maxlength="32" pattern="[a-z0-9][a-z0-9_\-]{3,30}[a-z0-9]" placeholder="my-project"></label><label>Expiration<select name="days">';
        foreach([7,30,90] as $d)echo '<option value="'.$d.'"'.((int)$s['default_days']===$d?' selected':'').'>'.$d.' days</option>';
        echo '</select></label></div>'.captchaFields('create').'<button>Shorten URL ↗</button></form><p class="muted">No sign-up. Do not shorten confidential links or use this service for harmful content.</p></section>';
    }else echo '<section class="card"><p>Public link creation is currently paused.</p></section>';
    echo '<section class="card compact"><h2>Need a link removed?</h2><p>Submit a deletion request or report harmful content for moderator review.</p><a href="report.php">Report or request deletion</a></section>';endPage();
}catch(Throwable $e){failSafe($e);}
