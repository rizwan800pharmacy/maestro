<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Artisan;


Route::get('/', function () {
    return view('welcome');

// \App\Models\User::create([
// 'name' => 'Admin',
// 'email' => 'admin@800pharmacy.ae',
// 'password' => bcrypt('StrongPassword!'),
// ]);


});


Route::post('/login',  [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

Route::get('/clear-cache', function () {
	$output = [];
    Artisan::call('cache:clear');
	$output['cache'] = Artisan::output(); 

    Artisan::call('route:clear');
    $output['route'] = Artisan::output();

    Artisan::call('view:clear');
    $output['view'] = Artisan::output();
    // Artisan::call('route:clear');
    // Artisan::call('view:clear');
    // Artisan::call('config:clear');

    return response()->json([
        'status' => 'success',
    	'data' => $output,
        'message' => 'Cache cleared successfully.',
    ]);
});