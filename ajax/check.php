<?php

include('../../../inc/includes.php');

header('Content-Type: application/json; charset=UTF-8');
Html::header_nocache();

if (!Session::getLoginUserID()) {
    echo json_encode(['avisos' => []]);
    return;
}

echo json_encode([
    'avisos' => array_values(PluginAvisologinAviso::getPendingForCurrentUser()),
]);
