<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OldSignature extends Model
{

    protected $guarded = [];

    public function newSignature()
    {
        return $this->belongsTo(Signature::class, 'new_sign', 'sign');
    }
}
