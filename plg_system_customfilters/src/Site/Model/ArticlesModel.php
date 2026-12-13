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
     * Build the article query, including any active custom-field filters.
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

        $params  = new Registry($plugin->params);
        $fieldIds = $this->normaliseIds($params->get('field_ids', []));

        if (!$fieldIds) {
            return $query;
        }

        $requestedFilters = Factory::getApplication()->getInput()->get('cf', [], 'array');

        if (!is_array($requestedFilters)) {
            return $query;
        }

        foreach ($fieldIds as $fieldId) {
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
     * Add the active custom-field filters to Joomla's pagination URLs.
     *
     * Joomla only carries a defined set of request variables into pagination
     * links by default. The custom "cf" parameter must be added explicitly.
     *
     * @return \\Joomla\\CMS\\Pagination\\Pagination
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
     * Normalise a Joomla multiple-select parameter into integer IDs.
     *
     * @param   mixed  $value  Stored parameter value.
     *
     * @return int[]
     */
    private function normaliseIds($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value   = is_array($decoded) ? $decoded : explode(',', $value);
        }

        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $value)));
    }
}
