<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 191);
            $table->string('identifier', 191)->unique();
            $table->longText('content');
            $table->string('meta_title', 191)->default('');
            $table->string('meta_description', 500)->default('');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('title', 191);
            $table->longText('content');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('cms_pages')->insert([
            'title' => 'Home', 'identifier' => 'home', 'content' => '<h1>Welcome</h1><p>Edit this page in the administration.</p>',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_blocks');
        Schema::dropIfExists('cms_pages');
    }
};
