<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComputerPrinter extends Model
{
    use HasFactory;

    public function printer()
    {
        return $this->belongsTo(Printer::class);
    }
}
