<?php

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginAvisologinRead extends CommonDBTM
{
    public static $rightname = 'config';

    public static function getTypeName($nb = 0)
    {
        return _n('Confirmação de leitura', 'Confirmações de leitura', $nb, 'avisologin');
    }

    public static function canView()
    {
        return PluginAvisologinAviso::canManage();
    }

    public static function canCreate()
    {
        return PluginAvisologinAviso::canManage();
    }

    public static function canPurge()
    {
        return PluginAvisologinAviso::canManage();
    }

    public static function hasRead(int $avisos_id, int $users_id): bool
    {
        return countElementsInTable(self::getTable(), [
            'plugin_avisologin_avisos_id' => $avisos_id,
            'users_id'                    => $users_id,
        ]) > 0;
    }

    public static function markAsRead(int $avisos_id, int $users_id): bool
    {
        global $DB;

        if (self::hasRead($avisos_id, $users_id)) {
            return true;
        }

        return (bool) $DB->insert(self::getTable(), [
            'plugin_avisologin_avisos_id' => $avisos_id,
            'users_id'                    => $users_id,
            'date_read'                   => $_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s'),
            'ip'                          => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 255),
        ]);
    }

    public static function showForAviso(PluginAvisologinAviso $aviso): void
    {
        global $DB;

        $ID = $aviso->getID();

        if ((int) $aviso->fields['display_mode'] !== PluginAvisologinAviso::MODE_UNTIL_CONFIRM) {
            echo "<div class='alert alert-info'>"
                . __('Este aviso está no modo "Mostrar a cada login", que não registra confirmações. Mude para "Mostrar até o usuário confirmar a leitura" para acompanhar quem leu.', 'avisologin')
                . "</div>";
        }

        if (PluginAvisologinAviso::canUpdate()) {
            echo "<form method='post' action='" . PluginAvisologinAviso::getFormURL() . "' class='mb-3'>";
            echo Html::hidden('id', ['value' => $ID]);
            echo "<button type='submit' name='reset_reads' value='1' class='btn btn-outline-warning' "
                . "onclick=\"return confirm('" . addslashes(__('Apagar todas as confirmações? Todos os usuários verão o aviso de novo.', 'avisologin')) . "');\">"
                . "<i class='ti ti-refresh me-1'></i>" . __('Zerar confirmações (exibir de novo para todos)', 'avisologin')
                . "</button>";
            Html::closeForm();
        }

        $iterator = $DB->request([
            'SELECT'    => ['r.date_read', 'r.ip', 'r.users_id'],
            'FROM'      => self::getTable() . ' AS r',
            'WHERE'     => ['r.plugin_avisologin_avisos_id' => $ID],
            'ORDER'     => 'r.date_read DESC',
        ]);

        if (count($iterator) === 0) {
            echo "<div class='center'>" . __('Nenhuma confirmação registrada ainda.', 'avisologin') . "</div>";
            return;
        }

        echo "<table class='tab_cadre_fixehov'>";
        echo "<tr><th>" . User::getTypeName(1) . "</th><th>" . __('Data da confirmação', 'avisologin') . "</th><th>" . __('IP') . "</th></tr>";
        foreach ($iterator as $row) {
            echo "<tr class='tab_bg_1'>";
            echo "<td>" . getUserName($row['users_id'], 0, true) . "</td>";
            echo "<td>" . Html::convDateTime($row['date_read']) . "</td>";
            echo "<td>" . htmlspecialchars((string) $row['ip']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
