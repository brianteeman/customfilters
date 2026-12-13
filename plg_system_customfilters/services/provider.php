<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Teeman\Plugin\System\CustomFilters\Extension\CustomFilters;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(CustomFilters::class, function (Container $container) {
                $plugin = new CustomFilters((array) PluginHelper::getPlugin('system', 'customfilters'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            })
        );
    }
};
