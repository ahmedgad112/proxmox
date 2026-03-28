<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional synced usage (GB) for usage percentage; null until sync provides it.
     */
    public function up(): void
    {
        Schema::table('storages', function (Blueprint $table) {
            $table->unsignedInteger('used_gb')->nullable()->after('size_gb');
        });
    }

    public function down(): void
    {
        Schema::table('storages', function (Blueprint $table) {
            $table->dropColumn('used_gb');
        });
    }
};
