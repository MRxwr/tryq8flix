<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$host='speech.platform.bing.com';
$r=['php_compatible'=>PHP_VERSION_ID>=80100,'openssl'=>extension_loaded('openssl'),'curl'=>extension_loaded('curl'),'stream_socket_client'=>function_exists('stream_socket_client'),'tls_connected'=>false];
if($r['openssl']&&$r['stream_socket_client']){
 $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$host]]);
 $s=@stream_socket_client('tls://'.$host.':443',$errno,$errstr,5,STREAM_CLIENT_CONNECT,$ctx);
 if($s){$r['tls_connected']=true;fclose($s);}
}
echo json_encode($r,JSON_PRETTY_PRINT);
