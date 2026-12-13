<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

namespace Teeman\\Plugin\\System\\CustomFilters\\Extension;

defined('_JEXEC') or die;

use Joomla\\CMS\\Event\\Content\\AfterTitleEvent;
use Joomla\\CMS\\Factory;
use Joomla\\CMS\\Language\\Text;
use Joomla\\CMS\\Plugin\\CMSPlugin;
use Joomla\\CMS\\Router\\Route;
use Joomla\\Event\\SubscriberInterface;
use Teeman\\Plugin\\System\\CustomFilters\\Factory\\CustomFiltersMVCFactory;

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
     * Replace the com_content MVC factory on configured Category Blog menu items.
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

        if ($activeMenu->getParams()->get('layout_type') !== 'blog') {
            return;
        }

        $component = $app->bootComponent('com_content');
        $factory   = new CustomFiltersMVCFactory('\\\\Joomla\\\\Component\\\\Content');
        $factory->setDatabase(Factory::getContainer()->get(\\Joomla\\Database\\DatabaseInterface::class));
        $factory->setDispatcher(Factory::getContainer()->get(\\Joomla\\Event\\DispatcherInterface::class));

        $component->setMVCFactory($factory);
    }

    /**
     * Add the filter controls after the Category Blog title.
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

        if (!$fields || $activeMenu->getParams()->get('layout_type') !== 'blog') {
            return;
        }

        $categoryId = (int) ($activeMenu->query['id'] ?? 0);

        if ($categoryId < 1) {
            return;
        }

        $db       = Factory::getContainer()->get(\\Joomla\\Database\\DatabaseInterface::class);
        $selected = $app->getInput()->get('cf', [], 'array');
        $html     = '<form class="com-content-custom-filters" method="get" action="">';
        $html    .= '<input type="hidden" name="option" value="com_content">';
        $html    .= '<input type="hidden" name="view" value="category">';
        $html    .= '<input type="hidden" name="layout" value="blog">';
        $html    .= '<input type="hidden" name="id" value="' . (int) $app->getInput()->getInt('id') . '">';
        $html    .= '<input type="hidden" name="Itemid" value="' . (int) $activeMenu->id . '">';
        $html    .= '<div class="row g-3 align-items-end">';

        foreach ($fields as $fieldId) {
            $fieldQuery = $db->createQuery()
                ->select($db->quoteName(['title', 'fieldparams']))
                ->from($db->quoteName('#__fields'))
                ->where($db->quoteName('id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName('context') . ' = ' . $db->quote('com_content.article'))
                ->where($db->quoteName('state') . ' = 1');

            $db->setQuery($fieldQuery);
            $field = $db->loadAssoc();

            if (!$field || !$field['title']) {
                continue;
            }

            $fieldTitle  = $field['title'];
            $fieldParams = json_decode($field['fieldparams'], true) ?: [];
            $optionLabels = [];

            foreach ($fieldParams['options'] ?? [] as $option) {
                if (!is_array($option) || !isset($option['value'], $option['name'])) {
                    continue;
                }

                $optionLabels[(string) $option['value']] = Text::_((string) $option['name']);
            }

            $user       = $app->getIdentity();
            $viewLevels = array_map('intval', $user->getAuthorisedViewLevels());
            $viewLevels = $viewLevels ?: [1];
            $now        = $db->quote(Factory::getDate()->toSql());

            $valuesQuery = $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName('fv.value'))
                ->from($db->quoteName('#__fields_values', 'fv'))
                ->join('INNER', $db->quoteName('#__content', 'a'), $db->quoteName('a.id') . ' = ' . $db->quoteName('fv.item_id'))
                ->where($db->quoteName('fv.field_id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName('a.catid') . ' = ' . $categoryId)
                ->where($db->quoteName('fv.value') . ' <> ' . $db->quote(''))
                ->where($db->quoteName('a.state') . ' = 1')
                ->where($db->quoteName('a.access') . ' IN (' . implode(',', $viewLevels) . ')')
                ->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= ' . $now . ')')
                ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= ' . $now . ')')
                ->order($db->quoteName('fv.value') . ' ASC');

            $db->setQuery($valuesQuery);
            $values = $db->loadColumn();

            if (!$values) {
                continue;
            }

            $current = $selected[$fieldId] ?? [];

            if (!is_array($current)) {
                $current = [$current];
            }

            $current = array_values(array_filter(
                array_map(static fn ($value): string => is_scalar($value) ? (string) $value : '', $current),
                static fn (string $value): bool => $value !== ''
            ));

            $html .= '<fieldset class="col-sm-6 col-lg-3">';
            $html .= '<legend class="fs-6">' . htmlspecialchars($fieldTitle, ENT_QUOTES, 'UTF-8') . '</legend>';
            $html .= '<div class="d-flex flex-column gap-1">';

            foreach ($values as $index => $value) {
                $value        = (string) $value;
                $label        = $optionLabels[$value] ?? $value;
                $isSelected   = in_array($value, $current, true);
                $controlId    = 'custom-filter-' . $fieldId . '-' . $index;
                $escapedValue = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                $escapedLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

                $html .= '<div class="form-check">';
                $html .= '<input class="form-check-input" type="checkbox" id="' . $controlId . '" name="cf[' . $fieldId . '][]" value="' . $escapedValue . '"' . ($isSelected ? ' checked' : '') . '>';
                $html .= '<label class="form-check-label" for="' . $controlId . '">' . $escapedLabel . '</label>';
                $html .= '</div>';
            }

            $html .= '</div></fieldset>';
        }

        $html .= '<div class="col-auto d-flex gap-2">';
        $html .= '<button type="submit" class="btn btn-primary">' . Text::_('PLG_SYSTEM_CUSTOMFILTERS_APPLY') . '</button>';
        $clearUrl = Route::_('index.php?option=com_content&view=category&layout=blog&id=' . (int) $app->getInput()->getInt('id') . '&Itemid=' . (int) $activeMenu->id);
        $html .= '<a class="btn btn-outline-secondary" href="' . htmlspecialchars($clearUrl, ENT_QUOTES, 'UTF-8') . '">' . Text::_('PLG_SYSTEM_CUSTOMFILTERS_CLEAR') . '</a>';
        $html .= '</div></div></form>';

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
