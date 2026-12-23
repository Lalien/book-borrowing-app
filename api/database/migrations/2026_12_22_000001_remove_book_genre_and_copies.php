<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (Schema::hasColumn('books', 'genre')) {
                $table->dropIndex('books_genre_index');
                $table->dropColumn('genre');
            }
            if (Schema::hasColumn('books', 'total_copies')) {
                $table->dropColumn('total_copies');
            }
        });

        if (Schema::hasColumn('books', 'author')) {
            Schema::table('books', function (Blueprint $table) {
                $table->string('author')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (! Schema::hasColumn('books', 'genre')) {
                $table->string('genre')->index();
            }
            if (! Schema::hasColumn('books', 'total_copies')) {
                $table->unsignedSmallInteger('total_copies')->default(1);
            }
            $table->string('author')->nullable(false)->change();
        });
    }
};
