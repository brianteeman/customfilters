<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

namespace Teeman\Plugin\System\CustomFilters\Factory;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Factory\MVCFactory;

/**
 * MVC factory that substitutes the frontend Articles model.
 *
 * All normal object construction and dependency injection remains in Joomla's
 * MVCFactory. Only class resolution for the Site Articles model is changed.
 */
final class CustomFiltersMVCFactory extends MVCFactory
{
    /**
     * Resolve the custom Articles model for the site client.
     *
     * @param   string  $suffix  Class suffix requested by Joomla.
     * @param   string  $prefix  Client prefix.
     *
     * @return string|null
     */
    protected function getClassName(string $suffix, string $prefix)
    {
        if ($prefix === 'Site' && $suffix === 'Model\\ArticlesModel') {
            return \Teeman\Plugin\System\CustomFilters\Site\Model\ArticlesModel::class;
        }

        return parent::getClassName($suffix, $prefix);
    }
}
