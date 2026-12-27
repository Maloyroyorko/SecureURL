<?php
declare(strict_types=1);
require __DIR__.'/functions.php';
try{
    [$c,$db,$s]=boot();$m=method(['GET','POST']);checkBlock($db,$c);sessionOpen($c);
    if($m==='POST'){
        throttle($db,$c,'report',(int)$s['report_limit'],3600,300);checkCsrf();checkCaptcha('report');
        $code=codeFromInput(trim(field($_POST,'link',256)),$c['base_url']);$kind=field($_POST,'kind',12);$reason=trim(field($_POST,'reason',500));
        if($code===''||!in_array($kind,['deletion','abuse'],true)||strlen($reason)<5||preg_match('//u',$reason)!==1)stop(422,'Enter a valid short link, request type and reason.');
        $link=one($db,"SELECT id FROM links WHERE code=? AND status<>'deleted'",[$code]);if(!$link)stop(404,'Link not found.');
        run($db,'INSERT INTO reports(link_id,kind,reason) VALUES(?,?,?)',[$link['id'],$kind,$reason]);
        $_SESSION['report_done']=true;go('report.php');
    }
    $done=!empty($_SESSION['report_done']);unset($_SESSION['report_done']);
    $code=field($_GET,'c',32);
    startPage('Report a link',$s['site_name']);
    echo '<section class="hero small"><h1>Report a link.</h1><p>Anonymous reports are reviewed by an administrator. A request does not delete a link automatically.</p></section><section class="card">';
    if($done)echo '<p class="success" role="status">Request submitted for review.</p>';
    echo '<form method="post" action="report.php">'.csrf().'<label>Short link or code<input name="link" maxlength="256" value="'.h(codeValid($code)?$code:'').'" required></label><label>Request type<select name="kind"><option value="deletion">Request deletion</option><option value="abuse">Report abuse or phishing</option></select></label><label>Reason<textarea name="reason" maxlength="500" minlength="5" required placeholder="Do not include confidential information."></textarea></label>'.captchaFields('report').'<button>Submit request</button></form></section>';endPage();
}catch(Throwable $e){failSafe($e);}
