<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';
    public $timestamps = false;
    protected $fillable = [
        'no_faktur', 'pemasok_id', 'tanggal', 'status_verifikasi',
        'status_bayar', 'jatuh_tempo', 'dibuat_oleh', 'diverifikasi_oleh', 'tanggal_jatuh_tempo'
    ];

    protected $casts = [
    'tanggal' => 'date',
    'tanggal_jatuh_tempo' => 'date',
    ];
    public function pemasok() { return $this->belongsTo(Pemasok::class, 'pemasok_id'); }
    public function details() { return $this->hasMany(DetailPenerimaan::class, 'penerimaan_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function verifikator() { return $this->belongsTo(User::class, 'diverifikasi_oleh'); }

    
}
