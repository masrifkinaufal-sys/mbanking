<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bank_transactions', 'metadata')) {
            Schema::table('bank_transactions', function (Blueprint $table) {
                $table->json('metadata')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bank_transactions', 'metadata')) {
            Schema::table('bank_transactions', function (Blueprint $table) {
                $table->dropColumn('metadata');
            });
        }
    }
};
