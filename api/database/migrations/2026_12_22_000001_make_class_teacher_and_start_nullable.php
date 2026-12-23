<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Classes can now be added with just a name and description.
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->string('teacher')->nullable()->change();
            $table->dateTime('starts_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->string('teacher')->nullable(false)->change();
            $table->dateTime('starts_at')->nullable(false)->change();
        });
    }
};
