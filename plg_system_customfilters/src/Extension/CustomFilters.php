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

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

/**
 * System plugin for database-backed custom-field filtering.
 *
 * The initial implementation deliberately does not alter Joomla's model factory.
 * That interception strategy must first be proven in a local Joomla 6.2 test
 * installation before query filtering is implemented.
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
     * Initial lifecycle hook used by the proof-of-concept investigation.
     *
     * No container or component service is modified at this stage.
     *
     * @return void
     */
    public function onAfterInitialise(): void
    {
        // Intentionally empty until the MVC factory interception is verified.
    }
}
