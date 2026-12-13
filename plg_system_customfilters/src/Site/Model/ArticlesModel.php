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
 * This class intentionally delegates all existing query construction to Joomla.
 * Query modifications will be added only after factory substitution is tested.
 */
final class ArticlesModel extends CoreArticlesModel
{
}
