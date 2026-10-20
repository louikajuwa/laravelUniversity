<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            // Holder details as printed at issue time (a later rename must not change the certificate).
            $table->string('candidate_name')->nullable()->after('user_id');
            $table->string('candidate_company')->nullable()->after('candidate_name');
            // SHA-256 of the issued PDF, published on /verify as an integrity check.
            $table->char('pdf_sha256', 64)->nullable()->after('pdf_path');
        });

        DB::table('certificates')->orderBy('id')->each(function ($cert) {
            $user = DB::table('users')->where('id', $cert->user_id)->first(['name', 'company']);
            DB::table('certificates')->where('id', $cert->id)->update([
                'candidate_name' => $user?->name,
                'candidate_company' => $user?->company,
            ]);
        });

        // Validation already allows 1000 chars per option; string(255) made longer ones fail.
        Schema::table('questions', function (Blueprint $table) {
            $table->text('option_a')->change();
            $table->text('option_b')->change();
            $table->text('option_c')->change();
            $table->text('option_d')->change();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropColumn(['candidate_name', 'candidate_company', 'pdf_sha256']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->string('option_a')->change();
            $table->string('option_b')->change();
            $table->string('option_c')->change();
            $table->string('option_d')->change();
        });
    }
};
