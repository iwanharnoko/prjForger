<?php

namespace Forger\Core;

class EventDispatcher
{
    private array $listeners = [];

    /**
     * Mendaftarkan sebuah listener untuk sebuah event.
     */
    public function listen(string $eventName, callable $listener)
    {
        $this->listeners[$eventName][] = $listener;
    }

    /**
     * Memancarkan sebuah event ke semua listener yang terdaftar.
     */
    public function dispatch(string $eventName, $payload = null)
    {
        if (!isset($this->listeners[$eventName])) {
            return;
        }

        foreach ($this->listeners[$eventName] as $listener) {
            call_user_func($listener, $payload);
        }
    }
}