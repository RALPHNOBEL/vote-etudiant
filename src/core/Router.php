<?php
namespace App\Core;

class Router
{
    private $routes = [];
    private $params = [];

    public function get($path, $action, $middlewares = [])
    {
        $this->addRoute('GET', $path, $action, $middlewares);
    }

    public function post($path, $action, $middlewares = [])
    {
        $this->addRoute('POST', $path, $action, $middlewares);
    }

    private function addRoute($method, $path, $action, $middlewares)
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'action' => $action,
            'middlewares' => $middlewares
        ];
    }

    public function dispatch($method, $uri)
    {
        // Nettoyer l'URI
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = rtrim($uri, '/');
        if (empty($uri)) {
            $uri = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            // Vérifier si la route correspond avec des paramètres
            $pattern = $this->convertToPattern($route['path']);
            if (preg_match($pattern, $uri, $matches)) {
                // Extraire les paramètres nommés
                array_shift($matches);
                $this->params = $matches;

                // Exécuter les middlewares
                foreach ($route['middlewares'] as $middleware) {
                    if (class_exists($middleware)) {
                        $middlewareInstance = new $middleware();
                        if (method_exists($middlewareInstance, 'handle')) {
                            $middlewareInstance->handle();
                        }
                    }
                }

                // Exécuter l'action du contrôleur
                $this->executeAction($route['action']);
                return;
            }
        }

        // Route non trouvée
        http_response_code(404);
        echo "404 - Page non trouvée";
    }

    private function convertToPattern($path)
    {
        // Remplacer les paramètres {id} par des regex
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function executeAction($action)
    {
        list($controllerName, $methodName) = explode('@', $action);
        $controllerClass = "App\\Controllers\\{$controllerName}";
        
        if (!class_exists($controllerClass)) {
            throw new \Exception("Contrôleur {$controllerClass} non trouvé");
        }

        $controller = new $controllerClass();
        if (!method_exists($controller, $methodName)) {
            throw new \Exception("Méthode {$methodName} non trouvée dans {$controllerClass}");
        }

        // Appeler la méthode avec les paramètres
        call_user_func_array([$controller, $methodName], $this->params);
    }
}