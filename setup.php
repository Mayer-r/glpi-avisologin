<?php

define('PLUGIN_AVISOLOGIN_VERSION', '1.0.5');
define('PLUGIN_AVISOLOGIN_MIN_GLPI', '10.0.0');
define('PLUGIN_AVISOLOGIN_MAX_GLPI', '10.0.99');

function plugin_init_avisologin()
{
    global $PLUGIN_HOOKS, $CFG_GLPI;

    $PLUGIN_HOOKS['csrf_compliant']['avisologin'] = true;

    $plugin = new Plugin();
    if (!$plugin->isActivated('avisologin')) {
        return;
    }

    Plugin::registerClass('PluginAvisologinAviso');
    Plugin::registerClass('PluginAvisologinRead');

    $PLUGIN_HOOKS['item_purge']['avisologin'] = [
        'User' => 'plugin_avisologin_user_purge',
    ];

    if (Session::getLoginUserID()) {
        $PLUGIN_HOOKS['add_javascript']['avisologin'][] = 'js/aviso.js';
        $PLUGIN_HOOKS['add_css']['avisologin'][]        = 'css/aviso.css';

        if (PluginAvisologinAviso::canManage()) {
            $PLUGIN_HOOKS['menu_toadd']['avisologin']  = ['config' => 'PluginAvisologinAviso'];
            $PLUGIN_HOOKS['config_page']['avisologin'] = 'front/aviso.php';

            $CFG_GLPI['javascript']['config']['pluginavisologinaviso'] = ['tinymce'];
            $CFG_GLPI['javascript']['config']['PluginAvisologinAviso'] = ['tinymce'];
        }
    }
}

function plugin_version_avisologin()
{
    return [
        'name'         => 'Aviso de Login',
        'version'      => PLUGIN_AVISOLOGIN_VERSION,
        'author'       => 'Rodrigo Mayer',
        'license'      => 'GPLv2+',
        'homepage'     => '',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_AVISOLOGIN_MIN_GLPI,
                'max' => PLUGIN_AVISOLOGIN_MAX_GLPI,
            ],
            'php' => [
                'min' => '7.4',
            ],
        ],
    ];
}

function plugin_avisologin_check_prerequisites()
{
    return true;
}

function plugin_avisologin_check_config($verbose = false)
{
    return true;
}
