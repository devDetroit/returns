<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Rma extends Model
{
    use HasFactory;

    protected $table = 'rma';
    protected $primaryKey = 'deposco_rma_id';
    public $incrementing = false; // porque es VARCHAR, no auto_increment
    protected $keyType = 'string';

    protected $fillable = [
        'deposco_rma_id',
        'current_status',
        'last_status_synced_at',
        'total_packages',
        'delivered_packages',
    ];

    protected $casts = [
        'last_status_synced_at' => 'datetime',
    ];

    public function packages()
    {
        return $this->hasMany(RmaPackage::class, 'deposco_rma_id', 'deposco_rma_id');
    }
}
