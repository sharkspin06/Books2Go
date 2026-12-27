<?php
namespace App\Http\Controllers;

use App\Library;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LibraryController extends Controller {
    public function __construct(private Library $library) {}

    public function index(Request $request) {
        $search=mb_substr(trim($request->string('search')),0,150);
        $selected_category=(string)$request->string('category','All Books');
        $books_per_page=$request->integer('per_page',30);
        if(!in_array($books_per_page,[10,20,30,50,100])) $books_per_page=30;
        $query=$this->library->books();
        if($search!=='') $query->where(function($query) use($search){
            foreach(['title','author','publisher','tags','accession_number','account_number'] as $field)
                $query->orWhere($field,'like',"%$search%");
        });
        if($selected_category!=='All Books' && $selected_category!=='') $query->where('category',$selected_category);
        $total_books=$query->count();
        $total_pages=(int)ceil($total_books/$books_per_page);
        $page=max(1,min($total_pages,$request->integer('page',1)));
        $books=$query->orderBy('title')->orderBy('id')->forPage($page,$books_per_page)->get()->map(fn($book)=>(array)$book)->all();
        $cart_books=$this->library->cart(session('cart',[]));
        $cart_count=count($cart_books);
        $max_books=$this->library->limit();
        $categories=DB::table('categories')->orderBy('category')->pluck('category')->all();
        return view('catalog',compact('books','page','total_books','total_pages','books_per_page','cart_books','cart_count','max_books','categories','selected_category','search'));
    }

    public function cart(Request $request) {
        if ($request->routeIs('clear')) {
            $request->session()->forget('cart');
            return back();
        }
        $items=session('cart',[]);
        $id=$request->integer('book_id');
        if($request->routeIs('remove')){
            unset($items[$id]);
            session(['cart'=>$items]);
            return back();
        }
        try {
            if(!filter_var($request->input('quantity'),FILTER_VALIDATE_INT)) throw new DomainException('Please choose a valid quantity.');
            $quantity=$request->integer('quantity');
            if(!isset($items[$id]) && ($request->routeIs('update') || count($items)>=$this->library->limit())) throw new DomainException('Please review your cart and borrowing limit.');
            $this->library->check($this->library->books()->find($id),$quantity);
            $items[$id]=$quantity;
            session(['cart'=>$items]);
            return response()->json(['success'=>true,'message'=>'Cart updated successfully.','cart_count'=>count($items)]);
        } catch(DomainException $e){
            return response()->json(['success'=>false,'message'=>$e->getMessage(),'cart_count'=>count($items)]);
        }
    }

    public function checkout(){
        $cart_books=$this->library->cart(session('cart',[]));
        $total_books=array_sum(array_column($cart_books,'quantity'));
        return view('checkout',compact('cart_books','total_books'));
    }

    public function school(Request $request){
        try{
            return response()->json(['success'=>true,'data'=>$this->library->school((string)$request->string('libhub_id'),count(session('cart',[])))]);
        } catch(DomainException $e){
            return response()->json(['success'=>false,'message'=>$e->getMessage()]);
        }
    }

    public function submit(Request $request){
        $items=session('cart',[]);
        try {
            if(!$items) throw new DomainException('Your cart is empty.');
            $validator=Validator::make($request->all(),[
                'libhubId'=>'required|string|max:50','fullName'=>'required|string|max:255',
                'contactNumber'=>'required|digits:11','pickupDate'=>'required|date_format:Y-m-d|after_or_equal:today',
                'pickupTime'=>['required','regex:/^(0[89]|1[0-7]):00$/'],
                'returnDate'=>'required|date_format:Y-m-d|after:pickupDate'
            ]);
            if($validator->fails()) throw new DomainException($validator->errors()->first());
            if($request->date('returnDate')->gt($request->date('pickupDate')->addMonthsNoOverflow(2))) throw new DomainException('Maximum borrowing period is 2 months.');
            $email=DB::transaction(function() use($items,$request){
                $school=$this->library->school($request->libhubId,count($items),true);
                $this->library->cart($items,true);
                $id=DB::table('borrowings')->insertGetId([
                    'borrower_name'=>$request->fullName,'employee_id'=>$request->libhubId,'school_name'=>$school['school_name'],
                    'borrower_contact'=>$request->contactNumber,'borrower_email'=>$school['email'],'pickup_date'=>$request->pickupDate,
                    'pickup_time'=>$request->pickupTime,'return_date'=>$request->returnDate,'status'=>'pending'
                ]);
                foreach($items as $book=>$quantity) DB::table('borrowed_books')->insert(['borrowing_id'=>$id,'book_id'=>$book,'quantity'=>$quantity]);
                return $school['email'];
            },3);
            session()->forget('cart');
            $message="Borrowing request submitted successfully! Please check your email ($email) for updates.";
            return $request->ajax()?response()->json(['success'=>true,'message'=>$message,'redirect'=>'index.php']):redirect('/')->with('success_message',$message);
        }catch(DomainException $e){
            return $request->ajax()?response()->json(['success'=>false,'message'=>$e->getMessage()]):back()->with('error_message',$e->getMessage());
        }
    }
}
