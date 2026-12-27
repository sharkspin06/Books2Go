<?php
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/',[LibraryController::class,'index']);
Route::get('/index.php',[LibraryController::class,'index']);
Route::get('/help.php',fn()=>view('help',['categories'=>DB::table('categories')->orderBy('category')->pluck('category')]));
Route::get('/policies.php',fn()=>view('policies',['settings'=>DB::table('settings')->pluck('content','type')]));
Route::get('/checkout.php',[LibraryController::class,'checkout']);
foreach(['add_to','update','remove','clear'] as $action){
    Route::post("/{$action}_cart.php",[LibraryController::class,'cart'])->name($action)->block();
}
Route::post('/validate_libhub_id.php',[LibraryController::class,'school'])->middleware('throttle:30,1');
Route::post('/process_checkout.php',[LibraryController::class,'submit'])->block();

Route::prefix('admin')->group(function(){
    Route::view('login.php','login');
    Route::post('login.php',[AdminSessionController::class,'login'])->middleware('throttle:8,1');
    Route::post('logout.php',[AdminSessionController::class,'logout']);
    Route::redirect('/','/admin/dashboard.php');
    foreach([
        'GET|POST|PUT|DELETE'=>['update_categories','update_classifications'],
        'GET'=>['admin','dashboard','books','users','borrowing_history','adjustment','notification','get_book','get_admin'],
        'POST'=>['add_book','update_book','delete_book','delete_admin','reset_admin_password','update_admin','send_overdue_notification','update_borrowing_status'],
        'GET|POST'=>['profile','schools','update_settings','update_mailer_settings','update_borrowing_limits']
    ] as $methods=>$pages){
        foreach($pages as $page) Route::match(explode('|',$methods),"$page.php",AdminController::class)->name("admin.$page");
    }
});
