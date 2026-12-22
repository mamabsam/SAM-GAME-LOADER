
<?php
declare(strict_types=1);

/* Filesystem-backed bounded cache */

function sam_data_dir(): string {

$dir=getenv('SAM_DATA_DIR') ?:
sys_get_temp_dir().'/sam-game-loader-data';

if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))
throw new RuntimeException('ساخت پوشه ذخیره‌سازی ممکن نشد.');

return $dir;

}

function sam_job_path(string $id): string {
return sam_data_dir().'/job-'.$id.'.json';
}

function sam_write_job(string $id,array $state): void {

$path=sam_job_path($id);
$tmp=$path.'.tmp';

if(file_put_contents(
$tmp,
json_encode($state,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
LOCK_EX
)===false)
throw new RuntimeException('نوشتن وضعیت عملیات ناموفق بود.');

rename($tmp,$path);

}

function sam_read_job(string $id): ?array {

$p=sam_job_path($id);

if(!is_file($p))return null;

$d=json_decode((string)file_get_contents($p),true);

return is_array($d)?$d:null;

}

function sam_create_job(string $url): string {

$id=bin2hex(random_bytes(12));

sam_write_job($id,[
'url'=>$url,
'phase'=>'در صف',
'percent'=>0,
'files'=>0,
'bytes'=>0,
'done'=>false,
'last'=>'درخواست ثبت شد.'
]);

require_once __DIR__.'/crawler.php';

sam_run_crawl($id,$url);

return $id;

}

function sam_snapshot_dir(string $id): string {

if(!preg_match('/^[a-f0-9]{24}$/',$id))
throw new RuntimeException('شناسه نامعتبر');

$d=sam_data_dir().'/snap-'.$id;

if(!is_dir($d)&&!mkdir($d,0700,true)&&!is_dir($d))
throw new RuntimeException('ساخت پوشه snapshot ناموفق بود.');

return $d;

}

function sam_list_snapshots(): array {

$out=[];

foreach(glob(
sam_data_dir().'/snap-'.str_repeat('[a-f0-9]',24)
)?:[] as $dir){

$id=substr(basename($dir),5);

$meta=$dir.'/meta.json';

$m=is_file($meta)?
json_decode((string)file_get_contents($meta),true):[];

$out[]=[
'id'=>$id,
'title'=>$m['title']??$id,
'files'=>$m['files']??0,
'bytes'=>$m['bytes']??0
];

}

return $out;

}

function sam_serve_snapshot(string $id): void {

$dir=sam_snapshot_dir($id);

$meta=$dir.'/meta.json';

if(!is_file($meta)){
http_response_code(404);
echo 'Snapshot موجود نیست';
return;
}

$html=$dir.'/index.html';

if(!is_file($html)){
http_response_code(404);
echo 'صفحه ذخیره‌شده پیدا نشد';
return;
}

header('Content-Type: text/html; charset=utf-8');

readfile($html);

}
