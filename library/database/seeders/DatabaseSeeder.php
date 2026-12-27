<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder {
    public function run():void{
        if(!config('app.demo') && DB::table('books')->exists()) throw new \RuntimeException('Demo requires an empty catalog.');
        [$books,$categories]=require __DIR__.'/catalog.php';
        DB::transaction(function() use($books,$categories){
            foreach($categories as $category) DB::table('categories')->insertOrIgnore(compact('category'));
            foreach($books as $book){
                if(DB::table('books')->where('title',$book['title'])->exists()) continue;
                unset($book['available_copies'],$book['id']);
                $book['synopsis']=$book['description'];
                $book['accession_number']=$book['account_number'] ?: null;
                DB::table('books')->insertOrIgnore($book);
            }
            DB::table('classifications')->insertOrIgnore(['name'=>'Elementary']);
            DB::table('schools')->insertOrIgnore(['school_id'=>'000001','sdolibhub_id'=>'DEMO001','school_name'=>'Demo School','school_email'=>'school@example.test','school_head'=>'Demo Principal','classification'=>'Elementary']);
            foreach(['terms','privacy','acknowledgement'] as $type) DB::table('settings')->insertOrIgnore(['type'=>$type,'content'=>'Demo only. Configure this policy in Settings before accepting requests.']);
        });
    }
}