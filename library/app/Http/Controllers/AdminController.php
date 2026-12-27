<?php
namespace App\Http\Controllers;
use App\AdminDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller {
    public function __invoke(Request $request){
        $admin=DB::table('admins')->find(session('admin_id'));
        if(!$admin) return redirect('/admin/login.php');
        $page=substr($request->route()->getName(),6);
        $super=$admin->role==='super_admin';
        abort_unless($super || $admin->role==='admin',403);
        if(in_array($page,['admin','get_admin','delete_admin','update_admin','reset_admin_password','update_mailer_settings'])) abort_unless($super,403);

        if(in_array($page,['update_categories','update_classifications','update_settings','update_borrowing_limits'])) return app(SettingsController::class)->handle($request,$page);
        if($page==='schools' && $request->isMethod('post')) return app(SchoolController::class)->save($request);
        if(in_array($page,['add_book','update_book','get_book','delete_book'])) return app(BookController::class)->handle($request,$page);
        if($page==='update_borrowing_status') return app(BorrowingController::class)->handle($request,app(\App\Library::class));
        $identity=['admin'=>true,'is_admin'=>true,'is_super_admin'=>$super,'user_id'=>$admin->id,'username'=>$admin->username,'admin_name'=>$admin->name,'admin_email'=>$admin->email];
        $pdo=AdminDatabase::connection();
        $reply=response('');
        $separator=AdminDatabase::separator();
        $post=$request->post();
        $get=$request->query();
        $html=view("admin.$page",compact('identity','pdo','reply','separator','post','get'))->render();
        if($reply->isRedirection()) return $reply;
        if(str_starts_with(ltrim($html),'{') || str_starts_with(ltrim($html),'[')) $reply->header('Content-Type','application/json');
        return $reply->setContent($html);
    }
}
