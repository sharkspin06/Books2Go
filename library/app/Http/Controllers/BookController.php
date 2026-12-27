<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BookController extends Controller {
    public function handle(Request $request,string $page){
        $id=$request->integer($page==='get_book'?'id':'book_id');
        $book=$page==='add_book'?null:DB::table('books')->find($id);
        if(!$book && $page!=='add_book') return $this->error('Book not found.');
        if($page==='get_book') return response()->json($book);
        if($page==='delete_book'){
            if(DB::table('borrowed_books')->where('book_id',$id)->exists()) return $this->error('This book is linked to borrowing history.');
            DB::table('books')->delete($id);
            return response()->json(['status'=>'success']);
        }

        $validator=Validator::make($request->all(),[
            'title'=>'required|string|max:255','author'=>'required|string|max:100','publisher'=>'required|string|max:100',
            'category'=>'required|string|max:50','synopsis'=>'nullable|string|max:15000','tags'=>'nullable|string|max:1000',
            'accession_number'=>['required','string','max:50',Rule::unique('books')->ignore($book?->id)],
            'quantity'=>'required|integer|min:1','min_copies_per_user'=>'required|integer|min:1|lte:quantity',
            'max_copies_per_user'=>'required|integer|gte:min_copies_per_user',
            'cover_image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ],['accession_number.unique'=>'Accession Number already exists.']);
        if($validator->fails()) return $this->error($validator->errors()->first());
        $values=$validator->validated();
        unset($values['cover_image']);
        $values['account_number']=$values['accession_number'];
        $values['description']=$values['synopsis']??null;
        $values['updated_at']=now();
        if($file=$request->file('cover_image')){
            $values['cover_image']=$file->hashName();
            $file->move(public_path('uploads/covers'),$values['cover_image']);
        }
        if($book) DB::table('books')->where('id',$id)->update($values);
        else DB::table('books')->insert($values+['created_at'=>now()]);
        return response()->json(['status'=>'success','success'=>true,'message'=>'Book saved successfully.']);
    }

    private function error(string $message){
        return response()->json(['success'=>false,'status'=>'error','error'=>$message,'message'=>$message]);
    }
}
