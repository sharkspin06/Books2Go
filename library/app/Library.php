<?php
namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use DomainException;

class Library {
    public function limit(): int {
        return DB::table('borrowing_limits')->latest('id')->value('max_books') ?? 3;
    }

    public function books(): Builder {
        return DB::table('books')->select('books.*')->selectRaw(
            'quantity - COALESCE((SELECT SUM(bb.quantity) FROM borrowed_books bb JOIN borrowings br ON br.id=bb.borrowing_id WHERE bb.book_id=books.id AND bb.returned=0 AND br.status IN (?,?,?)),0) AS available_copies',
            ['approved','to pick-up','partially returned']
        );
    }

    public function cart(array $items, bool $lock=false): array {
        $query=$this->books()->whereIn('id',array_keys($items))->orderBy('id');
        if($lock) $query->lockForUpdate();
        $books=$query->get();
        if($lock && $books->count()!==count($items)) throw new DomainException('A book is no longer available. Please review your cart.');
        return $books->map(function($book) use($items,$lock){
            $quantity=$items[$book->id];
            if($lock) $this->check($book,$quantity);
            return array_merge((array)$book,compact('quantity'));
        })->all();
    }

    public function check(?object $book,int $quantity): void {
        if(!$book || $quantity>$book->available_copies) throw new DomainException('Not enough copies available.');
        if($quantity<max(1,$book->min_copies_per_user)) throw new DomainException("Minimum {$book->min_copies_per_user} copies required for this book.");
        if($quantity>$book->max_copies_per_user) throw new DomainException("Maximum {$book->max_copies_per_user} copies allowed for this book.");
    }

    public function school(string $id,int $count,bool $lock=false): array {
        $query=DB::table('schools')->where('sdolibhub_id',$id);
        if($lock) $query->lockForUpdate();
        $school=$query->first();
        if(!$school) throw new DomainException('No SDOLIBHUB ID has been found in our records.');
        $active=DB::table('borrowings as b')->join('borrowed_books as bb','bb.borrowing_id','=','b.id')
            ->where('b.employee_id',$school->sdolibhub_id)->where('bb.returned',0)
            ->whereIn('b.status',['approved','to pick-up','pending','partially returned'])->distinct()->count('bb.book_id');
        $remaining=max(0,$this->limit()-$active);
        if(!$remaining || $count>$remaining) throw new DomainException("Your school can borrow $remaining more titles. Please review your cart.");
        return ['school_name'=>$school->school_name,'email'=>$school->school_email,'school_head'=>$school->school_head,'active_books'=>$active,'remaining_books'=>$remaining,'cart_quantity'=>$count];
    }
}
