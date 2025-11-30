// inside class Kernel extends HttpKernel
protected $routeMiddleware = [
    // ... other middleware ...
    'role' => \App\Http\Middleware\RoleMiddleware::class,
];