<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

namespace Teeman\Plugin\System\CustomFilters\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\AfterTitleEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\Event\SubscriberInterface;
use Teeman\Plugin\System\CustomFilters\Factory\CustomFiltersMVCFactory;

/**
 * System plugin for database-backed custom-field filtering.
 */
final class CustomFilters extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    /**
     * Subscribe to application lifecycle events.
     *
     * @return array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterRoute'        => 'onAfterRoute',
            'onContentAfterTitle' => 'onContentAfterTitle',
        ];
    }

    /**
     * Replace the com_content MVC factory on configured Category Blog and Category List menu items.
     *
     * @return void
     */
    public function onAfterRoute(): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        if ($app->getInput()->getCmd('option') !== 'com_content') {
            return;
        }

        if ($app->getInput()->getCmd('view') !== 'category') {
            return;
        }

        $activeMenu = $app->getMenu()->getActive();

        if (!$activeMenu || !$this->getConfiguredFieldsForMenuItem((int) $activeMenu->id)) {
            return;
        }

        $layout = $activeMenu->getParams()->get('layout_type') ?: 'list';

        if (!in_array($layout, ['blog', 'list'], true)) {
            return;
        }

        $component = $app->bootComponent('com_content');
        $factory   = new CustomFiltersMVCFactory('\\Joomla\\Component\\Content');
        $factory->setDatabase(Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
        $factory->setDispatcher(Factory::getContainer()->get(\Joomla\Event\DispatcherInterface::class));

        $component->setMVCFactory($factory);
    }

    /**
     * Add the filter controls after the category title.
     *
     * @param   AfterTitleEvent  $event  Content event.
     *
     * @return void
     */
    public function onContentAfterTitle(AfterTitleEvent $event): void
    {
        if ($event->getArgument('context') !== 'com_content.categories') {
            return;
        }

        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        $activeMenu = $app->getMenu()->getActive();

        if (!$activeMenu) {
            return;
        }

        $fields = $this->getConfiguredFieldsForMenuItem((int) $activeMenu->id);

        $layout = $activeMenu->getParams()->get('layout_type') ?: 'list';

        if (!$fields || !in_array($layout, ['blog', 'list'], true)) {
            return;
        }

        $categoryId = (int) ($activeMenu->query['id'] ?? 0);

        if ($categoryId < 1) {
            return;
        }

        $db       = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $selected = [];
        $filters  = [];

        foreach ($fields as $fieldId) {
            $fieldQuery = $db->createQuery()
                ->select($db->quoteName(['title', 'alias', 'fieldparams', 'access']))
                ->from($db->quoteName('#__fields'))
                ->where($db->quoteName('id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName('context') . ' = ' . $db->quote('com_content.article'))
                ->where($db->quoteName('state') . ' = 1');

            $db->setQuery($fieldQuery);
            $field = $db->loadAssoc();

            if (!$field || !$field['title']) {
                continue;
            }

            $user       = $app->getIdentity();
            $viewLevels = array_map('intval', $user->getAuthorisedViewLevels());

            if (!in_array((int) $field['access'], $viewLevels, true)) {
                continue;
            }

            $fieldParams = json_decode($field['fieldparams'], true) ?: [];
            $optionLabels = [];

            foreach ($fieldParams['options'] ?? [] as $option) {
                if (!is_array($option) || !isset($option['value'], $option['name'])) {
                    continue;
                }

                $optionLabels[(string) $option['value']] = Text::_((string) $option['name']);
            }

            $viewLevels = $viewLevels ?: [1];
            $now        = $db->quote(Factory::getDate()->toSql());
            $menuLanguage = (string) ($activeMenu->language ?? '*');

            $valuesQuery = $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName('fv.value'))
                ->from($db->quoteName('#__fields_values', 'fv'))
                ->join('INNER', $db->quoteName('#__content', 'a'), $db->quoteName('a.id') . ' = ' . $db->quoteName('fv.item_id'))
                ->where($db->quoteName('fv.field_id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName('a.catid') . ' = ' . $categoryId)
                ->where($db->quoteName('fv.value') . ' <> ' . $db->quote(''))
                ->where($db->quoteName('a.state') . ' = 1')
                ->where($db->quoteName('a.access') . ' IN (' . implode(',', $viewLevels) . ')')
                ->where($menuLanguage === '*' ? '1 = 1' : $db->quoteName('a.language') . ' IN (' . $db->quote($menuLanguage) . ', ' . $db->quote('*') . ')')
                ->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= ' . $now . ')')
                ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= ' . $now . ')')
                ->order($db->quoteName('fv.value') . ' ASC');

            $db->setQuery($valuesQuery);
            $values = $db->loadColumn();

            if (!$values) {
                continue;
            }

            $current = $app->getInput()->get($field['alias'], [], 'array');

            if (!is_array($current)) {
                $current = [$current];
            }

            $current = array_values(array_filter(
                array_map(static fn ($value): string => is_scalar($value) ? (string) $value : '', $current),
                static fn (string $value): bool => $value !== ''
            ));

            $options = [];

            foreach ($values as $index => $value) {
                $value = (string) $value;

                $options[] = [
                    'id'       => 'custom-filter-' . $fieldId . '-' . $index,
                    'value'    => $value,
                    'label'    => $optionLabels[$value] ?? $value,
                    'selected' => in_array($value, $current, true),
                ];
            }

            $filters[] = [
                'id'      => (int) $fieldId,
                'alias'   => $field['alias'],
                'title'   => $field['title'],
                'options' => $options,
            ];
        }

        if (!$filters) {
            return;
        }

        $displayData = [
            'filters'   => $filters,
            'action'    => Route::_('index.php?Itemid=' . (int) $activeMenu->id),
            'categoryId' => (int) $app->getInput()->getInt('id'),
            'menuItemId' => (int) $activeMenu->id,
            'layout'     => $layout === 'blog' ? 'blog' : '',
            'clearUrl'   => Route::_('index.php?option=com_content&view=category'
                . ($layout === 'blog' ? '&layout=blog' : '')
                . '&id=' . (int) $app->getInput()->getInt('id') . '&Itemid=' . (int) $activeMenu->id),
        ];

        ob_start();
        include PluginHelper::getLayoutPath('system', 'customfilters', 'default');
        $html = ob_get_clean();

        $event->addResult($html);
    }

    /**
     * Return the configured field IDs for a menu item.
     *
     * @param   int  $menuItemId  Menu item ID.
     *
     * @return int[]
     */
    private function getConfiguredFieldsForMenuItem(int $menuItemId): array
    {
        $rules = $this->normaliseConfigValue($this->params->get('rules', []));

        if (!is_array($rules)) {
            return [];
        }

        foreach ($rules as $rule) {
            if (!is_array($rule) || (int) ($rule['menuitem'] ?? 0) !== $menuItemId) {
                continue;
            }

            $fields = $rule['fields'] ?? [];

            if (is_string($fields)) {
                $decoded = json_decode($fields, true);
                $fields  = is_array($decoded) ? $decoded : explode(',', $fields);
            }

            if (!is_array($fields)) {
                return [];
            }

            return array_values(array_filter(array_unique(array_map('intval', $fields))));
        }

        return [];
    }

    /**
     * Convert nested Registry objects and arrays into a consistent array structure.
     *
     * @param   mixed  $value  Stored configuration value.
     *
     * @return mixed
     */
    private function normaliseConfigValue(mixed $value): mixed
    {
        if (is_object($value)) {
            $value = get_object_vars($value);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->normaliseConfigValue($item);
            }
        }

        return $value;
    }
}
