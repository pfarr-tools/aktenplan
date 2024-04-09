<?php
/*
 * Aktenplansuche
 *
 * @package aktenplan
 * @author Christoph Fischer <chris@toph.de>
 * @copyright (c) Christoph Fischer, https://christoph-fischer.de
 * @license https://www.gnu.org/licenses/gpl-3.0.txt GPL 3.0 or later
 * @link https://codeberg.org/pfarr.tools/aktenplan/
 * @version git: $Id$
 *
 * Aktenplan is based on the Laravel framework (https://laravel.com).
 * This file may contain code created by Laravel's scaffolding functions.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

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
