<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dùng migration này cho database chưa được nạp SQL của nhóm.
        foreach (['roles', 'members', 'admins', 'categories', 'brands', 'products'] as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException('Cơ sở dữ liệu đã có bảng '.$table.'. Xem hướng dẫn giữ dữ liệu SQL cũ trong README.');
            }
        }

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 50)->unique();
        });

        $memberRole = DB::table('roles')->insertGetId(['name' => 'member']);
        DB::table('roles')->insert([['name' => 'admin'], ['name' => 'editor'], ['name' => 'sales']]);

        Schema::table('users', function (Blueprint $table) use ($memberRole): void {
            $table->foreignId('role_id')->default($memberRole)->constrained('roles');
            $table->string('phone', 20)->nullable();
            $table->string('address')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
        });

        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name', 150);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('phone', 20)->nullable();
            $table->string('address')->nullable();
            $table->string('avatar')->nullable();
            $table->string('reset_token')->nullable();
            $table->dateTime('reset_expires')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('admins', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('full_name', 150);
            $table->string('email', 150)->nullable();
            $table->string('role', 50);
            $table->unsignedTinyInteger('status')->default(1);
            $table->dateTime('last_login')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories');
            $table->string('name', 150);
            $table->string('slug', 180)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->integer('sort_order')->default(0);
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->softDeletes();
        });

        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 180)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->integer('sort_order')->default(0);
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('categories');
            $table->foreignId('brand_id')->nullable()->constrained('brands');
            $table->string('name', 200);
            $table->string('slug', 200)->nullable()->unique();
            $table->string('sku', 100)->nullable()->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->integer('stock')->nullable()->default(0);
            $table->string('image')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('admins');
        Schema::dropIfExists('members');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['phone', 'address', 'status']);
        });

        Schema::dropIfExists('roles');
    }
};
