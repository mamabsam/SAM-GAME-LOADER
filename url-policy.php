
<?php
declare(strict_types=1);

/* URL and network policy */

function sam_validate_url(string $url): string {

if(strlen($url)>2048)
throw new RuntimeException('آدرس بیش از حد طولانی است.');

$p=parse_url($url);

if(!$p || empty($p['scheme']) || empty($p['host']))
throw new RuntimeException('آدرس کامل وارد نشده است.');

if(!in_array(strtolower($p['scheme']),['http','https'],true))
throw new RuntimeException('فقط HTTP و HTTPS مجاز است.');

if(isset($p['user'])||isset($p['pass']))
throw new RuntimeException('آدرس دارای اطلاعات ورود پذیرفته نیست.');

$host=strtolower(rtrim($p['host'],'.'));

if($host==='localhost'||str_ends_with($host,'.localhost')||str_ends_with($host,'.local'))
throw new RuntimeException('میزبان محلی مجاز نیست.');

$ips=gethostbynamel($host);

if(!$ips)
throw new RuntimeException('دامنه قابل شناسایی نیست.');

foreach($ips as $ip){

if(!filter_var(
$ip,
FILTER_VALIDATE_IP,
FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE
)){
throw new RuntimeException('دسترسی به IP خصوصی یا رزروشده مجاز نیست.');
}

}

$allow=getenv('SAM_ALLOWED_HOSTS');

if($allow){

$allowed=array_filter(array_map('trim',explode(',',$allow)));

if(!in_array($host,$allowed,true))
throw new RuntimeException('این دامنه در فهرست مجاز سرور نیست.');

}

return $url;

}

function sam_same_origin(string $a,string $b): bool {

$x=parse_url($a);
$y=parse_url($b);

if(!$x||!$y)return false;

$port=fn($p)=>$p['port']??(
strtolower($p['scheme'])==='https'?443:80
);

return
strtolower($x['scheme'])===strtolower($y['scheme']) &&
strtolower($x['host'])===strtolower($y['host']) &&
$port($x)===$port($y);

}

function sam_normalize_link(string $link,string $base): ?string {

$link=trim(html_entity_decode(
$link,
ENT_QUOTES|ENT_HTML5,
'UTF-8'
));

if(
$link===''||
str_starts_with($link,'#')||
preg_match('/^(javascript|data|mailto|tel):/i',$link)
)return null;

if(str_starts_with($link,'//')){

$scheme=parse_url($base,PHP_URL_SCHEME);

$link=$scheme.':'.$link;

}elseif(!preg_match('~^https?://~i',$link)){

$bp=parse_url($base);

$origin=$bp['scheme'].'://'.$bp['host'].
(isset($bp['port'])?':'.$bp['port']:'');

if(str_starts_with($link,'/')){

$link=$origin.$link;

}else{

$path=$bp['path']??'/';

$dir=substr(
$path,
0,
(strrpos($path,'/')?:0)+1
);

$link=$origin.$dir.$link;

}

}

$u=parse_url($link);

if(!$u||empty($u['host']))return null;

$path=$u['path']??'/';

$segments=[];

foreach(explode('/',$path) as $s){

if($s==='..')array_pop($segments);
elseif($s!=='.')$segments[]=$s;

}

$normalized=($u['scheme']??'https').'://'.$u['host'].
(isset($u['port'])?':'.$u['port']:'').
implode('/',$segments);

if(isset($u['query']))
$normalized.='?'.$u['query'];

return $normalized;

}
