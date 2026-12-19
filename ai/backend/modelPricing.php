<?php
function aiFreeNames($category) {
 $ch=curl_init('https://gen.pollinations.ai/models?'.http_build_query(['category'=>$category,'free'=>'true']));
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10]);
 $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 $data=json_decode($body?:'',true);if($status!==200||!is_array($data))return [];
 $names=[];foreach(($data['data']??$data) as $m){if(!is_array($m)||($m['category']??'')!==$category||($m['paid_only']??null)!==false)continue;foreach(['name','id'] as $field){if(!empty($m[$field])&&is_string($m[$field]))$names[$m[$field]]=true;}}return $names;
}
function aiTier($m,$free){return ($m['paid_only']??true)?2:((isset($free[$m['name']??''])||isset($free[$m['id']??'']))?0:1);}
