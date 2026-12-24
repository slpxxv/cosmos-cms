<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_sections', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedSmallInteger('column_index')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('cms_sections', function (Blueprint $table) {
            $table->dropColumn(['parent_id', 'column_index']);
        });
    }
};
