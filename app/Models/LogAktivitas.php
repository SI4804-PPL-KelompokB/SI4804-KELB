<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class LogAktivitas extends Model
{
    use HasFactory;

    protected $table = 'log_aktivitas';

    protected $fillable = [
        'user_id',
        'faskes_id',
        'aktivitas',
        'deskripsi',
        'tabel_terkait',
        'id_referensi',
        'ip_address',
        'user_agent',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function faskes()
    {
        return $this->belongsTo(Faskes::class, 'faskes_id');
    }

    public static function record(
        string $aktivitas,
        string $deskripsi,
        ?string $tabelTerkait = null,
        ?int $idReferensi = null,
        ?int $userId = null,
        ?int $faskesId = null
    ): self {
        $user = Auth::user();
        $finalUserId = $userId ?? ($user ? $user->id : null);
        $finalFaskesId = $faskesId ?? ($user ? $user->faskes_id : null);

        return self::create([
            'user_id'       => $finalUserId,
            'faskes_id'     => $finalFaskesId,
            'aktivitas'     => $aktivitas,
            'deskripsi'     => $deskripsi,
            'tabel_terkait' => $tabelTerkait,
            'id_referensi'  => $idReferensi,
            'ip_address'    => Request::ip() ?? '127.0.0.1',
            'user_agent'    => Request::userAgent() ?? 'System',
        ]);
    }
}
