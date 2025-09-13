<?php

namespace Forger\Core;

use DI\Container;

class PluginLoader
{
    private string $pluginsDir;
    private Container $container;
    private EventDispatcher $eventDispatcher;

    public function __construct(Container $container, EventDispatcher $eventDispatcher)
    {
        $this->pluginsDir = ROOT_PATH . '/plugins';
        $this->container = $container;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function loadPlugins()
    {
        echo "<p><strong>Memuat plugins...</strong></p>";
        $plugins = array_filter(glob($this->pluginsDir . '/*'), 'is_dir');

        if (empty($plugins)) {
            echo "<p>Tidak ada plugin yang ditemukan.</p>";
            return;
        }

        foreach ($plugins as $pluginPath) {
            $pluginName = basename($pluginPath);
            echo "<p>- Mendeteksi plugin: {$pluginName}</p>";
            // Nanti di sini kita akan memuat file utama plugin,
            // mendaftarkan service, dan rute-rutenya.
        }
        
        // Pancarkan event setelah semua plugin "dimuat"
        $this->eventDispatcher->dispatch('plugin.load.after', count($plugins));
    }
}