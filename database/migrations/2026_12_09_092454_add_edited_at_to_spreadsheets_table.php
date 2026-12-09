<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the cells last changed (a rename does not count), used to tell
     * whether the sheet has changes made after its last submission.
     */
    public function up(): void
    {
        Schema::table('spreadsheets', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('cells');
        });
    }

    public function down(): void
    {
        Schema::table('spreadsheets', function (Blueprint $table) {
            $table->dropColumn('edited_at');
        });
    }
};
