<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modular API Route Loader (v1)
|--------------------------------------------------------------------------
| Each module in app/Modules/<ModuleName>/ owns its own routes.php file.
*/
Route::prefix('v1')->group(function (): void {
    foreach (glob(app_path('Modules/*/routes.php')) ?: [] as $routeFile) {
        require $routeFile;
    }
});
