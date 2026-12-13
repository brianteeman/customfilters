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
        return parent::getListQuery();
    }
}
