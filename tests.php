<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/functions.php';
$count=0;
function check(bool $condition,string $label): void {
    global $count;$count++;
    if(!$condition){fwrite(STDERR,"FAIL: ".$label.PHP_EOL);exit(1);}
}
foreach(['https://example.com','http://sub.example.org/a?b=2&c=3','https://example.com/a%20b#fragment','https://EXAMPLE.com/path','https://example.com/%E2%82%AC'] as $v)check(urlHost($v)!==null,'valid URL');
foreach([null,[],true,'','//example.com','https://a','https://127.0.0.1','http://[::1]','https://local.test','https://foo.internal','https://example.com:443','https://user@example.com','https://example.com@other.com','https://example.com.','https://example%2ecom','https://xn--test.com','https://example.com\\path','https://example.com/%0a','https://example.com/%00','https://example.com/%7f','https://example.com/%','https://example.com/%zz',"https://example.com/\r\n",'https://example.com/<tag>','https://example.com/"x"','https://example.com/hello world','javascript:alert(1)','file:///etc/passwd','https://example.com/'.str_repeat('a',2050)] as $v)check(urlHost($v)===null,'reject unsafe or invalid URL');
foreach(['abcde','a1234','my-project','hello_world',str_repeat('a',32)] as $v)check(codeValid($v),'valid code');
foreach([null,[],123,'abcd','-abcd','abcd-','Admin','admin','login','install','foo/bar','foo.bar','foo%20bar',str_repeat('a',33)] as $v)check(!codeValid($v),'reject invalid code');
$codes=[];
for($i=0;$i<1000;$i++){$code=newCode(10);check(codeValid($code)&&strlen($code)===10&&!isset($codes[$code]),'random code sample');$codes[$code]=true;}
check(codeFromInput('https://short.example.com/abcde','https://short.example.com')==='abcde','extract local link');
check(codeFromInput('https://other.example.com/abcde','https://short.example.com')==='','reject foreign link');
check(codeFromInput('https://short.example.com/abcde?x=1','https://short.example.com')==='','reject query');
check(field(['x'=>['bad']],'x')==='','array input rejected');check(field(['x'=>'long'],'x',2)==='','length restricted');
check(h('<a x="&">')==='&lt;a x=&quot;&amp;&quot;&gt;','HTML escaping');
check(validCsrf('token','token'),'valid csrf');check(!validCsrf('x','token'),'invalid csrf');check(!validCsrf([],'token'),'array csrf');
$session=['captcha'=>['create'=>['hash'=>hash('sha256','ABC234'),'expires'=>100]]];
check(captchaValid($session,'create','abc234',99),'CAPTCHA case-insensitive');
check(!captchaValid($session,'create','ABC234',99),'CAPTCHA replay refused');
$session=['captcha'=>['create'=>['hash'=>hash('sha256','ABC234'),'expires'=>100]]];
check(!captchaValid($session,'create','ABC234',101),'CAPTCHA expired');
$session=['captcha'=>['report'=>['hash'=>hash('sha256','ABC234'),'expires'=>100]]];
check(!captchaValid($session,'create','ABC234',99),'CAPTCHA bound to purpose');
check(captchaValid($session,'report','ABC234',99),'correct CAPTCHA purpose');
check(!passwordValid('short'),'short password refused');check(!passwordValid(str_repeat('x',73)),'overlong password refused');
check(password_verify('a strong synthetic password',makePassword('a strong synthetic password')),'password hash round trip');
check(usernameValid('owner-test')&&!usernameValid('a')&&!usernameValid('bad name'),'username syntax');
check(base32('foobar')==='MZXW6YTBOI','base32 known vector');
check(totpCode('12345678901234567890',1)==='287082','RFC 6238 SHA-1 vector (six digits)');
check(matchTotp('12345678901234567890','287082',59)===1,'TOTP match');check(matchTotp('12345678901234567890','abcdef',59)===null,'TOTP nonnumeric denied');
$c=['app_key'=>str_repeat('a',64)];
check(ipDigest($c,'::ffff:127.0.0.1')===ipDigest($c,'127.0.0.1'),'mapped IP normalized');
check(ipDigest($c,'2001:db8::1')===ipDigest($c,'2001:0db8:0:0:0:0:0:1'),'IPv6 normalized');
if(extension_loaded('sodium'))check(openSecret($c,sealSecret($c,'synthetic-secret'))==='synthetic-secret','encrypted TOTP round trip');
check(linkActive(['status'=>'active','is_live'=>1]),'active link');check(!linkActive(['status'=>'disabled','is_live'=>1]),'disabled link');check(!linkActive(['status'=>'active','is_live'=>0]),'expired link');
if(in_array('--db',$argv,true)){
    $c=require __DIR__.'/config.php';
    if($c['db_name']!=='secureurl_test'||!in_array($c['db_host'],['localhost','127.0.0.1','::1'],true)){
        fwrite(STDERR,"Database tests require a dedicated local secureurl_test database.\n");exit(1);
    }
    $db=connect($c);$s=settings($db);$s['allowlist_only']=0;$s['code_length']=10;$c['base_url']='https://short.example.com';
    $code=createShort($db,$c,$s,'https://example.org/test','',7);check(is_string($code),'DB insert');$link=one($db,'SELECT * FROM links WHERE code=?',[$code]);check($link['destination']==='https://example.org/test','DB read');
    check(createShort($db,$c,$s,'https://example.org/test',$code,7)===null,'unique alias');
    run($db,"UPDATE links SET status='disabled' WHERE id=?",[$link['id']]);check(one($db,'SELECT status FROM links WHERE id=?',[$link['id']])['status']==='disabled','DB disable');
    run($db,'UPDATE links SET expires_at=UTC_TIMESTAMP()-INTERVAL 1 DAY WHERE id=?',[$link['id']]);
    check((int)one($db,'SELECT expires_at>UTC_TIMESTAMP() AS live FROM links WHERE id=?',[$link['id']])['live']===0,'DB expiry');
    $subject=random_bytes(16);$seconds=86400;
    check(consume($db,$c,'test-window',$subject,2,$seconds),'rate first');
    check(consume($db,$c,'test-window',$subject,2,$seconds),'rate second');
    check(!consume($db,$c,'test-window',$subject,2,$seconds),'rate ceiling');
    run($db,'DELETE FROM links WHERE id=?',[$link['id']]);
}
echo "PASS: ".$count." checks".PHP_EOL;
