<?php

include('../../../inc/includes.php');

if (!PluginAvisologinAviso::canManage()) {
    Html::displayRightError();
}

$aviso = new PluginAvisologinAviso();

if (!isset($_GET['id'])) {
    $_GET['id'] = '';
}

if (isset($_POST['add'])) {
    $aviso->check(-1, CREATE, $_POST);
    if ($newID = $aviso->add($_POST)) {
        if ($_SESSION['glpibackcreated']) {
            Html::redirect($aviso->getLinkURL());
        }
    }
    Html::back();
} elseif (isset($_POST['update'])) {
    $aviso->check($_POST['id'], UPDATE);
    $aviso->update($_POST);
    Html::back();
} elseif (isset($_POST['delete']) || isset($_POST['purge'])) {
    $aviso->check($_POST['id'], PURGE);
    $aviso->delete($_POST, 1);
    $aviso->redirectToList();
} elseif (isset($_POST['reset_reads'])) {
    $aviso->check($_POST['id'], UPDATE);
    $DB->delete(PluginAvisologinRead::getTable(), ['plugin_avisologin_avisos_id' => (int) $_POST['id']]);
    Session::addMessageAfterRedirect(__('Confirmações apagadas. O aviso será exibido novamente para todos.', 'avisologin'));
    Html::back();
} else {
    Html::requireJs('tinymce');
    Html::header(
        PluginAvisologinAviso::getTypeName(Session::getPluralNumber()),
        $_SERVER['PHP_SELF'],
        'config',
        'PluginAvisologinAviso'
    );
    $aviso->display(['id' => $_GET['id']]);
    Html::footer();
}
