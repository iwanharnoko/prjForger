<?php

namespace Forger\Core;

class Config
{
    private array $config = [];

    public function __construct(string $configFilePath)
    {
        if (!file_exists($configFilePath)) {
            throw new \Exception("File konfigurasi tidak ditemukan: {$configFilePath}");
        }
        $this->config = json_decode(file_get_contents($configFilePath), true);
    }

    /**
     * Mengambil nilai konfigurasi menggunakan notasi titik (dot notation).
     * Contoh: get('database.driver')
     */
    public function get(string $key, $default = null)
    {
        $keys = explode('.', $key);
        $value = $this->config;
        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }
        return $value;
    }
}