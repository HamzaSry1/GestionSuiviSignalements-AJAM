<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A user's unit (nullable: administrators and older accounts may have none)
     * and the unit a submission was sent from, kept even if the user moves later.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_unit_id')->nullable()->after('is_admin')->constrained()->nullOnDelete();
        });

        Schema::table('spreadsheet_submissions', function (Blueprint $table) {
            $table->foreignId('organization_unit_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spreadsheet_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_unit_id');
        });
    }
};
