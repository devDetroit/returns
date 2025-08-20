<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RmaPackage extends Model
{
    use HasFactory;

    protected $table = 'rma_package';
    protected $primaryKey = 'tracking_number';
    public $incrementing = false; // porque es VARCHAR, no auto_increment
    protected $keyType = 'string';

    protected $fillable = [
        'tracking_number',
        'deposco_rma_id',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function rma()
    {
        return $this->belongsTo(Rma::class, 'deposco_rma_id', 'deposco_rma_id');
    }
}
