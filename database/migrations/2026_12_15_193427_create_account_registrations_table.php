<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_registrations', function (Blueprint $table) {
            $table->id();

            // Identitas pendaftar
            $table->string('nama_lengkap');
            $table->string('email')->index();
            $table->string('password');

            // Role yang diajukan: faskes, penyedia, atau dinkes
            $table->string('role', 30);

            // Informasi institusi
            $table->string('nama_institusi');
            $table->string('jenis_institusi')->nullable();
            $table->text('alamat_institusi');
            $table->string('telepon', 30);

            // Informasi PIC
            $table->string('jabatan', 120)->nullable();
            $table->string('nip', 50)->nullable();

            // Identitas pengajuan
            $table->string('kode_pendaftaran', 30)->unique();

            // pending, approved, rejected
            $table->string('status', 20)->default('pending')->index();

            // Informasi proses persetujuan Admin
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('alasan_penolakan')->nullable();

            // Akun yang dibuat setelah pengajuan disetujui
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['email', 'status']);
            $table->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_registrations');
    }
};
