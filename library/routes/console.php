<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

Artisan::command('library:admin {username}',function(){
    $password=$this->secret('New administrator password (12 characters minimum)');
    if(strlen($password)<12){ $this->error('Password is too short.'); return 1; }
    $name=$this->argument('username');
    DB::table('admins')->insert(['name'=>$name,'username'=>$name,'password'=>Hash::make($password),'role'=>'super_admin']);
    $this->info('Administrator created.');
});

Artisan::command('library:overdue',function(){
    require_once resource_path('views/admin/includes/overdue_notification_handler.php');
    $this->info('Notifications sent: '.send_overdue_notifications(\App\AdminDatabase::connection()));
});