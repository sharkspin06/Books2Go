<?php
namespace App\Http\Controllers;

use App\Library;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class BorrowingController extends Controller {
    public function handle(Request $request, Library $library){
        $status=$request->input('status');
        if(!in_array($status,['pending','to pick-up','approved','returned','rejected'],true)) return $this->error('Invalid status.');
        $id=$request->integer('borrowing_id');
        try{
            [$loan,$books,$status]=DB::transaction(function() use($request,$id,$status,$library){
                $loan=DB::table('borrowings')->lockForUpdate()->find($id);
                if(!$loan || in_array($loan->status,['returned','rejected'])) throw new DomainException('This request is no longer active.');
                $rows=DB::table('borrowed_books')->where('borrowing_id',$id)->where('returned',0)->lockForUpdate()->get()->keyBy('book_id');
                if(!$rows->count()) throw new DomainException('No outstanding copies.');
                $books=$library->books()->whereIn('id',$rows->keys())->orderBy('id')->lockForUpdate()->get();
                if(in_array($status,['to pick-up','approved']) && !in_array($loan->status,['approved','to pick-up','partially returned','overdue'])){
                    foreach($books as $book) if($book->available_copies<$rows[$book->id]->quantity) throw new DomainException('Not enough available copies to approve this request.');
                }

                if($status==='returned'){
                    $returns=$request->input('returned_books');
                    if(is_string($returns)) $returns=json_decode($returns,true);
                    if(!$request->has('returned_books')){
                        $returns=$rows->map(fn($row)=>['bookId'=>$row->book_id,'quantity'=>$row->quantity])->all();
                    }
                    if(!is_array($returns) || !$returns) throw new DomainException('Select the books to return.');
                    foreach($returns as $item){
                        $key=(int)($item['bookId']??0);
                        $quantity=filter_var($item['quantity']??null,FILTER_VALIDATE_INT);
                        $row=$rows->pull($key);
                        if(!$row || $quantity<1 || $quantity>$row->quantity) throw new DomainException('Invalid return quantity.');
                        DB::table('borrowed_books')->where('id',$row->id)->update($quantity===$row->quantity?['returned'=>1]:['quantity'=>$row->quantity-$quantity]);
                    }
                    if(DB::table('borrowed_books')->where('borrowing_id',$id)->where('returned',0)->exists()) $status=$loan->status;
                }
                DB::table('borrowings')->where('id',$id)->update(compact('status'));
                return [$loan,$books->map(fn($b)=>['title'=>$b->title,'quantity'=>$rows[$b->id]->quantity??0])->all(),$status];
            },3);
        }catch(DomainException $e){return $this->error($e->getMessage());}

        $result=['success'=>true,'status'=>$status,'message'=>'Status updated successfully.'];
        if($status!==$loan->status && in_array($status,['approved','rejected','to pick-up'])){
            try{
                require_once resource_path('views/admin/includes/mailer.php');
                $email=$loan->borrower_email;
                $name=$loan->borrower_name;
                match($status){
                    'approved'=>sendBorrowingApprovalEmail($email,$name,$books,$loan->pickup_date,$loan->return_date),
                    'to pick-up'=>sendPickupReadyEmail($email,$name,$books,$loan->pickup_date),
                    'rejected'=>sendRejectionNotificationEmail($email,$name,$books),
                };
            }catch(Throwable $e){
                report($e);
                $result['warning']='Status updated, but email delivery failed. Check mail settings.';
            }
        }
        return response()->json($result);
    }
    private function error(string $message){
        return response()->json(['success'=>false,'message'=>$message]);
    }
}
