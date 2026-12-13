<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digests', function (Blueprint $table) {
            $table->index(['frequency', 'batch'], 'digests_frequency_batch_index');
        });
    }

    public function down(): void
    {
        Schema::table('digests', function (Blueprint $table) {
            $table->dropIndex('digests_frequency_batch_index');
        });
    }
};
