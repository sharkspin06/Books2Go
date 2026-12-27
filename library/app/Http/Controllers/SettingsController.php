<?php
namespace App\Http\Controllers;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller {
    public function handle(Request $request, string $page){
        try{
            if($page==='update_settings'){
                $type=$request->input('type');
                if(!in_array($type,['terms','privacy','acknowledgement'],true)) throw new DomainException('Invalid policy.');
                if($request->isMethod('post')){
                    $content=(string)$request->string('content');
                    if($content==='' || strlen($content)>65535) throw new DomainException('Enter policy text up to 65535 bytes.');
                    DB::table('settings')->updateOrInsert(compact('type'),compact('content'));
                }
                return response()->json(['success'=>true,'content'=>DB::table('settings')->where('type',$type)->value('content')??'','message'=>'Policy saved.']);
            }
            if($page==='update_borrowing_limits'){
                if($request->isMethod('post')){
                    $limit=filter_var($request->input('max_books'),FILTER_VALIDATE_INT);
                    if($limit<1 || $limit>10) throw new DomainException('Choose a limit between 1 and 10.');
                    DB::table('borrowing_limits')->insert(['max_books'=>$limit,'created_at'=>now()]);
                }
                return response()->json(['success'=>true,'max_books'=>app(\App\Library::class)->limit()]);
            }
            [$table,$field,$child,$foreign,$count]=$page==='update_categories'
                ?['categories','category','books','category','book_count']
                :['classifications','name','schools','classification','school_count'];
            if($request->isMethod('get')){
                $items=DB::table($table)->select(['id',$field])->selectSub(
                    DB::table($child)->selectRaw('count(*)')->whereColumn("$child.$foreign","$table.$field"),$count
                )->orderBy($field)->get();
                return response()->json(['success'=>true,$table=>$items]);
            }
            DB::transaction(function() use($request,$table,$field,$child,$foreign){
                $id=$request->integer('id');
                $old=null;
                if(!$request->isMethod('post')){
                    $old=DB::table($table)->lockForUpdate()->find($id);
                    if(!$old) throw new DomainException('Record not found.');
                }
                if($request->isMethod('delete')){
                    if(DB::table($child)->where($foreign,$old->$field)->exists()) throw new DomainException('This entry is still in use.');
                    DB::table($table)->delete($id);
                    return;
                }
                $name=(string)$request->string($field);
                if($name==='' || mb_strlen($name)>50) throw new DomainException('Enter a name up to 50 characters.');
                if(DB::table($table)->where($field,$name)->where('id','!=',$old?->id??0)->exists()) throw new DomainException('This name already exists.');
                if($old){
                    DB::table($table)->where('id',$id)->update([$field=>$name]);
                    DB::table($child)->where($foreign,$old->$field)->update([$foreign=>$name]);
                } else DB::table($table)->insert([$field=>$name]);
            });
            return response()->json(['success'=>true,'message'=>'Changes saved successfully.']);
        }catch(DomainException $e){
            return response()->json(['success'=>false,'message'=>$e->getMessage()]);
        }
    }
}
