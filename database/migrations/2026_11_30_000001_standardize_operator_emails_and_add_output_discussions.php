<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DOMAINS = [
        'Badan Nasional Penanggulangan Bencana' => 'bnpb.go.id',
        'Badan Nasional Sertifikasi Profesi' => 'bnsp.go.id',
        'Badan Pengaturan Badan Usaha Milik Negara' => 'bpbumn.go.id',
        'Badan Penyelenggara Jaminan Produk Halal' => 'bpjph.go.id',
        'Badan Pusat Statistik' => 'bps.go.id',
        'Badan Siber dan Sandi Negara' => 'bssn.go.id',
        'Kementerian Dalam Negeri' => 'kemendagri.go.id',
        'Kementerian Ketenagakerjaan' => 'kemnaker.go.id',
        'Kementerian Keuangan' => 'kemenkeu.go.id',
        'Kementerian Komunikasi dan Digital' => 'komdigi.go.id',
        'Kementerian Koordinator Bidang Infrastruktur dan Pembangunan Kewilayahan' => 'kemenkoinfra.go.id',
        'Kementerian Koordinator Bidang Pangan' => 'kemenkopangan.go.id',
        'Kementerian Koordinator Bidang Pembangunan Manusia dan Kebudayaan' => 'kemenkopmk.go.id',
        'Kementerian Koordinator Bidang Perekonomian' => 'kemenko.go.id',
        'Kementerian Pekerjaan Umum' => 'pu.go.id',
        'Kementerian Pendidikan Dasar dan Menengah' => 'kemendikdasmen.go.id',
        'Kementerian Perdagangan' => 'kemendag.go.id',
        'Kementerian Perhubungan' => 'kemenhub.go.id',
        'Kementerian Perindustrian' => 'kemenperin.go.id',
        'Kepolisian Negara' => 'polri.go.id',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $operators = DB::table('users')
                ->join('institutions', 'institutions.id', '=', 'users.institution_id')
                ->where('users.role', 'operator')
                ->where('users.email', 'like', 'operator-%@accounts.invalid')
                ->select('users.id', 'users.email', 'institutions.name as institution_name')
                ->orderBy('users.id')
                ->get();
            $changes = [];

            foreach ($operators as $operator) {
                $domain = self::DOMAINS[$operator->institution_name] ?? null;
                if (! $domain) {
                    throw new \RuntimeException(
                        "Domain email operator belum tersedia untuk {$operator->institution_name}; tidak ada akun yang diubah."
                    );
                }

                $changes[$operator->id] = 'operator@'.$domain;
            }

            if (count(array_unique($changes)) !== count($changes)) {
                throw new \RuntimeException('Email operator tujuan duplikat; tidak ada akun yang diubah.');
            }

            foreach ($changes as $userId => $email) {
                $owner = DB::table('users')->where('email', $email)->where('id', '!=', $userId)->exists();
                if ($owner) {
                    throw new \RuntimeException("Email {$email} sudah digunakan akun lain; tidak ada akun yang diubah.");
                }
            }

            foreach ($changes as $userId => $email) {
                DB::table('users')->where('id', $userId)->update([
                    'email' => $email,
                    'updated_at' => now(),
                ]);
            }
        });

        Schema::create('output_discussions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('output_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('message')->nullable();
            $table->string('original_name')->nullable();
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();
            $table->index(['output_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('output_discussions');
    }
};
