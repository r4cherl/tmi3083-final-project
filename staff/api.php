<?php
if (!defined('STAFF_API')) exit;
require __DIR__.'/../includes/operations.php';
require __DIR__.'/actions.php';
require __DIR__.'/read.php';
define('ADMIN_PAGE',true);
require __DIR__.'/../admin/bookings.php';
header('Content-Type: application/json; charset=utf-8');
try {
    $pdo->beginTransaction();
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        lockOperations();
        $action=cleanText($_POST['action']??'',30);
        $data=json_decode($_POST['values']??'{}',true);
        checkValue(is_array($data));
        if (STAFF_API==='kitchen') kitchenWrite($action,$data);
        else adminWrite($action,$data);
        logActivity($action, STAFF_API, 'Record '.($data['id']??$data['key']??'new'));
        $pdo->commit();
        echo '{"ok":true}';
    } else {
        $body=json_encode(staffData(STAFF_API==='kitchen'),JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
        $pdo->commit();
        $version=hash('sha256',$body);
        header('X-Revision: '.$version);
        if (($_GET['version']??'')===$version) http_response_code(204);
        else echo $body;
    }
} catch(Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(422);
    error_log($e->getMessage());
    echo json_encode(['error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Could not process this request. Check the database and try again.']);
}
