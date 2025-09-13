<?php

namespace Forger\Core;

class Router
{
    private array $routes = [];

    public function add(string $method, string $uri, $handler)
    {
        $this->routes[] = [
            'uri' => $uri,
            'handler' => $handler,
            'method' => $method,
        ];
    }

    /**
     * METODE BARU: Mencocokkan request dengan rute yang terdaftar.
     *
     * @param string $method Metode HTTP dari request.
     * @param string $uri URI dari request.
     * @return mixed|null Handler dari rute yang cocok, atau null jika tidak ada yang cocok.
     */
    public function match(string $method, string $uri)
    {
        foreach ($this->routes as $route) {
            // Untuk saat ini, kita lakukan pencocokan sederhana.
            // Logika yang lebih kompleks (misal: dengan parameter {id}) akan dikembangkan nanti.
            if ($route['method'] === $method && $route['uri'] === $uri) {
                return $route['handler'];
            }
        }

        return null; // Tidak ada rute yang cocok
    }
        
    public function get(string $uri, $handler)
    {
        $this->add('GET', $uri, $handler);
    }

    public function post(string $uri, $handler)
    {
        $this->add('POST', $uri, $handler);
    }

    public function dispatch()
    {
        $uri = parse_url($_SERVER['REQUEST_URI'])['path'];
        $method = $_SERVER['REQUEST_METHOD'];

        foreach ($this->routes as $route) {
            if ($route['uri'] === $uri && $route['method'] === $method) {
                // Jika rute ditemukan, panggil handler-nya
                return call_user_func($route['handler']);
            }
        }

        // Jika tidak ada rute yang cocok
        http_response_code(404);
        echo "404 Not Found";
    }
}