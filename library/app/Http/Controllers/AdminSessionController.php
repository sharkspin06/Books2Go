<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminSessionController extends Controller {
    public function login(Request $request){
        $admin=DB::table('admins')->where('username',(string)$request->string('username'))->first();
        if(!$admin || !password_verify((string)$request->string('password'),$admin->password)){
            return view('login',['error'=>'Invalid username or password']);
        }
        $request->session()->regenerate();
        $request->session()->put('admin_id',$admin->id);
        DB::table('admins')->where('id',$admin->id)->update(['last_login'=>now()]);
        return redirect('/admin/dashboard.php');
    }

    public function logout(Request $request){
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/admin/login.php');
    }
}
