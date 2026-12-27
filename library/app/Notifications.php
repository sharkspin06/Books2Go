<?php
namespace App;
use Illuminate\Support\Facades\DB;

class Notifications {
    public static function current():array{
        $groups=['new_borrowings'=>[], 'upcoming_returns'=>[], 'overdue_books'=>[], 'to_pickup'=>[]];
        $today=today()->toDateString();
        $loans=DB::table('borrowings as b')->join('borrowed_books as bb','bb.borrowing_id','=','b.id')
            ->join('books as bk','bb.book_id','=','bk.id')
            ->where('bb.returned',false)
            ->where(function($q){
                $q->where('b.status','to pick-up')
                  ->orWhere(fn($q)=>$q->where('b.status','approved')->where('b.return_date','<=',today()->addDays(3)->toDateString()))
                  ->orWhere(fn($q)=>$q->where('b.status','pending')->where('b.created_at','>=',now()->subDay()));
            })->select('b.*')->selectRaw("GROUP_CONCAT(bk.title ".AdminDatabase::separator()." ', ') as book_titles")
            ->groupBy('b.id')->latest('b.created_at')->get();
        foreach($loans as $loan){
            $key=match($loan->status){
                'pending'=>'new_borrowings','to pick-up'=>'to_pickup',
                default=>$loan->return_date<$today?'overdue_books':'upcoming_returns',
            };
            $groups[$key][]=(array)$loan;
        }
        $groups['total_count']=$loans->count();
        return $groups;
    }
}
