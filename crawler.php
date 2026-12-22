
<?php
declare(strict_types=1);

/*
 * Conservative static snapshot crawler.
 * Downloads a bounded set of same-origin static resources.
 * Does not execute JavaScript or bypass website restrictions.
 */

require_once __DIR__.'/url-policy.php';
require_once __DIR__.'/cache-store.php';

const SAM_MAX_FILES=35;
const SAM_MAX_FILE_BYTES=2000000;
const SAM_MAX_TOTAL_BYTES=12000000;

function sam_fetch(string $url): array {

$url=sam_validate_url($url);

$ch=curl_init($url);

curl_setopt_array($ch,[

CURLOPT_RETURNTRANSFER=>true,
CURLOPT_FOLLOWLOCATION=>false,
CURLOPT_CONNECTTIMEOUT=>8,
CURLOPT_TIMEOUT=>18,
CURLOPT_MAXFILESIZE=>SAM_MAX_FILE_BYTES,

CURLOPT_USERAGENT=>
'SAM-Game-Loader/2.0 (static snapshot)',

CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,

CURLOPT_SSL_VERIFYPEER=>true,
CURLOPT_SSL_VERIFYHOST=>2

]);

$body=curl_exec($ch);

$error=curl_error($ch);

$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);

$type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE);

$effective=(string)curl_getinfo($ch,CURLINFO_EFFECTIVE_URL);

curl_close($ch);

if($body===false)
throw new RuntimeException('دریافت منبع ناموفق: '.$error);

if($status<200||$status>=300)
throw new RuntimeException('سرور مقصد پاسخ موفق نداد: HTTP '.$status);

if(!sam_same_origin($url,$effective))
throw new RuntimeException('تغییر مسیر به دامنه دیگر مجاز نیست.');

if(strlen($body)>SAM_MAX_FILE_BYTES)
throw new RuntimeException('حجم یک منبع از سقف مجاز بیشتر است.');

return [
'body'=>$body,
'type'=>$type,
'url'=>$effective
];

}

function sam_asset_links(string $html,string $base): array {

$found=[];

if(preg_match_all(
'~(?:src|href|poster)\s*=\s*["\']([^"\']+)["\']~i',
$html,
$m
)){

foreach($m[1] as $raw){

$u=sam_normalize_link($raw,$base);

if(
$u&&
sam_same_origin($base,$u)&&
preg_match(
'/\.(css|js|png|jpe?g|gif|webp|svg|woff2?|ttf|ico|mp3|mp4|webm)(\?|$)/i',
$u
)
){

$found[$u]=true;

}

}

}

return array_slice(
array_keys($found),
0,
SAM_MAX_FILES-1
);

}

function sam_safe_name(int $i,string $url): string {

$ext=strtolower(pathinfo(
(string)parse_url($url,PHP_URL_PATH),
PATHINFO_EXTENSION
));

if(!preg_match('/^[a-z0-9]{1,8}$/',$ext))
$ext='bin';

return sprintf('asset-%03d.%s',$i,$ext);

}

function sam_run_crawl(string $id,string $url): void {

$state=sam_read_job($id)??[];

$state['phase']='دریافت صفحه اصلی';
$state['last']='در حال دریافت HTML';

sam_write_job($id,$state);

try{

$page=sam_fetch($url);

$dir=sam_snapshot_dir($id);

$html=$page['body'];

$links=sam_asset_links($html,$url);

$queue=array_slice($links,0,SAM_MAX_FILES-1);

$total=count($queue)+1;

$saved=[];

$bytes=strlen($html);

if($bytes>SAM_MAX_TOTAL_BYTES)
throw new RuntimeException('صفحه اصلی بیش از سقف کل حجم است.');

file_put_contents($dir.'/index.html',$html);

$saved[]=[
'url'=>$url,
'file'=>'index.html',
'bytes'=>strlen($html),
'type'=>$page['type']
];

$n=0;

foreach($queue as $asset){

if($bytes>=SAM_MAX_TOTAL_BYTES)break;

try{

$result=sam_fetch($asset);

$size=strlen($result['body']);

if($bytes+$size>SAM_MAX_TOTAL_BYTES)continue;

$name=sam_safe_name(++$n,$asset);

file_put_contents($dir.'/'.$name,$result['body']);

$saved[]=[
'url'=>$asset,
'file'=>$name,
'bytes'=>$size,
'type'=>$result['type']
];

$bytes+=$size;

$state['files']=count($saved);
$state['bytes']=$bytes;

$state['percent']=min(
95,
(int)(count($saved)/max(1,$total)*95)
);

$state['phase']='ذخیره منابع ثابت';

$state['last']='ذخیره شد: '.$asset;

sam_write_job($id,$state);

}catch(Throwable $e){

$state['last']='رد شد: '.$asset.' — '.$e->getMessage();

sam_write_job($id,$state);

}

}

file_put_contents(
$dir.'/meta.json',
json_encode([
'title'=>parse_url($url,PHP_URL_HOST),
'url'=>$url,
'files'=>count($saved),
'bytes'=>$bytes,
'assets'=>$saved
],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)
);

$state['phase']='پایان';
$state['percent']=100;
$state['files']=count($saved);
$state['bytes']=$bytes;
$state['done']=true;

$state['last']='Snapshot آرشیوی آماده شد؛ آفلاین بودن کامل تضمین نشده است.';

sam_write_job($id,$state);

}catch(Throwable $e){

$state['phase']='خطا';
$state['done']=true;
$state['error']=$e->getMessage();
$state['last']=$e->getMessage();

sam_write_job($id,$state);

}

}
