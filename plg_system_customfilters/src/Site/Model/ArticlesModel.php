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

use Joomla\Component\Content\Site\Model\ArticlesModel as CoreArticlesModel;

/**
 * Extension point for applying custom-field filters to Joomla article queries.
 *
 * The diagnostic message confirms that Joomla has instantiated this replacement
 * model and reached its query builder. It can be removed after the factory test.
 */
final class ArticlesModel extends CoreArticlesModel
{
    /**
     * Confirm that the replacement model is building the article query.
     *
     * @return mixed
     */
    protected function getListQuery()
    {
        error_log('[Custom Filters] Replacement ArticlesModel::getListQuery() reached.');

        return parent::getListQuery();
    }
}
