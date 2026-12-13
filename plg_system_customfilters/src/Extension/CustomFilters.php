<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  System.customfilters
 *
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

namespace Teeman\Plugin\System\CustomFilters\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Teeman\Plugin\System\CustomFilters\Factory\CustomFiltersMVCFactory;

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
            'onAfterInitialise' => 'onAfterInitialise',
        ];
    }

    /**
     * Replace the com_content MVC factory for the current frontend request.
     *
     * The component is booted here so its original factory is available. The
     * replacement factory changes only resolution of the Site Articles model.
     *
     * @return void
     */
    public function onAfterInitialise(): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site') || $app->getInput()->getCmd('option') !== 'com_content') {
            return;
        }

        $view = $app->getInput()->getCmd('view');

        if ($view !== 'category') {
            return;
        }

        $component = $app->bootComponent('com_content');
        $originalFactory = $component->getMVCFactory();

        $factory = new CustomFiltersMVCFactory('\\Joomla\\Component\\Content');
        $factory->setDatabase(Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class));
        $factory->setDispatcher(Factory::getContainer()->get(\Joomla\Event\DispatcherInterface::class));

        $component->setMVCFactory($factory);
    }
}
