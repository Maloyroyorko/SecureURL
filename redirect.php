<?php
declare(strict_types=1);
require __DIR__.'/functions.php';
try{
    [$c,$db,$s]=boot();method(['GET','HEAD']);checkBlock($db,$c);
    throttle($db,$c,'opens',300,3600,20000);
    $code=field($_GET,'c',32);
    if(!codeValid($code))stop(404,'Link not found.');
    $link=one($db,'SELECT *, expires_at>UTC_TIMESTAMP() AS is_live FROM links WHERE code=?',[$code]);
    if(!$link||!linkActive($link))stop(404,'Link unavailable or expired.');
    $host=destinationAllowed($db,$c,$s,$link['destination']);
    if($host===null||$host!==$link['host'])stop(404,'Link unavailable.');
    // Count successful GET opens, not individual people. No visitor identifiers stored in analytics.
    if($_SERVER['REQUEST_METHOD']==='GET'){
        $db->begin_transaction();
        try{
            $changed=run($db,"UPDATE links SET opens=opens+1 WHERE id=? AND status='active' AND expires_at>UTC_TIMESTAMP() AND destination=?",[$link['id'],$link['destination']]);
            if($changed!==1){$db->rollback();stop(404,'Link unavailable.');}
            run($db,'INSERT INTO daily_opens(day,opens) VALUES(UTC_DATE(),1) ON DUPLICATE KEY UPDATE opens=opens+1');$db->commit();
        }catch(Throwable $e){$db->rollback();throw $e;}
    }
    // Automatic navigation is restricted to explicitly trusted HTTPS hosts.
    if((int)$s['direct_enabled']&&policy($db,$host)==='allow'&&str_starts_with(strtolower($link['destination']),'https://')){
        header('Location: '.$link['destination'],true,302);exit;
    }
    startPage('Destination preview',$s['site_name']);
    echo '<section class="card preview"><div class="eyebrow">DESTINATION PREVIEW</div><h1>Review before leaving.</h1><p>This short link points to an external website. The service has not checked its content or safety.</p><label>Destination host</label><strong class="host">'.h($host).'</strong><div class="destination">'.h($link['destination']).'</div>';
    if(str_starts_with(strtolower($link['destination']),'http://'))echo '<p class="notice">Warning: the destination uses unencrypted HTTP.</p>';
    echo '<p class="muted">'.h((int)$link['opens']+($_SERVER['REQUEST_METHOD']==='GET'?1:0)).' recorded opens · expires '.h($link['expires_at']).' UTC</p><a class="button" rel="noopener noreferrer nofollow" href="'.h($link['destination']).'">Continue to destination ↗</a><p><a href="report.php?c='.h($code).'">Report or request deletion</a></p></section>';endPage();
}catch(Throwable $e){failSafe($e);}
