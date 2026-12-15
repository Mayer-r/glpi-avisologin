<?php

use Glpi\Application\View\TemplateRenderer;
use Glpi\RichText\RichText;
use Glpi\Toolbox\Sanitizer;

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginAvisologinAviso extends CommonDBTM
{
    public static $rightname = 'config';
    public $dohistory        = true;

    public const MODE_EVERY_LOGIN   = 0;
    public const MODE_UNTIL_CONFIRM = 1;

    public static function getTypeName($nb = 0)
    {
        return _n('Aviso de login', 'Avisos de login', $nb, 'avisologin');
    }

    public static function canManage(): bool
    {
        if (!Session::getLoginUserID() || empty($_SESSION['glpiactiveprofile']['id'])) {
            return false;
        }
        return !in_array((int) $_SESSION['glpiactiveprofile']['id'], self::getHelpdeskProfileIds(), true);
    }

    public static function canView()
    {
        return self::canManage();
    }

    public static function canCreate()
    {
        return self::canManage();
    }

    public static function canUpdate()
    {
        return self::canManage();
    }

    public static function canDelete()
    {
        return self::canManage();
    }

    public static function canPurge()
    {
        return self::canManage();
    }

    public static function getIcon()
    {
        return 'ti ti-alert-triangle';
    }

    public static function getModes(): array
    {
        return [
            self::MODE_EVERY_LOGIN   => __('Mostrar a cada login', 'avisologin'),
            self::MODE_UNTIL_CONFIRM => __('Mostrar até o usuário confirmar a leitura', 'avisologin'),
        ];
    }

    public function defineTabs($options = [])
    {
        $ong = [];
        $this->addDefaultFormTab($ong);
        $this->addStandardTab(__CLASS__, $ong, $options);
        $this->addStandardTab('Log', $ong, $options);
        return $ong;
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item instanceof self && !$item->isNewItem()) {
            $nb = 0;
            if ($_SESSION['glpishow_count_on_tabs']) {
                $nb = countElementsInTable(
                    PluginAvisologinRead::getTable(),
                    ['plugin_avisologin_avisos_id' => $item->getID()]
                );
            }
            return self::createTabEntry(__('Confirmações de leitura', 'avisologin'), $nb);
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if ($item instanceof self) {
            PluginAvisologinRead::showForAviso($item);
        }
        return true;
    }

    public function post_getEmpty()
    {
        $this->fields['is_active']    = 1;
        $this->fields['display_mode'] = self::MODE_EVERY_LOGIN;
        $this->fields['profiles_ids'] = json_encode(self::getHelpdeskProfileIds());
    }

    public static function getHelpdeskProfileIds(): array
    {
        global $DB;

        $ids = [];
        $where = ['OR' => [['interface' => 'helpdesk'], ['name' => 'Self-Service']]];
        foreach ($DB->request(['SELECT' => 'id', 'FROM' => Profile::getTable(), 'WHERE' => $where]) as $row) {
            $ids[] = (int) $row['id'];
        }
        return $ids;
    }

    public function getProfileIds(): array
    {
        $ids = json_decode($this->fields['profiles_ids'] ?? '[]', true);
        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    public function showForm($ID, array $options = [])
    {
        global $DB;

        $this->initForm($ID, $options);

        $profiles = [];
        foreach ($DB->request(['SELECT' => ['id', 'name', 'interface'], 'FROM' => Profile::getTable(), 'ORDER' => 'name']) as $row) {
            $label = $row['name'];
            $label .= $row['interface'] === 'helpdesk'
                ? ' (' . __('interface simplificada', 'avisologin') . ')'
                : ' (' . __('interface padrão', 'avisologin') . ')';
            $profiles[(int) $row['id']] = $label;
        }

        $is_new = $this->isNewItem();

        echo "<form name='form' method='post' action='" . self::getFormURL() . "' class='plugin-avisologin-form'>";
        echo "<div class='card'>";
        echo "<div class='card-header'><h3 class='card-title'><i class='ti ti-alert-triangle me-2'></i>"
            . ($is_new ? __('Novo aviso de login', 'avisologin') : htmlspecialchars(Sanitizer::unsanitize((string) $this->fields['name'])))
            . "</h3></div>";
        echo "<div class='card-body'><div class='row'>";

        TemplateRenderer::getInstance()->display('@avisologin/aviso_fields.html.twig', [
            'item'        => $this,
            'modes'       => self::getModes(),
            'profiles'    => $profiles,
            'profile_ids' => $this->getProfileIds(),
            'content'     => RichText::getSafeHtml($this->fields['content'] ?? '', true),
        ]);

        echo "</div></div>";

        echo "<div class='card-footer d-flex justify-content-end gap-2'>";
        echo Html::hidden('_profiles_sent', ['value' => 1]);
        if ($is_new) {
            echo "<button type='submit' name='add' value='1' class='btn btn-primary'><i class='ti ti-plus me-1'></i>" . _x('button', 'Add') . "</button>";
        } else {
            echo Html::hidden('id', ['value' => $this->getID()]);
            echo "<button type='submit' name='purge' value='1' class='btn btn-outline-danger me-auto' "
                . "onclick=\"return confirm('" . addslashes(__('Excluir este aviso definitivamente?', 'avisologin')) . "');\">"
                . "<i class='ti ti-trash me-1'></i>" . _x('button', 'Delete permanently') . "</button>";
            echo "<button type='submit' name='update' value='1' class='btn btn-primary'><i class='ti ti-device-floppy me-1'></i>" . _x('button', 'Save') . "</button>";
        }
        echo "</div>";
        echo "</div>";
        Html::closeForm();

        return true;
    }

    private function prepareCommonInput(array $input, bool $is_add)
    {
        if ($is_add || array_key_exists('name', $input)) {
            if (trim((string) ($input['name'] ?? '')) === '') {
                Session::addMessageAfterRedirect(__('O título é obrigatório.', 'avisologin'), false, ERROR);
                return false;
            }
        }

        if ($is_add || array_key_exists('content', $input)) {
            if (trim(strip_tags(Sanitizer::unsanitize((string) ($input['content'] ?? '')))) === '') {
                Session::addMessageAfterRedirect(__('A mensagem é obrigatória.', 'avisologin'), false, ERROR);
                return false;
            }
        }

        foreach (['begin_date', 'end_date'] as $field) {
            if (array_key_exists($field, $input) && ($input[$field] === '' || $input[$field] === null)) {
                $input[$field] = 'NULL';
            }
        }

        $begin = $input['begin_date'] ?? ($this->fields['begin_date'] ?? null);
        $end   = $input['end_date'] ?? ($this->fields['end_date'] ?? null);
        if (!empty($begin) && $begin !== 'NULL' && !empty($end) && $end !== 'NULL' && strtotime($end) < strtotime($begin)) {
            Session::addMessageAfterRedirect(__('A data final não pode ser anterior à data inicial.', 'avisologin'), false, ERROR);
            return false;
        }

        if (isset($input['_profiles_sent'])) {
            $ids = $input['profiles'] ?? [];
            if (!is_array($ids)) {
                $ids = [$ids];
            }
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            $input['profiles_ids'] = json_encode($ids);
        }
        unset($input['profiles'], $input['_profiles_sent']);

        if (isset($input['display_mode']) && !array_key_exists((int) $input['display_mode'], self::getModes())) {
            $input['display_mode'] = self::MODE_EVERY_LOGIN;
        }

        return $input;
    }

    public function prepareInputForAdd($input)
    {
        return $this->prepareCommonInput($input, true);
    }

    public function prepareInputForUpdate($input)
    {
        return $this->prepareCommonInput($input, false);
    }

    public function cleanDBonPurge()
    {
        global $DB;

        $DB->delete(PluginAvisologinRead::getTable(), ['plugin_avisologin_avisos_id' => $this->getID()]);
    }

    public function rawSearchOptions()
    {
        $tab = [];

        $tab[] = [
            'id'   => 'common',
            'name' => self::getTypeName(1),
        ];

        $tab[] = [
            'id'            => '1',
            'table'         => $this->getTable(),
            'field'         => 'name',
            'name'          => __('Título', 'avisologin'),
            'datatype'      => 'itemlink',
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'            => '2',
            'table'         => $this->getTable(),
            'field'         => 'id',
            'name'          => __('ID'),
            'datatype'      => 'number',
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'       => '3',
            'table'    => $this->getTable(),
            'field'    => 'is_active',
            'name'     => __('Ativo'),
            'datatype' => 'bool',
        ];

        $tab[] = [
            'id'       => '4',
            'table'    => $this->getTable(),
            'field'    => 'begin_date',
            'name'     => __('Exibir a partir de', 'avisologin'),
            'datatype' => 'datetime',
        ];

        $tab[] = [
            'id'       => '5',
            'table'    => $this->getTable(),
            'field'    => 'end_date',
            'name'     => __('Exibir até', 'avisologin'),
            'datatype' => 'datetime',
        ];

        $tab[] = [
            'id'         => '6',
            'table'      => $this->getTable(),
            'field'      => 'display_mode',
            'name'       => __('Modo de exibição', 'avisologin'),
            'datatype'   => 'specific',
            'searchtype' => ['equals', 'notequals'],
        ];

        $tab[] = [
            'id'            => '7',
            'table'         => $this->getTable(),
            'field'         => 'content',
            'name'          => __('Mensagem', 'avisologin'),
            'datatype'      => 'text',
            'htmltext'      => true,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'            => '19',
            'table'         => $this->getTable(),
            'field'         => 'date_mod',
            'name'          => __('Last update'),
            'datatype'      => 'datetime',
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'            => '121',
            'table'         => $this->getTable(),
            'field'         => 'date_creation',
            'name'          => __('Creation date'),
            'datatype'      => 'datetime',
            'massiveaction' => false,
        ];

        return $tab;
    }

    public static function getSpecificValueToDisplay($field, $values, array $options = [])
    {
        if (!is_array($values)) {
            $values = [$field => $values];
        }
        if ($field === 'display_mode') {
            return self::getModes()[(int) $values[$field]] ?? '';
        }
        return parent::getSpecificValueToDisplay($field, $values, $options);
    }

    public static function getSpecificValueToSelect($field, $name = '', $values = '', array $options = [])
    {
        if (!is_array($values)) {
            $values = [$field => $values];
        }
        $options['display'] = false;
        if ($field === 'display_mode') {
            $options['value'] = $values[$field];
            return Dropdown::showFromArray($name, self::getModes(), $options);
        }
        return parent::getSpecificValueToSelect($field, $name, $values, $options);
    }

    public static function getPendingForCurrentUser(): array
    {
        global $DB;

        $users_id = (int) Session::getLoginUserID();
        if ($users_id <= 0 || empty($_SESSION['glpiactiveprofile'])) {
            return [];
        }

        $profiles_id = (int) $_SESSION['glpiactiveprofile']['id'];
        $now         = $_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s');
        $seen        = $_SESSION['plugin_avisologin_seen'] ?? [];

        $iterator = $DB->request([
            'FROM'  => self::getTable(),
            'WHERE' => [
                'is_active' => 1,
                ['OR' => [['begin_date' => null], ['begin_date' => ['<=', $now]]]],
                ['OR' => [['end_date' => null], ['end_date' => ['>=', $now]]]],
            ],
            'ORDER' => ['date_creation ASC', 'id ASC'],
        ]);

        $result = [];
        foreach ($iterator as $row) {
            $profiles = json_decode($row['profiles_ids'] ?? '[]', true);
            $profiles = is_array($profiles) ? array_map('intval', $profiles) : [];

            $applies = empty($profiles)
                ? in_array($profiles_id, self::getHelpdeskProfileIds(), true)
                : in_array($profiles_id, $profiles, true);
            if (!$applies) {
                continue;
            }

            $id = (int) $row['id'];
            if ((int) $row['display_mode'] === self::MODE_UNTIL_CONFIRM) {
                if (PluginAvisologinRead::hasRead($id, $users_id)) {
                    continue;
                }
            } elseif (!empty($seen[$id])) {
                continue;
            }

            $result[$id] = [
                'id'      => $id,
                'title'   => Sanitizer::unsanitize((string) $row['name']),
                'content' => RichText::getSafeHtml($row['content'] ?? ''),
                'mode'    => (int) $row['display_mode'],
            ];
        }

        return $result;
    }
}
