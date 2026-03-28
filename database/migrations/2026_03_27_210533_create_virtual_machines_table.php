<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('virtual_machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // صاحب الجهاز
            $table->integer('vmid')->unique(); // الـ ID في بروكس موكس
            $table->string('name');
            $table->integer('cpu'); // عدد الكور
            $table->integer('ram'); // بالـ MB أو GB
            $table->integer('disk'); // حجم الهارد
            $table->string('os'); // نظام التشغيل
            $table->string('status')->default('stopped');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('virtual_machines');
    }
};
