<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class LibraryTest extends TestCase {
    use RefreshDatabase;
    protected function setUp():void{
        parent::setUp();
        $this->withoutExceptionHandling();
        $this->seed();
    }
    public function test_book_cart_controls_follow_the_cart_contents(): void
    {
        $this->get('/')->assertOk()->assertSee('Your cart is empty')
            ->assertSee('class="cart-checkout" disabled', false);

        $this->withSession(['cart' => [1 => 2]])->get('/')->assertOk()
            ->assertSee('class="cart-cover"', false)
            ->assertSee('2 selected')
            ->assertSee('Edit quantity for A Boy Named Ibrahim')
            ->assertSee('Remove A Boy Named Ibrahim from cart')
            ->assertSee('href="policies.php" class="cart-checkout"', false);
    }

    public function test_clear_cart_removes_all_titles_from_the_current_cart(): void
    {
        $this->withSession(['cart' => [1 => 2, 2 => 1], 'other' => 'kept'])
            ->get('/')->assertSee('Clear cart');
        $this->post('/clear_cart.php')->assertRedirect('/')
            ->assertSessionMissing('cart')->assertSessionHas('other', 'kept');
        $this->get('/')->assertSee('Your cart is empty')->assertDontSee('Clear cart');
        $this->assertDatabaseHas('books', ['id' => 1]);
        $this->assertDatabaseHas('books', ['id' => 2]);
    }

    public function test_catalog_and_checkout(){
        $this->get('/')->assertOk()->assertDontSee('bootstrap.min.css', false)->assertSee('A Boy Named Ibrahim');
        $this->get('/index.php?search=Ibrahim&per_page=10')->assertOk()->assertDontSee('class="page-link"',false);
        foreach(['help','policies','checkout','admin/login'] as $page) $this->get("/$page.php")->assertOk();
        $this->post('/add_to_cart.php',['book_id'=>1,'quantity'=>51])->assertJson(['success'=>false]);
        $this->post('/add_to_cart.php',['book_id'=>1,'quantity'=>50])->assertJson(['success'=>true]);
        $this->get('/checkout.php')->assertSee('A Boy Named Ibrahim');
        $this->post('/validate_libhub_id.php',['libhub_id'=>'DEMO001'])->assertJson(['success'=>true]);
        $data=['libhubId'=>'DEMO001','fullName'=>'Demo','contactNumber'=>'09123456789','pickupDate'=>today()->addDay()->toDateString(),'pickupTime'=>'08:00','returnDate'=>today()->addWeek()->toDateString(),'borrowerEmail'=>'ignored@example.test'];
        $this->withHeader('X-Requested-With','XMLHttpRequest');
        $this->post('/process_checkout.php',$data)->assertJson(['success'=>true])->assertSessionMissing('cart');
        $this->assertDatabaseHas('borrowings',['borrower_email'=>'school@example.test','status'=>'pending']);
        $this->post('/process_checkout.php',$data)->assertJson(['success'=>false]);
        $this->assertDatabaseCount('borrowings',1);
    }

    public static function pages():array{
        return array_map(fn($page)=>[$page],['dashboard','books','schools','users','borrowing_history','adjustment','profile','notification','admin','update_categories','update_classifications','update_borrowing_limits']);
    }

    #[DataProvider('pages')]
    public function test_admin(string $page){
        $this->get("/admin/$page.php")->assertRedirect('/admin/login.php');
        DB::table('admins')->insert(['name'=>'Test','username'=>'test','role'=>'super_admin','email'=>'test@example.test','password'=>bcrypt('example')]);
        $this->post('/admin/login.php',['username'=>'test','password'=>'example'])->assertRedirect('/admin/dashboard.php');
        $this->get("/admin/$page.php")->assertOk()->assertDontSee('Could not load');
    }

    private function signIn(){
        $id=DB::table('admins')->insertGetId(['name'=>'Librarian','username'=>'staff','role'=>'admin','password'=>bcrypt('example')]);
        $this->withSession(['admin_id'=>$id]);
    }

    public function test_manage_books_and_categories(){
        $this->signIn();
        $url='/admin/update_categories.php';
        $this->post($url,['category'=>'Review'])->assertJson(['success'=>true]);
        $category=DB::table('categories')->where('category','Review')->value('id');
        $book=['title'=>'A demo book','author'=>'Test','publisher'=>'Publisher','category'=>'Review','accession_number'=>'A-123','quantity'=>10,'min_copies_per_user'=>1,'max_copies_per_user'=>5];
        $this->post('/admin/add_book.php',$book)->assertJson(['status'=>'success']);
        $id=DB::table('books')->where('accession_number','A-123')->value('id');
        $this->post('/admin/update_book.php',['book_id'=>$id,'title'=>'Edited']+$book)->assertJson(['success'=>true]);
        $this->put($url,['id'=>$category,'category'=>'Revised'])->assertJson(['success'=>true]);
        $this->get("/admin/get_book.php?id=$id")->assertJson(['category'=>'Revised','title'=>'Edited']);
        $this->delete($url,['id'=>$category])->assertJson(['success'=>false]);
        $this->post('/admin/delete_book.php',['book_id'=>$id])->assertJson(['status'=>'success']);
        $this->delete($url,['id'=>$category])->assertJson(['success'=>true]);
    }

    public function test_approval_and_partial_returns(){
        $this->signIn();
        $loan=['borrower_name'=>'Demo','employee_id'=>'DEMO001','school_name'=>'Demo School','borrower_contact'=>'09123456789','borrower_email'=>'school@example.test','pickup_date'=>today(),'pickup_time'=>'08:00','return_date'=>today()->addDays(3)];
        foreach([40,20] as $quantity){
            $id=DB::table('borrowings')->insertGetId($loan);
            DB::table('borrowed_books')->insert(['borrowing_id'=>$id,'book_id'=>1,'quantity'=>$quantity]);
        }
        $url='/admin/update_borrowing_status.php';
        $this->post($url,['borrowing_id'=>1,'status'=>'approved'])->assertJson(['success'=>true]);
        $this->post($url,['borrowing_id'=>2,'status'=>'approved'])->assertJson(['success'=>false]);
        $this->post($url,['borrowing_id'=>1,'status'=>'returned','returned_books'=>[['bookId'=>1,'quantity'=>5]]])->assertJson(['success'=>true,'status'=>'approved']);
        $this->assertEquals(15,app(\App\Library::class)->books()->find(1)->available_copies);
        $this->get('/admin/users.php')->assertOk()->assertSee('Demo School');
        $this->get('/admin/borrowing_history.php')->assertOk()->assertSee('Demo');
        $this->get('/admin/dashboard.php')->assertOk()->assertSee('Demo');
        $this->post($url,['borrowing_id'=>1,'status'=>'returned'])->assertJson(['success'=>true,'status'=>'returned']);
        $this->assertEquals(50,app(\App\Library::class)->books()->find(1)->available_copies);
    }

    public function test_stale_cart_and_limits(){
        $this->post('/add_to_cart.php',['book_id'=>1,'quantity'=>2])->assertJson(['success'=>true]);
        $this->post('/update_cart.php',['book_id'=>1,'quantity'=>4])->assertJson(['success'=>true]);
        DB::table('books')->where('id',1)->update(['quantity'=>3]);
        $this->withHeader('X-Requested-With','XMLHttpRequest')->post('/process_checkout.php',[
            'libhubId'=>'DEMO001','fullName'=>'Demo','contactNumber'=>'09123456789','pickupDate'=>today()->addDay()->toDateString(),'pickupTime'=>'08:00','returnDate'=>today()->addWeek()->toDateString()
        ])->assertJson(['success'=>false])->assertSessionHas('cart');
        $this->assertDatabaseCount('borrowings',0);
        $this->post('/remove_cart.php',['book_id'=>1])->assertSessionHas('cart',[]);
    }

    public function test_school_edits_preserve_library_id(){
        $this->signIn();
        $values=['school_id'=>'123456','school_email'=>'office@example.test','school_name'=>'Another School','school_head'=>'Principal','classification'=>'Elementary'];
        $id=$this->post('/admin/schools.php',$values)->assertJson(['status'=>'success'])->json('data.sdolibhub_id');
        $this->post('/admin/schools.php',['action'=>'edit','original_school_id'=>'123456','school_name'=>'Edited School']+$values)->assertJson(['data'=>['sdolibhub_id'=>$id]]);
        $this->get('/admin/schools.php?search=Edited')->assertSee('Edited');
        $this->put('/admin/update_classifications.php',['id'=>1,'name'=>'Primary'])->assertJson(['success'=>true]);
        $this->assertDatabaseHas('schools',['sdolibhub_id'=>$id,'classification'=>'Primary']);
    }

    public function test_admin_permissions_and_settings(){
        $this->signIn();
        $this->withExceptionHandling();
        $this->get('/admin/admin.php')->assertForbidden();
        $this->get('/admin/update_mailer_settings.php?type=mailer')->assertForbidden();
        $this->post('/admin/update_borrowing_limits.php',['max_books'=>1])->assertJson(['success'=>true]);
        $this->post('/add_to_cart.php',['book_id'=>1,'quantity'=>1])->assertJson(['success'=>true]);
        $this->post('/add_to_cart.php',['book_id'=>2,'quantity'=>1])->assertJson(['success'=>false]);
        $this->post('/admin/update_settings.php',['type'=>'terms','content'=>'Sample policy'])->assertJson(['success'=>true]);
        $this->get('/policies.php')->assertSee('Sample policy');
        $this->post('/admin/logout.php')->assertRedirect('/admin/login.php')->assertSessionMissing('admin_id');
    }
}
