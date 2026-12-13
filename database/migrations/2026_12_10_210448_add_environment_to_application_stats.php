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
            $table->string('environment', 10)->default('lerd')->after('id')->index();
        });

        // Rows written before the column existed came from the Sail-era builder
        // (main branch), so they are attributed to sail.
        DB::table('application_stats')->update(['environment' => 'sail']);
    }

    public function down(): void
    {
        Schema::table('application_stats', function (Blueprint $table) {
            $table->dropIndex(['environment']);
            $table->dropColumn('environment');
        });
    }
};
