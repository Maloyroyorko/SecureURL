<?php
declare(strict_types=1);
require __DIR__.'/functions.php';

function postForm(string $action,string $extra=''): string{return '<form method="post" action="admin.php">'.csrf().'<input type="hidden" name="action" value="'.h($action).'">'.$extra;}
function flash(string $text,string $tab='overview'): never {$_SESSION['flash']=$text;go('admin.php?tab='.$tab);}
function intField(string $key,int $min=1,int $max=2147483647): int {
    $v=field($_POST,$key,20);if(!ctype_digit($v)||(int)$v<$min||(int)$v>$max)stop(422,'Invalid numeric value.');return (int)$v;
}
function numberControl(string $name,string $title,int $value,int $min,int $max): string {
    return '<label>'.h($title).'<input type="number" name="'.h($name).'" min="'.$min.'" max="'.$max.'" value="'.$value.'" required></label>';
}
function choice(string $name,string $title,int $value): string {
    return '<label>'.h($title).'<select name="'.h($name).'"><option value="0"'.($value===0?' selected':'').'>Off</option><option value="1"'.($value===1?' selected':'').'>On</option></select></label>';
}
function rowId(string $name,int $id): string{return '<input type="hidden" name="'.h($name).'" value="'.$id.'">';}
function neutralCell(string $text): string {return preg_match('/\A[\s\x00-\x1f]*[=+@-]/',$text)?"'".$text:$text;}
function mutateLink(mysqli $db,int $id,string $action): void {
    if($action==='delete')run($db,"UPDATE links SET status='deleted',destination='',host='' WHERE id=? AND status<>'deleted'",[$id]);
    elseif($action==='disable')run($db,"UPDATE links SET status='disabled' WHERE id=? AND status='active'",[$id]);
    elseif($action==='enable')run($db,"UPDATE links SET status='active' WHERE id=? AND status='disabled' AND expires_at>UTC_TIMESTAMP()",[$id]);
    else stop(400,'Unknown operation.');
}
function reauth(mysqli $db,array $c,array $a): void {
    throttle($db,$c,'reauth',10,900,100);verifyReauth($db,$c,$a);
}

try{
    [$c,$db,$s]=boot();$m=method(['GET','POST']);checkBlock($db,$c);sessionOpen($c);$a=requireAdmin($db);$uid=(int)$a['id'];$isOwner=$a['role']==='owner';
    if($m==='POST'){
        checkCsrf();throttle($db,$c,'admin-write',120,3600,1000);
        $action=field($_POST,'action',32);
        if(in_array($action,['enable','disable','delete'],true)){
            $id=intField('id');if($action==='delete'){owner($a);reauth($db,$c,$a);}
            $db->begin_transaction();
            try{mutateLink($db,$id,$action);audit($db,$uid,'link_'.$action,(string)$id);$db->commit();}catch(Throwable $e){$db->rollback();throw $e;}
            flash('Link operation recorded.','links');
        }
        if($action==='bulk'){
            $op=field($_POST,'mode',10);$ids=$_POST['ids']??null;
            if(!is_array($ids)||count($ids)<1||count($ids)>50||!in_array($op,['enable','disable','delete'],true))stop(422,'Select up to 50 links and an action.');
            $checked=[];foreach($ids as $id){if(!is_string($id)||!ctype_digit($id)||strlen($id)>10||(int)$id<1)stop(422,'Invalid selection.');$checked[(int)$id]=(int)$id;}
            if($op==='delete'){owner($a);reauth($db,$c,$a);}
            $db->begin_transaction();try{foreach($checked as $id){mutateLink($db,$id,$op);audit($db,$uid,'link_'.$op,(string)$id);}$db->commit();}catch(Throwable $e){$db->rollback();throw $e;}
            flash('Bulk operation recorded.','links');
        }
        if($action==='edit'){
            owner($a);reauth($db,$c,$a);$id=intField('id');$url=field($_POST,'url');
            $host=destinationAllowed($db,$c,$s,$url);if(!$host)stop(422,'Destination is not permitted.');
            $db->begin_transaction();try{
                run($db,"UPDATE links SET destination=?,host=?,status='disabled' WHERE id=? AND status<>'deleted'",[$url,$host,$id]);audit($db,$uid,'link_edit',(string)$id);$db->commit();
            }catch(Throwable $e){$db->rollback();throw $e;}
            flash('Destination updated; link disabled for review. Re-enable it explicitly.','links');
        }
        if($action==='review'){
            $id=intField('id');$decision=field($_POST,'decision',10);
            if(!in_array($decision,['approve','reject'],true))stop(422,'Invalid decision.');
            $db->begin_transaction();try{
                $r=one($db,"SELECT * FROM reports WHERE id=? AND status='pending' FOR UPDATE",[$id]);
                if(!$r){$db->rollback();stop(409,'Request already reviewed or unavailable.');}
                // Approval disables the link; permanent removal requires a separately reauthenticated owner action.
                if($decision==='approve')mutateLink($db,(int)$r['link_id'],'disable');
                run($db,'UPDATE reports SET status=?,reviewed_at=UTC_TIMESTAMP() WHERE id=?',[$decision==='approve'?'approved':'rejected',$id]);
                audit($db,$uid,'report_'.$decision,(string)$id);$db->commit();
            }catch(Throwable $e){$db->rollback();throw $e;}
            flash('Request reviewed. Approved links are disabled.','reports');
        }
        if($action==='settings'){
            owner($a);reauth($db,$c,$a);$site=trim(field($_POST,'site_name',80));$days=field($_POST,'default_days',2);
            if($site===''||preg_match('//u',$site)!==1||!expiryValid($days))stop(422,'Invalid settings.');
            $args=[$site,intField('public_enabled',0,1),intField('create_limit',1,30),intField('report_limit',1,30),intField('login_limit',1,15),(int)$days,intField('allowlist_only',0,1),intField('direct_enabled',0,1),intField('code_length',8,24)];
            run($db,'UPDATE settings SET site_name=?,public_enabled=?,create_limit=?,report_limit=?,login_limit=?,default_days=?,allowlist_only=?,direct_enabled=?,code_length=? WHERE id=1',$args);
            audit($db,$uid,'settings_updated');flash('Settings saved.','settings');
        }
        if($action==='domain'){
            owner($a);reauth($db,$c,$a);$host=strtolower(trim(field($_POST,'host',253)));$p=field($_POST,'policy',8);
            if(!hostValid($host)||!in_array($p,['allow','block','remove'],true))stop(422,'Use an exact DNS hostname.');
            if($p==='remove')run($db,'DELETE FROM domains WHERE host=?',[$host]);
            else run($db,'INSERT INTO domains(host,policy) VALUES(?,?) ON DUPLICATE KEY UPDATE policy=VALUES(policy)',[$host,$p]);
            audit($db,$uid,'domain_policy',$p);flash('Domain policy saved.','settings');
        }
        if($action==='block'){
            owner($a);reauth($db,$c,$a);$ip=trim(field($_POST,'ip',45));$days=intField('days',0,365);
            if(!filter_var($ip,FILTER_VALIDATE_IP))stop(422,'Invalid IP address.');
            $key=ipDigest($c,$ip);if(hash_equals(visitor($c),$key))stop(422,'You cannot block your current address.');
            run($db,'INSERT INTO blocked_ips(ip_key,expires_at) VALUES(?,IF(?=0,NULL,UTC_TIMESTAMP()+INTERVAL ? DAY)) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at)',[$key,$days,$days]);
            audit($db,$uid,'ip_blocked');flash('Address blocked.','settings');
        }
        if($action==='unblock'){
            owner($a);reauth($db,$c,$a);$key=field($_POST,'key',64);
            if(!preg_match('/\A[a-f0-9]{64}\z/D',$key))stop(422,'Invalid block entry.');
            run($db,'DELETE FROM blocked_ips WHERE ip_key=?',[hex2bin($key)]);audit($db,$uid,'ip_unblocked');flash('Address unblocked.','settings');
        }
        if($action==='add_admin'){
            owner($a);reauth($db,$c,$a);$name=strtolower(field($_POST,'username',32));$pass=field($_POST,'password',72);
            if(!usernameValid($name)||!passwordValid($pass))stop(422,'Invalid username or password.');
            try{run($db,"INSERT INTO admins(username,password_hash,role) VALUES(?,?,'moderator')",[$name,makePassword($pass)]);}
            catch(mysqli_sql_exception $e){if($e->getCode()===1062)stop(409,'Username unavailable.');throw $e;}
            audit($db,$uid,'moderator_added',$name);flash('Moderator created.','accounts');
        }
        if($action==='remove_admin'){
            owner($a);reauth($db,$c,$a);$id=intField('id');
            run($db,"UPDATE admins SET active=0,session_version=session_version+1,totp_secret=NULL WHERE id=? AND role='moderator' AND active=1",[$id]);
            audit($db,$uid,'moderator_removed',(string)$id);flash('Moderator access revoked.','accounts');
        }
        if($action==='password'){
            reauth($db,$c,$a);$pass=field($_POST,'password',72);
            if(!passwordValid($pass)||$pass!==field($_POST,'confirm',72))stop(422,'Password requirements or confirmation failed.');
            run($db,'UPDATE admins SET password_hash=?,session_version=session_version+1 WHERE id=? AND session_version=? AND active=1',[makePassword($pass),$uid,$a['session_version']]);
            audit($db,$uid,'password_changed');$_SESSION=[];session_regenerate_id(true);go('login.php');
        }
        if($action==='totp_begin'){
            if($a['totp_secret']!==null||!extension_loaded('sodium'))stop(422,'Authenticator enrollment unavailable.');
            reauth($db,$c,$a);$_SESSION['totp_pending']=['secret'=>bin2hex(random_bytes(20)),'expires'=>time()+300];flash('Enter the displayed key in your authenticator.','accounts');
        }
        if($action==='totp_finish'){
            if($a['totp_secret']!==null||!extension_loaded('sodium'))stop(422,'Already enrolled or unavailable.');
            reauth($db,$c,$a);$pending=$_SESSION['totp_pending']??null;
            if(!is_array($pending)||$pending['expires']<time())stop(422,'Enrollment expired.');
            $raw=hex2bin($pending['secret']);$step=matchTotp($raw,field($_POST,'new_otp',6),time());
            if($step===null)stop(422,'Invalid authenticator code.');
            $changed=run($db,'UPDATE admins SET totp_secret=?,totp_last=?,session_version=session_version+1 WHERE id=? AND totp_secret IS NULL AND session_version=? AND active=1',[sealSecret($c,$raw),$step,$uid,$a['session_version']]);
            if($changed!==1)stop(409,'Enrollment state changed.');audit($db,$uid,'totp_enabled');$_SESSION=[];session_regenerate_id(true);go('login.php');
        }
        if($action==='totp_disable'){
            if($a['totp_secret']===null)stop(422,'Authenticator is not enabled.');reauth($db,$c,$a);
            run($db,'UPDATE admins SET totp_secret=NULL,totp_last=-1,session_version=session_version+1 WHERE id=? AND session_version=? AND active=1',[$uid,$a['session_version']]);
            audit($db,$uid,'totp_disabled');$_SESSION=[];session_regenerate_id(true);go('login.php');
        }
        if($action==='cleanup'){
            owner($a);reauth($db,$c,$a);
            $db->begin_transaction();try{
                run($db,"UPDATE links SET status='deleted',destination='',host='' WHERE expires_at<=UTC_TIMESTAMP() AND status<>'deleted'");
                run($db,'DELETE FROM limits WHERE expires_at<UTC_TIMESTAMP()');run($db,'DELETE FROM blocked_ips WHERE expires_at<=UTC_TIMESTAMP()');
                run($db,'DELETE FROM audit WHERE occurred_at<UTC_TIMESTAMP()-INTERVAL 90 DAY');
                run($db,"DELETE FROM reports WHERE status<>'pending' AND reviewed_at<UTC_TIMESTAMP()-INTERVAL 90 DAY");
                run($db,'DELETE FROM daily_opens WHERE day<UTC_DATE()-INTERVAL 365 DAY');run($db,'DELETE FROM security_daily WHERE day<UTC_DATE()-INTERVAL 90 DAY');
                audit($db,$uid,'maintenance');$db->commit();
            }catch(Throwable $e){$db->rollback();throw $e;}
            flash('Expired records and old logs cleaned; aliases remain reserved.','settings');
        }
        if($action==='export'){
            owner($a);reauth($db,$c,$a);audit($db,$uid,'csv_export');
            $rows=allRows($db,"SELECT code,destination,status,opens,created_at,expires_at FROM links WHERE status<>'deleted' ORDER BY id DESC LIMIT 10000");
            header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="secureurl-links.csv"');
            $out=fopen('php://output','wb');fputcsv($out,['code','destination','status','opens','created_at_utc','expires_at_utc'],',','"','');
            foreach($rows as $r)fputcsv($out,array_map(fn($v)=>neutralCell((string)$v),array_values($r)),',','"','');
            fclose($out);exit;
        }
        stop(400,'Unknown action.');
    }

    $tab=field($_GET,'tab',20);if(!in_array($tab,['overview','links','reports','analytics','settings','accounts','audit'],true))$tab='overview';
    if(in_array($tab,['settings','audit'],true))owner($a);
    $message=$_SESSION['flash']??'';unset($_SESSION['flash']);
    $page=max(1,min(2000,(int)field($_GET,'page',6)));$offset=($page-1)*50;
    startPage('Admin dashboard',$s['site_name'],true);
    echo '<section class="admin-head"><div><div class="eyebrow">ADMIN CONSOLE</div><h1>Dashboard</h1><p>Signed in as '.h($a['username']).' · '.h($a['role']).'</p></div><form method="post" action="logout.php">'.csrf().'<button class="secondary">Sign out</button></form></section><nav class="tabs">';
    foreach(['overview'=>'Overview','links'=>'Links','reports'=>'Requests','analytics'=>'Analytics','settings'=>'Security & settings','accounts'=>'Accounts','audit'=>'Audit log'] as $key=>$label){
        if(!$isOwner&&in_array($key,['settings','audit'],true))continue;
        echo '<a class="'.($tab===$key?'selected':'').'" href="admin.php?tab='.$key.'">'.h($label).'</a>';
    }echo '</nav>';
    if($message!=='')echo '<p class="success" role="status">'.h($message).'</p>';
    if($tab==='overview'){
        $stats=one($db,"SELECT COUNT(*) AS total,COALESCE(SUM(status='active' AND expires_at>UTC_TIMESTAMP()),0) AS active,COALESCE(SUM(opens),0) AS opens,COALESCE(SUM(status<>'deleted' AND expires_at<=UTC_TIMESTAMP()),0) AS expired FROM links");
        $reports=one($db,"SELECT COUNT(*) AS n FROM reports WHERE status='pending'");
        $blocks=one($db,'SELECT COUNT(*) AS n FROM blocked_ips WHERE expires_at IS NULL OR expires_at>UTC_TIMESTAMP()');
        $sec=one($db,'SELECT rate_denied,ip_denied FROM security_daily WHERE day=UTC_DATE()')??['rate_denied'=>0,'ip_denied'=>0];
        echo '<div class="metrics">';
        foreach(['Total codes'=>$stats['total'],'Active links'=>$stats['active'],'Recorded opens'=>$stats['opens'],'Expired links'=>$stats['expired'],'Pending requests'=>$reports['n'],'Blocked addresses'=>$blocks['n'],'Rate denied today'=>$sec['rate_denied'],'IP denied today'=>$sec['ip_denied']] as $label=>$value)echo '<section class="metric"><span>'.h($label).'</span><strong>'.h($value).'</strong></section>';
        echo '</div><section class="card"><h2>Recent links</h2><div class="scroll"><table><thead><tr><th>Code</th><th>Host</th><th>Status</th><th>Opens</th></tr></thead><tbody>';
        foreach(allRows($db,'SELECT code,host,status,opens FROM links ORDER BY id DESC LIMIT 8') as $r)echo '<tr><td>'.h($r['code']).'</td><td>'.h($r['host']).'</td><td>'.h($r['status']).'</td><td>'.h($r['opens']).'</td></tr>';
        echo '</tbody></table></div><a href="admin.php?tab=links">Manage links</a></section>';
    }
    if($tab==='links'){
        $q=field($_GET,'q',80);$status=field($_GET,'status',12);
        if(!in_array($status,['active','disabled','deleted'],true))$status='';
        $rows=allRows($db,"SELECT id,code,destination,host,status,opens,expires_at FROM links WHERE (?='' OR code LIKE CONCAT(?,'%') OR host LIKE CONCAT(?,'%')) AND (?='' OR status=?) ORDER BY id DESC LIMIT 50 OFFSET ?",[$q,$q,$q,$status,$status,$offset]);
        echo '<section class="card"><h2>Manage links</h2><form method="get" action="admin.php" class="two"><input type="hidden" name="tab" value="links"><label>Search code or host<input name="q" maxlength="80" value="'.h($q).'"></label><label>Status<select name="status">';
        foreach([''=>'All','active'=>'Active','disabled'=>'Disabled','deleted'=>'Deleted'] as $k=>$v)echo '<option value="'.h($k).'"'.($status===$k?' selected':'').'>'.h($v).'</option>';
        echo '</select></label><button>Search</button></form><div class="scroll">'.postForm('bulk').'<table><thead><tr><th>Select</th><th>Code / destination</th><th>Status</th><th>Opens</th><th>Expires UTC</th></tr></thead><tbody>';
        foreach($rows as $r)echo '<tr><td><input aria-label="Select '.h($r['code']).'" type="checkbox" name="ids[]" value="'.h($r['id']).'"'.($r['status']==='deleted'?' disabled':'').'></td><td><strong>'.h($r['code']).'</strong><div class="muted break">'.h($r['destination']).'</div></td><td>'.h($r['status']).'</td><td>'.h($r['opens']).'</td><td>'.h($r['expires_at']).'</td></tr>';
        echo '</tbody></table><label>Bulk action<select name="mode"><option value="disable">Disable</option><option value="enable">Enable unexpired</option>'.($isOwner?'<option value="delete">Permanently erase destinations</option>':'').'</select></label>'.($isOwner?'<details><summary>Reauthenticate for permanent deletion</summary>'.str_replace(' required','',reauthFields($a)).'</details>':'').'<button>Apply to selected</button></form></div><div class="actions"><a href="admin.php?tab=links&amp;q='.rawurlencode($q).'&amp;status='.h($status).'&amp;page='.max(1,$page-1).'">Previous</a><span>Page '.h($page).'</span><a href="admin.php?tab=links&amp;q='.rawurlencode($q).'&amp;status='.h($status).'&amp;page='.min(2000,$page+1).'">Next</a></div></section>';
        if($isOwner){
            echo '<section class="card"><h2>Edit destination</h2><p class="muted">Editing disables the link until a moderator enables it again.</p>'.postForm('edit').'<label>Link ID<select name="id" required>';
            foreach($rows as $r)if($r['status']!=='deleted')echo '<option value="'.h($r['id']).'">'.h($r['code']).'</option>';
            echo '</select></label><label>New destination<input type="url" name="url" maxlength="2048" required></label>'.reauthFields($a).'<button>Save destination</button></form></section><section class="card"><h2>Export links</h2><p>Latest 10,000 non-deleted links. Keep exports private.</p>'.postForm('export').reauthFields($a).'<button>Download CSV</button></form></section>';
        }
    }
    if($tab==='reports'){
        echo '<section class="card"><h2>Deletion requests and abuse reports</h2><p>Approve to disable a link, or reject a request. The owner can later permanently erase a destination.</p><div class="scroll"><table><thead><tr><th>Request</th><th>Reason</th><th>Status</th><th>Review</th></tr></thead><tbody>';
        foreach(allRows($db,'SELECT r.*,l.code FROM reports r JOIN links l ON l.id=r.link_id ORDER BY (r.status=\'pending\') DESC,r.id DESC LIMIT 50 OFFSET ?',[$offset]) as $r){
            echo '<tr><td><strong>'.h($r['code']).'</strong><div>'.h($r['kind']).'</div><small>'.h($r['created_at']).'</small></td><td class="break">'.h($r['reason']).'</td><td>'.h($r['status']).'</td><td>';
            if($r['status']==='pending')echo postForm('review',rowId('id',(int)$r['id'])).'<button name="decision" value="approve">Approve</button><button class="secondary" name="decision" value="reject">Reject</button></form>';
            echo '</td></tr>';
        }echo '</tbody></table></div><div class="actions"><a href="admin.php?tab=reports&amp;page='.max(1,$page-1).'">Previous</a><span>Page '.h($page).'</span><a href="admin.php?tab=reports&amp;page='.min(2000,$page+1).'">Next</a></div></section>';
    }
    if($tab==='analytics'){
        $rows=allRows($db,'SELECT day,opens FROM daily_opens WHERE day>=UTC_DATE()-INTERVAL 29 DAY ORDER BY day');
        $max=max([1,...array_map(fn($r)=>(int)$r['opens'],$rows)]);
        echo '<section class="card"><h2>Last 30 days · recorded opens</h2><p class="muted">An open is a successful GET request, not necessarily a person or a destination click. Dates are UTC.</p>';
        foreach($rows as $r)echo '<div class="bar"><span>'.h($r['day']).'</span><meter min="0" max="'.h($max).'" value="'.h($r['opens']).'"></meter><strong>'.h($r['opens']).'</strong></div>';
        if(!$rows)echo '<p>No traffic yet.</p>';
        echo '</section><section class="card"><h2>Popular links</h2><div class="scroll"><table><tr><th>Code</th><th>Opens</th></tr>';
        foreach(allRows($db,"SELECT code,opens FROM links WHERE status<>'deleted' ORDER BY opens DESC,id DESC LIMIT 20") as $r)echo '<tr><td>'.h($r['code']).'</td><td>'.h($r['opens']).'</td></tr>';
        echo '</table></div></section>';
    }
    if($tab==='settings'){
        echo '<section class="card"><h2>Site and security settings</h2>'.postForm('settings').'<label>Site name<input name="site_name" maxlength="80" value="'.h($s['site_name']).'" required></label><div class="two">'
            .choice('public_enabled','Public shortening',(int)$s['public_enabled']).choice('allowlist_only','Require trusted domains',(int)$s['allowlist_only']).choice('direct_enabled','Direct redirects (trusted HTTPS only)',(int)$s['direct_enabled'])
            .numberControl('create_limit','Creates per IP / hour',(int)$s['create_limit'],1,30).numberControl('report_limit','Reports per IP / hour',(int)$s['report_limit'],1,30)
            .numberControl('login_limit','Login attempts per IP / 15 minutes',(int)$s['login_limit'],1,15).numberControl('code_length','Random code length',(int)$s['code_length'],8,24).'<label>Default expiry<select name="default_days">';
        foreach([7,30,90] as $d)echo '<option value="'.$d.'"'.((int)$s['default_days']===$d?' selected':'').'>'.$d.' days</option>';
        echo '</select></label></div><p class="muted">CAPTCHA and global ceilings remain mandatory. Automatic redirects never apply to untrusted domains.</p>'.reauthFields($a).'<button>Save settings</button></form></section>';
        echo '<section class="card"><h2>Domain policies</h2><p>Exact hostnames only; a rule for example.com does not cover its subdomains. Blocking affects existing links too.</p>'.postForm('domain').'<label>Hostname<input name="host" maxlength="253" required placeholder="example.com"></label><label>Policy<select name="policy"><option value="block">Block</option><option value="allow">Allow after review</option><option value="remove">Remove policy</option></select></label>'.reauthFields($a).'<button>Save policy</button></form><div class="scroll"><table><tr><th>Host</th><th>Policy</th></tr>';
        foreach(allRows($db,'SELECT host,policy FROM domains ORDER BY host LIMIT 200') as $r)echo '<tr><td>'.h($r['host']).'</td><td>'.h($r['policy']).'</td></tr>';
        echo '</table></div></section><section class="card"><h2>IP management</h2>'.postForm('block').'<label>IPv4 or IPv6 address<input name="ip" maxlength="45" required></label>'.numberControl('days','Block duration (0 = indefinite)',1,0,365).reauthFields($a).'<button>Block IP</button></form><p class="muted">Only keyed IP digests are stored. To remove a block, select its fingerprint.</p><div class="scroll"><table><tr><th>Fingerprint</th><th>Expires UTC</th></tr>';
        $blocks=allRows($db,'SELECT LOWER(HEX(ip_key)) AS fingerprint,expires_at FROM blocked_ips ORDER BY created_at DESC LIMIT 200');
        foreach($blocks as $r)echo '<tr><td>'.h(substr($r['fingerprint'],0,16)).'</td><td>'.h($r['expires_at']??'Indefinite').'</td></tr>';
        echo '</table></div>';
        if($blocks){echo postForm('unblock').'<label>Remove block<select name="key">';foreach($blocks as $r)echo '<option value="'.h($r['fingerprint']).'">'.h(substr($r['fingerprint'],0,16)).'</option>';echo '</select></label>'.reauthFields($a).'<button class="secondary">Unblock</button></form>';}
        echo '</section><section class="card"><h2>Maintenance</h2><p>Erase expired destinations (reserve aliases), purge old counters, processed requests, audit logs and daily aggregates.</p>'.postForm('cleanup').reauthFields($a).'<button>Run cleanup</button></form></section>';
    }
    if($tab==='accounts'){
        echo '<section class="card"><h2>Change your password</h2>'.postForm('password').reauthFields($a).'<label>New password (14–72 bytes)<input type="password" name="password" minlength="14" maxlength="72" required autocomplete="new-password"></label><label>Confirm password<input type="password" name="confirm" maxlength="72" required autocomplete="new-password"></label><button>Change password</button></form></section><section class="card"><h2>Authenticator verification</h2>';
        if(!extension_loaded('sodium'))echo '<p>PHP Sodium is required for authenticator enrollment.</p>';
        elseif($a['totp_secret']!==null)echo '<p class="success">TOTP enabled</p>'.postForm('totp_disable').reauthFields($a).'<button class="secondary">Disable authenticator</button></form>';
        else{
            $pending=$_SESSION['totp_pending']??null;
            if(is_array($pending)&&$pending['expires']>=time()){
                echo '<p>In your authenticator, add a time-based account using this manual key. Use SHA-1, 6 digits and a 30-second interval.</p><code class="destination">'.h(base32(hex2bin($pending['secret']))).'</code>'.postForm('totp_finish').reauthFields($a).'<label>Authenticator code<input name="new_otp" inputmode="numeric" maxlength="6" required></label><button>Confirm enrollment</button></form>';
            }else echo '<p>Add a second verification factor to your administrator account.</p>'.postForm('totp_begin').reauthFields($a).'<button>Start enrollment</button></form>';
        }echo '</section>';
        if($isOwner){
            echo '<section class="card"><h2>Administrators</h2><div class="scroll"><table><tr><th>Username</th><th>Role</th><th>Active</th></tr>';
            $admins=allRows($db,'SELECT id,username,role,active FROM admins ORDER BY id LIMIT 200');
            foreach($admins as $r)echo '<tr><td>'.h($r['username']).'</td><td>'.h($r['role']).'</td><td>'.((int)$r['active']?'Yes':'No').'</td></tr>';
            echo '</table></div><h3>Add moderator</h3>'.postForm('add_admin').'<label>Username<input name="username" maxlength="32" required></label><label>Initial password<input name="password" type="password" minlength="14" maxlength="72" required autocomplete="new-password"></label>'.reauthFields($a).'<button>Add moderator</button></form><h3>Revoke moderator access</h3>'.postForm('remove_admin').'<label>Moderator ID<select name="id" required>';
            foreach($admins as $r)if($r['role']==='moderator'&&(int)$r['active'])echo '<option value="'.h($r['id']).'">'.h($r['username']).'</option>';
            echo '</select></label>'.reauthFields($a).'<button class="secondary">Revoke access</button></form></section>';
        }
    }
    if($tab==='audit'){
        echo '<section class="card"><h2>Security audit log</h2><div class="scroll"><table><tr><th>Time UTC</th><th>Admin ID</th><th>Event</th><th>Detail</th></tr>';
        foreach(allRows($db,'SELECT * FROM audit ORDER BY id DESC LIMIT 50 OFFSET ?',[$offset]) as $r)echo '<tr><td>'.h($r['occurred_at']).'</td><td>'.h($r['admin_id']??'—').'</td><td>'.h($r['event']).'</td><td>'.h($r['detail']).'</td></tr>';
        echo '</table></div><div class="actions"><a href="admin.php?tab=audit&amp;page='.max(1,$page-1).'">Previous</a><span>Page '.h($page).'</span><a href="admin.php?tab=audit&amp;page='.min(2000,$page+1).'">Next</a></div></section>';
    }
    endPage();
}catch(Throwable $e){failSafe($e);}
