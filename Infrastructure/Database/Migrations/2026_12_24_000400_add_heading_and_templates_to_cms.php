<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            $table->string('heading')->default('');
        });
        Schema::create('cms_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->json('nodes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_templates');
        Schema::table('cms_pages', function (Blueprint $table) {
            $table->dropColumn('heading');
        });
    }
};
