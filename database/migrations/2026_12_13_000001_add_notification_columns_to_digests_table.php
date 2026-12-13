<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digests', function (Blueprint $table) {
            $table->renameColumn('mailable', 'dispatchable');
        });

        Schema::table('digests', function (Blueprint $table) {
            $table->string('type')->default('mail')->after('batch');
            $table->text('notifiable')->nullable()->after('frequency');
        });
    }

    public function down(): void
    {
        Schema::table('digests', function (Blueprint $table) {
            $table->dropColumn(['type', 'notifiable']);
        });

        Schema::table('digests', function (Blueprint $table) {
            $table->renameColumn('dispatchable', 'mailable');
        });
    }
};
