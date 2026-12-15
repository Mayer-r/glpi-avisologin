<?php

include('../../../inc/includes.php');

header('Content-Type: application/json; charset=UTF-8');
Html::header_nocache();

$users_id = (int) Session::getLoginUserID();
if ($users_id <= 0 || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(403);
    echo json_encode(['success' => false]);
    return;
}

$id      = (int) ($_POST['id'] ?? 0);
$pending = PluginAvisologinAviso::getPendingForCurrentUser();

if (!isset($pending[$id])) {
    echo json_encode(['success' => true]);
    return;
}

$_SESSION['plugin_avisologin_seen'][$id] = true;

if ($pending[$id]['mode'] === PluginAvisologinAviso::MODE_UNTIL_CONFIRM) {
    $ok = PluginAvisologinRead::markAsRead($id, $users_id);
    echo json_encode(['success' => $ok]);
    return;
}

echo json_encode(['success' => true]);
