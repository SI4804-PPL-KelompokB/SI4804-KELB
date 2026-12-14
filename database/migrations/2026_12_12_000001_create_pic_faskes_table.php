<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pic_faskes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->foreignId('faskes_id')->nullable()->constrained('faskes')->nullOnDelete();
            $table->string('nip', 50)->nullable()->unique();
            $table->string('nama_lengkap');
            $table->string('jabatan', 120);
            $table->string('telepon', 30)->nullable()->unique();
            $table->boolean('status_aktif')->default(true)->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pic_faskes');
    }
};
