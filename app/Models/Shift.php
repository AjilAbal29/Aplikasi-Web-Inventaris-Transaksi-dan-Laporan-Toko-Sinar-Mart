<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $table = 'shift';
    public $timestamps = false;
    protected $fillable = [
        'kasir_id', 'waktu_buka', 'waktu_tutup', 'modal_awal',
        'uang_fisik', 'selisih', 'terkunci', 'catatan_klarifikasi'
    ];

    public function kasir() { return $this->belongsTo(User::class, 'kasir_id'); }
    public function transaksis() { return $this->hasMany(Transaksi::class, 'shift_id'); }
}
