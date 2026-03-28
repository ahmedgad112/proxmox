<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Align virtual_machines with Proxmox sync schema (nullable user, node/type, big RAM/disk, soft deletes).
     */
    public function up(): void
    {
        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('node')->default('');
            $table->string('type', 16)->default('qemu');
            $table->unsignedBigInteger('ram')->default(0)->change();
            $table->unsignedBigInteger('disk')->default(0)->change();
            $table->softDeletes();
        });

        Schema::table('virtual_machines', function (Blueprint $table) {
            if (Schema::hasColumn('virtual_machines', 'os')) {
                $table->dropColumn('os');
            }
        });

        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['node', 'type']);
            $table->string('os')->nullable();
            $table->integer('ram')->change();
            $table->integer('disk')->change();
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        Schema::table('virtual_machines', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
