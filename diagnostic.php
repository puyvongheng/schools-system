<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$urls = [
    ['DELETE', 'students'],
];

foreach ($urls as $item) {
    [$method, $path] = $item;
    try {
        $request = Request::create($path, $method);
        $route = Route::getRoutes()->match($request);
        echo "Match: {$method} {$path} -> Name: ".$route->getName().', Action: '.$route->getActionName()."\n";
    } catch (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e) {
        echo "Match failed: {$method} {$path} -> MethodNotAllowed (Supported: ".implode(', ', $e->getHeaders()).")\n";
        print_r($e->getHeaders());
    } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
        echo "Match failed: {$method} {$path} -> NotFound\n";
    } catch (\Exception $e) {
        echo "Match failed: {$method} {$path} -> Error: ".$e->getMessage()."\n";
    }
}
