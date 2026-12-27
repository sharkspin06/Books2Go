<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('books', function(Blueprint $t){
            $t->id();
            $t->string('title')->index();
            $t->string('author');
            foreach(['category','publisher','account_number','cover_image'] as $field) $t->string($field)->nullable();
            $t->string('accession_number')->nullable()->unique();
            $t->string('status')->default('available');
            foreach(['synopsis','description','tags'] as $field) $t->text($field)->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->unsignedInteger('min_copies_per_user')->default(1);
            $t->unsignedInteger('max_copies_per_user')->default(5);
            $t->timestamps();
        });
        Schema::create('schools',function(Blueprint $t){
            $t->id();
            foreach(['sdolibhub_id','school_id','school_email'] as $field) $t->string($field)->unique();
            foreach(['school_name','school_head','classification'] as $field) $t->string($field);
            $t->timestamps();
        });
        Schema::create('borrowings',function(Blueprint $t){
            $t->id();
            foreach(['borrower_name','employee_id','school_name','borrower_contact','borrower_email'] as $field) $t->string($field);
            $t->date('pickup_date');
            $t->time('pickup_time');
            $t->date('return_date');
            $t->string('status')->default('pending');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['employee_id','status']);
        });
        Schema::create('borrowed_books',function(Blueprint $t){
            $t->id();
            $t->foreignId('borrowing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('book_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->boolean('returned')->default(false);
            $t->index(['book_id','returned']);
        });
        Schema::create('admins',function(Blueprint $t){
            $t->id();
            $t->string('username')->unique();
            $t->string('password');
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('role')->default('admin');
            $t->timestamp('last_login')->nullable();
            $t->timestamps();
        });
        foreach(['categories'=>'category','classifications'=>'name','settings'=>'type'] as $table=>$field){
            Schema::create($table,function(Blueprint $t) use($field){
                $t->id();
                $t->string($field)->unique();
                if($field==='type') $t->text('content')->nullable();
                $t->timestamps();
            });
        }
        Schema::create('borrowing_limits',function(Blueprint $t){
            $t->id();
            $t->unsignedInteger('max_books')->default(3);
            $t->timestamps();
        });
        DB::table('borrowing_limits')->insert(['max_books'=>3]);
        Schema::create('mailer_settings',function(Blueprint $t){
            $t->id();
            foreach(['app_name','smtp_host','smtp_username','smtp_password','sender_name','sender_email'] as $field) $t->string($field);
            $t->integer('smtp_port');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('notification_log',function(Blueprint $t){
            $t->id();
            $t->foreignId('borrowing_id')->constrained()->cascadeOnDelete();
            $t->string('notification_type');
            $t->date('sent_date');
            $t->timestamps();
        });
    }

    public function down(): void {
        foreach(['notification_log','mailer_settings','borrowing_limits','settings','classifications','categories','admins','borrowed_books','borrowings','schools','books'] as $table) Schema::dropIfExists($table);
    }
};
