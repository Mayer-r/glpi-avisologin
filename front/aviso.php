<?php

include('../../../inc/includes.php');

if (!PluginAvisologinAviso::canManage()) {
    Html::displayRightError();
}

Html::header(
    PluginAvisologinAviso::getTypeName(Session::getPluralNumber()),
    $_SERVER['PHP_SELF'],
    'config',
    'PluginAvisologinAviso'
);

Search::show('PluginAvisologinAviso');

Html::footer();
