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

use Joomla\CMS\Factory;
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

        $params = new Registry($plugin->params);
        $input  = Factory::getApplication()->getInput();
        $itemId = $input->getInt('Itemid');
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

        $requestedFilters = $input->get('cf', [], 'array');

        if (!is_array($requestedFilters)) {
            return $query;
        }

        $viewLevels = array_map('intval', Factory::getApplication()->getIdentity()->getAuthorisedViewLevels());
        $viewLevels = $viewLevels ?: [1];

        foreach ($fieldIds as $fieldId) {
            $fieldQuery = $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__fields'))
                ->where($db->quoteName('id') . ' = ' . (int) $fieldId)
                ->where($db->quoteName('context') . ' = ' . $db->quote('com_content.article'))
                ->where($db->quoteName('state') . ' = 1')
                ->where($db->quoteName('type') . ' IN (' . $db->quote('list') . ', ' . $db->quote('checkboxes') . ')')
                ->where($db->quoteName('access') . ' IN (' . implode(',', $viewLevels) . ')');

            $db->setQuery($fieldQuery);

            if (!$db->loadResult()) {
                continue;
            }

            $values = $requestedFilters[$fieldId] ?? [];

            if (!is_array($values)) {
                $values = [$values];
            }

            $values = array_values(array_unique(array_filter(
                array_map(
                    static fn ($value): string => is_scalar($value) ? trim((string) $value) : '',
                    $values
                ),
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
        $filters    = Factory::getApplication()->getInput()->get('cf', [], 'array');

        if (is_array($filters)) {
            $pagination->setAdditionalUrlParam('cf', $filters);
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
