<?php
require_once __DIR__ . '/backend/modelPricing.php';
session_start();
header('Cache-Control: no-store');
function reply($data,$status=200){http_response_code($status);header('Content-Type: application/json');echo json_encode($data);exit;}
function api($path,$key='',$async=false,$payload=null){
 $ch=curl_init('https://gen.pollinations.ai'.$path);
 $headers=['Accept: */*']; if($key!=='')$headers[]='Authorization: Bearer '.$key; if($async)$headers[]='Prefer: respond-async';
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>45]);
 if($payload!==null){$headers[]='Content-Type: application/json';curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload)]);}
 $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);$type=curl_getinfo($ch,CURLINFO_CONTENT_TYPE);curl_close($ch);return [$status,$type,$body];
}
function edgeModel(){
 $voices=[];foreach(['ar-KW-FahedNeural','ar-KW-NouraNeural','ar-SA-HamedNeural','ar-SA-ZariyahNeural','ar-AE-HamdanNeural','ar-AE-FatimaNeural','ar-EG-ShakirNeural','ar-EG-SalmaNeural','en-US-JennyNeural','en-US-GuyNeural'] as $v)$voices[]=['id'=>$v,'label'=>$v,'preview'=>'media.php?kind=audio&action=edgePreview&voice='.rawurlencode($v)];
 return ['name'=>'edge-tts','title'=>'Edge TTS','description'=>'Microsoft online speech · experimental · no Pollinations credits','paid_only'=>false,'tier'=>0,'voices'=>$voices,'health'=>'unknown'];
}
function edgeAudio($voice,$prompt){
 if(!is_string($voice)||!in_array($voice,array_column(edgeModel()['voices'],'id'),true))reply(['error'=>'Invalid voice'],400);
 if(!function_exists('proc_open'))reply(['error'=>'PHP proc_open unavailable'],503);
 $bin=getenv('EDGE_TTS_BIN')?: (getenv('HOME').'/.local/bin/edge-tts');
 if(!is_file($bin)||!is_executable($bin))reply(['error'=>'Install edge-tts on server and configure EDGE_TTS_BIN'],503);
 if(!empty($_SESSION['edge_last'])&&time()-$_SESSION['edge_last']<5)reply(['error'=>'Wait five seconds'],429);
 $_SESSION['edge_last']=time();session_write_close();
 $file=tempnam(sys_get_temp_dir(),'edge');if(!$file)reply(['error'=>'Temporary storage unavailable'],503);
 $p=proc_open([$bin,'--voice',$voice,'--text='.$prompt,'--write-media',$file],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);
 if(!is_resource($p)){unlink($file);reply(['error'=>'Cannot start Edge TTS'],503);}
 $start=time();do{$s=proc_get_status($p);if(!$s['running'])break;usleep(100000);}while(time()-$start<30);
 if($s['running'])proc_terminate($p,9);proc_close($p);
 clearstatcache(true,$file);if($s['running']||$s['exitcode']!==0||filesize($file)<100){unlink($file);reply(['error'=>'Edge TTS failed or timed out'],502);}
 header('Content-Type: audio/mpeg');header('Content-Length: '.filesize($file));readfile($file);unlink($file);exit;
}
function catalog($kind){
 [$status,,$body]=api($kind==='audio'?'/audio/models':'/models?category='.$kind);$data=json_decode($body?:'',true);$out=[];
 if($status!==200||!is_array($data))return $out;
 $free=aiFreeNames($kind);
 foreach(($data['data']??$data) as $m){
 if(($m['category']??'')!==$kind||!is_bool($m['paid_only']??null)||($m['health']['listed']??true)===false)continue;
 $paths=array_map(static function($p){return parse_url($p,PHP_URL_PATH);},$m['supported_endpoints']??[]);
 $speech=$kind==='audio'&&in_array('/v1/audio/speech',$paths,true);
 if(!$speech&&!in_array($kind==='video'?'/video/{prompt}':'/audio/{text}',$paths,true))continue;
 if(!in_array('text',$m['input_modalities']??[],true)||!in_array($kind,$m['output_modalities']??[],true))continue;
 $id=$m['name']??$m['id']??'';if(!$id)continue;
 $voices=[];foreach(($m['voices']??[]) as $v){$idv=is_string($v)?$v:($v['id']??$v['name']??'');if(!is_string($idv)||$idv==='')continue;$sample=is_array($v)?($v['preview_url']??$v['sample_url']??null):null;if(!$sample&&stripos($id,'kokoro')!==false&&in_array($idv,["af_alloy","af_aoede","af_bella","af_heart","af_jadzia","af_jessica","af_kore","af_nicole","af_nova","af_river","af_sarah","af_sky","af_v0","af_v0bella","af_v0irulan","af_v0nicole","af_v0sarah","af_v0sky","am_adam","am_echo","am_eric","am_fenrir","am_liam","am_michael","am_onyx","am_puck","am_santa","am_v0adam","am_v0gurney","am_v0michael","bf_alice","bf_emma","bf_lily","bf_v0emma","bf_v0isabella","bm_daniel","bm_fable","bm_george","bm_lewis","bm_v0george","bm_v0lewis","ef_dora","em_alex","em_santa","ff_siwis","hf_alpha","hf_beta","hm_omega","hm_psi","if_sara","im_nicola","jf_alpha","jf_gongitsune","jf_nezumi","jf_tebukuro","jm_kumo","pf_dora","pm_alex","pm_santa","zf_xiaobei","zf_xiaoni","zf_xiaoxiao","zf_xiaoyi","zm_yunjian","zm_yunxi","zm_yunxia","zm_yunyang"],true))$sample='https://raw.githubusercontent.com/KingRabbiTV/Kokoro-82M-samples/main/samples/'.$idv.'.mp3';$voices[]=['id'=>$idv,'label'=>is_array($v)?($v['name']??$idv):$idv,'preview'=>is_string($sample)&&parse_url($sample,PHP_URL_SCHEME)==='https'?$sample:null];}
 $out[$id]=['voices'=>$voices,'name'=>$id,'title'=>$m['title']??$id,'description'=>$m['description']??'','paid_only'=>$m['paid_only'],'tier'=>aiTier($m,$free),'speech'=>$speech,'health'=>$m['health']['status']??'unknown'];
 }return $out;
}
function agnesKey(){ $env=@parse_ini_file(__DIR__.'/.env',false,INI_SCANNER_RAW);return trim((string)(getenv('AGNES_API_KEY')?:($env['AGNES_API_KEY']??''))); }
function agnesRequest($path,$payload=null){$key=agnesKey();if(!$key)reply(['error'=>'Agnes API key missing'],503);$ch=curl_init('https://apihub.agnes-ai.com'.$path);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>45,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json']]);if($payload!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload)]);$body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($status<200||$status>=300){$d=json_decode($body?:'',true);$msg=$d['error']['message']??$d['message']??$d['detail']??'';if(!is_string($msg))$msg='';$msg=str_replace($key,'[redacted]',$msg);$msg=preg_replace('/Bearer\\s+[^\\s]+/i','Bearer [redacted]',$msg);reply(['error'=>'Agnes HTTP '.$status.($msg!==''?' — '.mb_substr(strip_tags($msg),0,300):($status===503?' — Service unavailable; try again later.':''))],502);}$d=json_decode($body?:'',true);if(!is_array($d))reply(['error'=>'Invalid Agnes response'],502);return $d;}
function agnesVideo($action){
 $model='agnes-video-2.5-flash';
 if($action==='generate'){
 if(!empty($_SESSION['agnes_last'])&&time()-$_SESSION['agnes_last']<60)reply(['error'=>'Wait one minute between Agnes requests'],429);
 $d=json_decode(file_get_contents('php://input'),true);$p=$d['prompt']??'';if(!is_string($p)||!trim($p)||strlen($p)>4000)reply(['error'=>'Invalid prompt'],400);
 $_SESSION['agnes_last']=time();$a=agnesRequest('/v1/videos',['model'=>$model,'prompt'=>$p,'mode'=>'text','seconds'=>'5','size'=>'720P','aspect_ratio'=>'16:9','n'=>1]);$id=$a['video_id']??'';if(!is_string($id)||!preg_match('/^[a-zA-Z0-9_-]{1,160}$/',$id))reply(['error'=>'Missing Agnes video ID'],502);$job='agnes-'.$id;$_SESSION['agnes_jobs'][$job]=$id;reply(['job'=>$job]);}
 $job=$_GET['job']??'';if(!is_string($job)||!isset($_SESSION['agnes_jobs'][$job]))reply(['error'=>'Unknown Agnes job'],404);$id=$_SESSION['agnes_jobs'][$job];session_write_close();$a=agnesRequest('/agnesapi?'.http_build_query(['video_id'=>$id,'model_name'=>$model]));$s=$a['status']??'';if($action==='status')reply(['status'=>$s==='completed'?'succeeded':($s==='failed'?'failed':'running'),'progress'=>$a['progress']??null]);if($action==='result'&&$s==='completed'){$url=$a['url']??'';if(!is_string($url)||parse_url($url,PHP_URL_SCHEME)!=='https')reply(['error'=>'Invalid video URL'],502);reply(['video_url'=>$url]);}reply(['error'=>'Video not ready'],409);
}
$kind=$_GET['kind']??'';if(!in_array($kind,['video','audio'],true))reply(['error'=>'Invalid category'],400);
$action=$_GET['action']??'models';
if($action==='models'){$models=array_values(catalog($kind));if($kind==='video'&&agnesKey())array_unshift($models,['name'=>'agnes-video-2.5-flash','title'=>'Agnes Video 2.5 Flash','description'=>'720p · 5 seconds · promotional free access, verify quota','paid_only'=>false,'tier'=>0]);if($kind==='audio')array_unshift($models,edgeModel());reply(['models'=>$models]);}
if($kind==='audio'&&$action==='edgePreview'){$v=$_GET['voice']??'';edgeAudio($v,is_string($v)&&strpos($v,'ar-')===0?'مرحباً، هذه عينة صوتية لتجربة جودة الصوت في تطبيق الذكاء الاصطناعي.':'Hello, this is a voice preview for AI Hub.');}
if($kind==='audio'&&$action==='generate'&&$_SERVER['REQUEST_METHOD']==='POST'){$d=json_decode(file_get_contents('php://input'),true);if(($d['model']??'')==='edge-tts'){$p=$d['prompt']??'';if(!is_string($p)||!trim($p)||strlen($p)>4000)reply(['error'=>'Invalid text'],400);edgeAudio(($d['voice']??'')?:'ar-KW-NouraNeural',$p);}}
if($kind==='video'){if($action==='generate'&&$_SERVER['REQUEST_METHOD']==='POST'){ $d=json_decode(file_get_contents('php://input'),true);if(($d['model']??'')==='agnes-video-2.5-flash')agnesVideo($action);}if(in_array($action,['status','result'],true)&&is_string($_GET['job']??null)&&strpos($_GET['job'],'agnes-')===0)agnesVideo($action);}
$key=trim((string)getenv('POLLINATIONS_API_KEY'));if(!$key){$env=@parse_ini_file(__DIR__.'/.env',false,INI_SCANNER_RAW);$key=trim((string)($env['POLLINATIONS_API_KEY']??''));}
if(!$key)reply(['error'=>'API key missing'],503);
if($action==='generate'){
 if($_SERVER['REQUEST_METHOD']!=='POST')reply(['error'=>'POST required'],405);
 $data=json_decode(file_get_contents('php://input'),true);$model=$data['model']??'';$prompt=trim((string)($data['prompt']??''));
 if(!is_string($model)||!$prompt||strlen($prompt)>4000)reply(['error'=>'Invalid prompt or model'],400);
 $models=catalog($kind);if(!isset($models[$model]))reply(['error'=>'Model unavailable'],400);
 if($models[$model]['paid_only']&&empty($data['paidConfirmed']))reply(['error'=>'Confirm paid generation'],400);
 if(!empty($_SESSION['media_last'])&&time()-$_SESSION['media_last']<5)reply(['error'=>'Please wait before generating again'],429);
 $_SESSION['media_last']=time();session_write_close();
 $options=['model'=>$model];$voice=$data['voice']??'';
 if($kind==='audio'&&$voice!==''){if(!is_string($voice)||!in_array($voice,array_column($models[$model]['voices'],'id'),true))reply(['error'=>'Invalid voice'],400);$options['voice']=$voice;}
 if($models[$model]['speech']){[$status,$type,$body]=api('/v1/audio/speech',$key,false,$options+['input'=>$prompt]);}else{[$status,$type,$body]=api('/'.$kind.'/'.rawurlencode($prompt).'?'.http_build_query($options),$key,true);}
 if($status===202){$job=json_decode($body,true)['id']??'';if(!preg_match('/^[a-zA-Z0-9_-]{1,160}$/',$job))reply(['error'=>'Invalid job'],502);session_start();$_SESSION['media_jobs'][$job]=$kind;reply(['job'=>$job]);}
 if($status===200&&strpos((string)$type,$kind.'/')===0){header('Content-Type: '.$type);echo $body;exit;}
 reply(['error'=>$status===402?'Insufficient balance or key budget':'Generation failed (HTTP '.$status.')'],502);
}
$job=$_GET['job']??'';if(!is_string($job)||($_SESSION['media_jobs'][$job]??null)!==$kind)reply(['error'=>'Unknown job'],404);session_write_close();
if(!in_array($action,['status','result'],true))reply(['error'=>'Invalid action'],400);
[$status,$type,$body]=api('/v1/jobs/'.rawurlencode($job).($action==='result'?'/result':''),$key);
if($action==='result'&&$status===200&&strpos((string)$type,$kind.'/')===0){header('Content-Type: '.$type);echo $body;exit;}
if($action==='status'&&$status===200){$data=json_decode($body,true);reply(['status'=>$data['status']??'failed']);}
reply(['error'=>'Media job unavailable'],502);
