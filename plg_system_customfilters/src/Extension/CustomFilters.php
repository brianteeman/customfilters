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

use Joomla\\CMS\\Factory;
use Joomla\\CMS\\Plugin\\CMSPlugin;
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
            'onAfterRoute' => 'onAfterRoute',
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

        if (!$activeMenu || !$this->isConfiguredMenuItem((int) $activeMenu->id)) {
            return;
        }

        $menuParams = $activeMenu->getParams();

        if ($menuParams->get('layout_type') !== 'blog') {
            return;
        }

        $component = $app->bootComponent('com_content');
        $factory = new CustomFiltersMVCFactory('\\\\Joomla\\\\Component\\\\Content');
        $factory->setDatabase(Factory::getContainer()->get(\\Joomla\\Database\\DatabaseInterface::class));
        $factory->setDispatcher(Factory::getContainer()->get(\\Joomla\\Event\\DispatcherInterface::class));

        $component->setMVCFactory($factory);
    }

    /**
     * Check whether the active menu item is selected in the plugin parameters.
     *
     * @param   int  $menuItemId  Active menu item ID.
     *
     * @return bool
     */
    private function isConfiguredMenuItem(int $menuItemId): bool
    {
        return in_array($menuItemId, $this->getConfiguredIds('menu_items'), true);
    }

    /**
     * Return a normalised list of integer IDs from a multiple-select parameter.
     *
     * @param   string  $parameter  Parameter name.
     *
     * @return int[]
     */
    private function getConfiguredIds(string $parameter): array
    {
        $value = $this->params->get($parameter, []);

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                $value = $decoded;
            } else {
                $value = explode(',', $value);
            }
        }

        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $value)));
    }
}
