<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_notifications') || Schema::hasColumn('sms_notifications', 'batch_id')) {
            return;
        }

        Schema::table('sms_notifications', function (Blueprint $table) {
            $table->string('batch_id', 36)->nullable()->after('source')->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('sms_notifications') || ! Schema::hasColumn('sms_notifications', 'batch_id')) {
            return;
        }

        Schema::table('sms_notifications', function (Blueprint $table) {
            $table->dropIndex(['batch_id']);
            $table->dropColumn('batch_id');
        });
    }
};
