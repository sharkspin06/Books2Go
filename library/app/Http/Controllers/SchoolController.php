<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use DomainException;

class SchoolController extends Controller {
    public function save(Request $request){
        try{
            return DB::transaction(function() use($request){
                $action=$request->input('action','add');
                $school=null;
                if(in_array($action,['edit','delete'])){
                    $school=DB::table('schools')->where('school_id',$request->input($action==='edit'?'original_school_id':'school_id'))->lockForUpdate()->first();
                    if(!$school) throw new DomainException('School not found.');
                }
                if($action==='delete'){
                    if(DB::table('borrowings')->where('employee_id',$school->sdolibhub_id)->exists()) throw new DomainException('This school is linked to borrowing history.');
                    DB::table('schools')->delete($school->id);
                    return response()->json(['status'=>'success','message'=>'School deleted successfully.']);
                }
                $validator=Validator::make($request->all(),[
                    'school_id'=>['required','string','max:40',Rule::unique('schools')->ignore($school?->id)],
                    'school_email'=>['required','email','max:100',Rule::unique('schools')->ignore($school?->id)],
                    'school_name'=>'required|string|max:255','school_head'=>'required|string|max:100','classification'=>'required|string|max:50'
                ]);
                if($validator->fails()) throw new DomainException($validator->errors()->first());
                $values=$validator->validated();
                $values['updated_at']=now();
                $values['sdolibhub_id']=$school?->sdolibhub_id ?? sprintf('%02dSDOLH%s',random_int(0,99),$values['school_id']);
                if($school){
                    DB::table('schools')->where('id',$school->id)->update($values);
                    DB::table('borrowings')->where('employee_id',$school->sdolibhub_id)->update(['school_name'=>$values['school_name']]);
                }else DB::table('schools')->insert($values+['created_at'=>now()]);
                return response()->json(['status'=>'success','message'=>'School saved successfully.','data'=>$values]);
            });
        }catch(DomainException $e){
            return response()->json(['status'=>'error','message'=>$e->getMessage()]);
        }
    }
}
