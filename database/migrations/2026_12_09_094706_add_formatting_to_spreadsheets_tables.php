<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cell formatting (merged cells, alignment, tables, borders, bold), kept
     * apart from the values so the statistics keep reading plain cells.
     */
    public function up(): void
    {
        foreach (['spreadsheets', 'spreadsheet_submissions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->json('formatting')->nullable()->after('cells');
            });
        }
    }

    public function down(): void
    {
        foreach (['spreadsheets', 'spreadsheet_submissions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('formatting');
            });
        }
    }
};
