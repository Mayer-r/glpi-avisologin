<?php

function plugin_avisologin_run_query(string $query): void
{
    global $DB;

    if (method_exists($DB, 'doQueryOrDie')) {
        $DB->doQueryOrDie($query, $DB->error());
    } else {
        $DB->queryOrDie($query, $DB->error());
    }
}

function plugin_avisologin_install()
{
    global $DB;

    $charset   = DBConnection::getDefaultCharset();
    $collation = DBConnection::getDefaultCollation();
    $sign      = DBConnection::getDefaultPrimaryKeySignOption();

    if (!$DB->tableExists('glpi_plugin_avisologin_avisos')) {
        plugin_avisologin_run_query("
            CREATE TABLE `glpi_plugin_avisologin_avisos` (
                `id`            int {$sign} NOT NULL AUTO_INCREMENT,
                `name`          varchar(255) DEFAULT NULL,
                `content`       longtext,
                `is_active`     tinyint NOT NULL DEFAULT '1',
                `display_mode`  tinyint NOT NULL DEFAULT '0',
                `profiles_ids`  text,
                `begin_date`    timestamp NULL DEFAULT NULL,
                `end_date`      timestamp NULL DEFAULT NULL,
                `date_creation` timestamp NULL DEFAULT NULL,
                `date_mod`      timestamp NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `name` (`name`),
                KEY `is_active` (`is_active`),
                KEY `begin_date` (`begin_date`),
                KEY `end_date` (`end_date`),
                KEY `date_creation` (`date_creation`),
                KEY `date_mod` (`date_mod`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC
        ");
    }

    if (!$DB->tableExists('glpi_plugin_avisologin_reads')) {
        plugin_avisologin_run_query("
            CREATE TABLE `glpi_plugin_avisologin_reads` (
                `id`                          int {$sign} NOT NULL AUTO_INCREMENT,
                `plugin_avisologin_avisos_id` int {$sign} NOT NULL DEFAULT '0',
                `users_id`                    int {$sign} NOT NULL DEFAULT '0',
                `date_read`                   timestamp NULL DEFAULT NULL,
                `ip`                          varchar(255) DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `unicity` (`plugin_avisologin_avisos_id`, `users_id`),
                KEY `users_id` (`users_id`),
                KEY `date_read` (`date_read`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC
        ");
    }

    $itemtype = 'PluginAvisologinAviso';
    if (countElementsInTable('glpi_displaypreferences', ['itemtype' => $itemtype, 'users_id' => 0]) === 0) {
        $rank = 1;
        foreach ([3, 6, 4, 5, 19] as $num) {
            $DB->insert('glpi_displaypreferences', [
                'itemtype' => $itemtype,
                'num'      => $num,
                'rank'     => $rank++,
                'users_id' => 0,
            ]);
        }
    }

    return true;
}

function plugin_avisologin_uninstall()
{
    global $DB;

    foreach (['glpi_plugin_avisologin_reads', 'glpi_plugin_avisologin_avisos'] as $table) {
        if ($DB->tableExists($table)) {
            plugin_avisologin_run_query("DROP TABLE `{$table}`");
        }
    }

    $DB->delete('glpi_displaypreferences', ['itemtype' => 'PluginAvisologinAviso']);
    $DB->delete('glpi_logs', ['itemtype' => 'PluginAvisologinAviso']);

    return true;
}

function plugin_avisologin_user_purge(User $user)
{
    global $DB;

    $DB->delete('glpi_plugin_avisologin_reads', ['users_id' => $user->getID()]);
}
