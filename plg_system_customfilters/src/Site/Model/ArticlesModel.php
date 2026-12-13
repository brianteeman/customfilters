<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

namespace Teeman\\Plugin\\System\\CustomFilters\\Site\\Model;

defined('_JEXEC') or die;

use Joomla\\Component\\Content\\Site\\Model\\ArticlesModel as CoreArticlesModel;

/**
 * Extension point for applying custom-field filters to Joomla article queries.
 */
final class ArticlesModel extends CoreArticlesModel
{
    /**
     * Confirm that Joomla is using the replacement model.
     *
     * @return mixed
     */
    protected function getListQuery()
    {
        if (!headers_sent()) {
            header('X-Custom-Filters-Model: reached');
        }

        return parent::getListQuery();
    }
}
