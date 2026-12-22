
<?php
declare(strict_types=1);

/*
 * SAM GAME LOADER API
 * Requires PHP 8.1+
 * This file must run on a PHP host, not GitHub Pages.
 */

require_once __DIR__ . '/url-policy.php';
require_once __DIR__ . '/cache-store.php';
require_once __DIR__ . '/crawler.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$action = $_GET['action'] ?? '';

function input_json(): array {

$raw=file_get_contents('php://input');

$data=json_decode($raw ?: '{}',true);

return is_array($data)?$data:[];

}

function respond(array $data,int $code=200): never {

http_response_code($code);

echo json_encode(
$data,
JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES
);

exit;

}

try {

if ($action==='start') {

$in=input_json();

$url=trim((string)($in['url']??''));

$safe=sam_validate_url($url);

$job=sam_create_job($safe);

respond([
'ok'=>true,
'id'=>$job
]);

}

if ($action==='status') {

$in=input_json();

$id=(string)($in['id']??'');

if(!preg_match('/^[a-f0-9]{24}$/',$id))
respond(['ok'=>false,'error'=>'شناسه نامعتبر است.'],400);

$state=sam_read_job($id);

if(!$state)
respond(['ok'=>false,'error'=>'عملیات پیدا نشد.'],404);

respond(['ok'=>true]+$state);

}

if ($action==='list') {

respond([
'ok'=>true,
'items'=>sam_list_snapshots()
]);

}

if ($action==='view') {

$id=(string)($_GET['id']??'');

if(!preg_match('/^[a-f0-9]{24}$/',$id)){
http_response_code(400);
exit('شناسه نامعتبر');
}

sam_serve_snapshot($id);

exit;

}

respond([
'ok'=>false,
'error'=>'عملیات ناشناخته است.'
],404);

} catch(Throwable $e) {

respond([
'ok'=>false,
'error'=>$e->getMessage()
],400);

}
