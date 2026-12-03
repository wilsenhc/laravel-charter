<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_stats', function (Blueprint $table) {
            $table->string('language', 10)->default('php')->after('id')->index();
            $table->string('php_version', 10)->nullable()->change();
            $table->string('starter_kit', 50)->nullable()->change();
            $table->string('testing_framework', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('application_stats')->whereNull('php_version')->update(['php_version' => '8.5']);
        DB::table('application_stats')->whereNull('starter_kit')->update(['starter_kit' => 'none']);
        DB::table('application_stats')->whereNull('testing_framework')->update(['testing_framework' => 'pest']);

        Schema::table('application_stats', function (Blueprint $table) {
            $table->string('php_version', 10)->nullable(false)->change();
            $table->string('starter_kit', 50)->nullable(false)->change();
            $table->string('testing_framework', 50)->nullable(false)->change();
        });

        Schema::table('application_stats', function (Blueprint $table) {
            $table->dropIndex(['language']);
            $table->dropColumn('language');
        });
    }
};
