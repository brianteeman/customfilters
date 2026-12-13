<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

namespace Teeman\Plugin\System\CustomFilters\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\Content\Site\Model\ArticlesModel as CoreArticlesModel;
use Joomla\Registry\Registry;

/**
 * Applies configured custom-field filters to Joomla article queries.
 */
final class ArticlesModel extends CoreArticlesModel
{
    /**
     * Build the article query, including active custom-field filters.
     *
     * @return mixed
     */
    protected function getListQuery()
    {
        $query = parent::getListQuery();
        $db    = $this->getDatabase();

        $plugin = PluginHelper::getPlugin('system', 'customfilters');

        if (!$plugin) {
            return $query;
        }

        $params     = new Registry($plugin->params);
        $app        = Factory::getApplication();
        $input      = $app->getInput();
        $activeMenu = $app->getMenu()->getActive();
        $itemId     = $input->getInt('Itemid', (int) ($activeMenu->id ?? 0));
        $rules  = $this->normaliseConfigValue($params->get('rules', []));

        if (!$itemId || !is_array($rules)) {
            return $query;
        }

        $fieldIds = [];

        foreach ($rules as $rule) {
            if (!is_array($rule) || (int) ($rule['menuitem'] ?? 0) !== $itemId) {
                continue;
            }

            $fieldIds = $rule['fields'] ?? [];

            if (is_string($fieldIds)) {
                $decoded  = json_decode($fieldIds, true);
                $fieldIds = is_array($decoded) ? $decoded : explode(',', $fieldIds);
            }

            break;
        }

        if (!is_array($fieldIds)) {
            return $query;
        }

        $fieldIds = array_values(array_filter(array_unique(array_map('intval', $fieldIds))));

        if (!$fieldIds) {
            return $query;
        }

        $viewLevels = array_map('intval', Factory::getApplication()->getIdentity()->getAuthorisedViewLevels());
        $viewLevels = $viewLevels ?: [1];

        foreach ($fieldIds as $fieldId) {
            $fieldQuery = $db->createQuery()
                ->select($db->quoteName(['name', 'fieldparams']))
                ->from($db->quoteName('#__fields'))
                ->where($db->quoteName('id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName('context') . ' = ' . $db->quote('com_content.article'))
                ->where($db->quoteName('state') . ' = 1')
                ->where($db->quoteName('type') . ' IN (' . $db->quote('list') . ', ' . $db->quote('checkboxes') . ')')
                ->where($db->quoteName('access') . ' IN (' . implode(',', $viewLevels) . ')');

            $db->setQuery($fieldQuery);

            $field = $db->loadAssoc();

            if (!$field || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $field['name'])) {
                continue;
            }

            $rawValues = $input->get($field['name'], '', 'string');
            $tokens    = is_string($rawValues) ? explode(',', $rawValues) : [];
            $options   = json_decode($field['fieldparams'], true)['options'] ?? [];
            $valueMap  = [];

            foreach ($options as $option) {
                if (!is_array($option) || !isset($option['value'], $option['name'])) {
                    continue;
                }

                $token = ApplicationHelper::stringURLSafe(Text::_((string) $option['name']));

                if ($token !== '') {
                    $valueMap[$token] = (string) $option['value'];
                }
            }

            $values = array_values(array_unique(array_filter(
                array_map(static fn ($token) => $valueMap[$token] ?? '', $tokens),
                static fn (string $value): bool => $value !== ''
            )));

            if (!$values) {
                continue;
            }

            $alias = 'cf_' . $fieldId;

            $subQuery = $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__fields_values', $alias))
                ->where($db->quoteName($alias . '.item_id') . ' = ' . $db->quoteName('a.id'))
                ->where($db->quoteName($alias . '.field_id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName($alias . '.value') . ' IN (' . implode(',', array_map([$db, 'quote'], $values)) . ')');

            $query->where('EXISTS (' . $subQuery . ')');
        }

        return $query;
    }

    /**
     * Add active custom-field filters to Joomla's pagination URLs.
     *
     * @return \Joomla\CMS\Pagination\Pagination
     */
    public function getPagination()
    {
        $pagination = parent::getPagination();
        $app        = Factory::getApplication();
        $input      = $app->getInput();
        $plugin     = PluginHelper::getPlugin('system', 'customfilters');

        if (!$plugin) {
            return $pagination;
        }

        $params     = new Registry($plugin->params);
        $activeMenu = $app->getMenu()->getActive();
        $itemId     = $input->getInt('Itemid', (int) ($activeMenu->id ?? 0));
        $rules  = $this->normaliseConfigValue($params->get('rules', []));

        if (!$itemId || !is_array($rules)) {
            return $pagination;
        }

        $fieldIds = [];

        foreach ($rules as $rule) {
            if (is_array($rule) && (int) ($rule['menuitem'] ?? 0) === $itemId) {
                $fieldIds = $rule['fields'] ?? [];

                if (is_string($fieldIds)) {
                    $decoded  = json_decode($fieldIds, true);
                    $fieldIds = is_array($decoded) ? $decoded : explode(',', $fieldIds);
                }

                break;
            }
        }

        if (!is_array($fieldIds)) {
            return $pagination;
        }

        $db         = $this->getDatabase();
        $viewLevels = array_map('intval', $app->getIdentity()->getAuthorisedViewLevels());
        $viewLevels = $viewLevels ?: [1];

        foreach (array_unique(array_map('intval', $fieldIds)) as $fieldId) {
            $fieldQuery = $db->createQuery()
                ->select($db->quoteName('name'))
                ->from($db->quoteName('#__fields'))
                ->where($db->quoteName('id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName('context') . ' = ' . $db->quote('com_content.article'))
                ->where($db->quoteName('state') . ' = 1')
                ->where($db->quoteName('type') . ' IN (' . $db->quote('list') . ', ' . $db->quote('checkboxes') . ')')
                ->where($db->quoteName('access') . ' IN (' . implode(',', $viewLevels) . ')');

            $db->setQuery($fieldQuery);
            $fieldName = (string) $db->loadResult();

            if ($fieldName === '' || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $fieldName)) {
                continue;
            }

            $rawValues = $input->get($fieldName, '', 'string');
            $values    = is_string($rawValues) ? array_values(array_filter(explode(',', $rawValues), static fn ($value) => $value !== '')) : [];

            if ($values) {
                $pagination->setAdditionalUrlParam($fieldName, implode(',', $values));
            }
        }

        return $pagination;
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
