<?php

declare(strict_types=1);
namespace professionalweb\IntegrationHub\IntegrationHub\Traits;

use professionalweb\IntegrationHub\IntegrationHubCommon\Interfaces\EventData;

/**
 * Trait for objects can handle events
 * @package App\Traits
 */
trait HandleEvents
{
    /**
     * Callbacks
     */
    private static array $listeners = [];

    /**
     * Add callback
     */
    public static function on(string $event, callable $callBack): void
    {
        self::$listeners[$event][] = $callBack;
    }

    /**
     * Fire event
     */
    public function fire(string $event, EventData $eventObject): void
    {
        if (isset(self::$listeners[$event])) {
            foreach (self::$listeners[$event] as $callback) {
                $callback($eventObject, $this);
            }
        }
    }
}