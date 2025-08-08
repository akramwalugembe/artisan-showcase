<?php
/**
 * Simple Router Class
 */
class Router {
    private $routes = [];
    private $notFoundCallback;
    
    public function add($method, $path, $callback) {
        $this->routes[$method][$path] = $callback;
    }
    
    public function notFound($callback) {
        $this->notFoundCallback = $callback;
    }
    
    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $path = rtrim($path, '/');
        
        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $route => $callback) {
                $route = rtrim($route, '/');
                
                // Simple exact match routing
                if ($route === $path) {
                    return call_user_func($callback);
                }
                
                // You can extend this with parameter matching if needed
            }
        }
        
        if ($this->notFoundCallback) {
            call_user_func($this->notFoundCallback);
        } else {
            header("HTTP/1.0 404 Not Found");
            echo "404 Not Found";
        }
    }
}