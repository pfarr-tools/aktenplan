<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Signature extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $with = 'parent';
    protected $appends = ['color'];

    public function keywords()
    {
        return $this->hasMany(Keyword::class, 'reference', 'sign');
    }

    public function parent()
    {
        return $this->belongsTo(Signature::class, 'parent_sign', 'sign');
    }

    public function oldSignatures()
    {
        return $this->hasMany(OldSignature::class, 'new_sign', 'sign');
    }

    public function getParentSignAttribute() {
        if (Str::length($this->sign) == 1) return null;
        return trim(Str::substr($this->sign, 0, -1), '.');
    }

    public function getColorAttribute()
    {
        switch (Str::substr($this->sign, 0, 1)) {
            case 1:
                return '28b9e3';
            case 2:
                return 'feafd7';
            case 3:
                return '7df80f';
            case 4:
                return 'f89100';
            case 5:
                return 'fe3200';
            case 6:
                return 'deb07e';
            case 7:
                return 'dbd7d4';
            case 8:
                return 'c6c6ea';
            case 9:
                return 'a236e0';
        }
        return 'ffffff';
    }
}
