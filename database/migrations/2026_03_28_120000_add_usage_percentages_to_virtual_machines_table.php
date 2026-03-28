<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Live usage % from Proxmox cluster/resources (synced for fast UI reads).
     */
    public function up(): void
    {
        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->unsignedSmallInteger('cpu_usage_pct')->nullable();
            $table->unsignedSmallInteger('ram_usage_pct')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->dropColumn(['cpu_usage_pct', 'ram_usage_pct']);
        });
    }
};
