<?php

use Illuminate\Support\Facades\Route;

/*
| Versioned API surface.
|
| The version prefix (`api/v1`) is applied once in bootstrap/app.php via
| `apiPrefix`, so module route files stay version-agnostic. Modules only
| declare their own paths; registration happens here, not in module
| RouteServiceProviders, to keep a single versioned entry point.
*/
Route::name('api.')->group(function (): void {
    require base_path('Modules/Product/routes/api.php');
    require base_path('Modules/Order/routes/api.php');
    require base_path('Modules/Payment/routes/api.php');
    require base_path('Modules/User/routes/api.php');
    require base_path('Modules/Delivery/routes/api.php');
});
