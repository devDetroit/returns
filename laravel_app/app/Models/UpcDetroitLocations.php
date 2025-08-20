<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UpcDetroitLocations extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'upcdetroitlocationsoriginal';
    protected $fillable = ['LocationNumber', 'Item', 'UPC', 'LocationStorageType', 'Facility'];
    public $timestamps = false;
    protected $primaryKey = 'Item';
    public $incrementing = false;
    protected $keyType = 'string';
}
