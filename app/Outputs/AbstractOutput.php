<?php

namespace App\Outputs;

use App\Models\Signature;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class AbstractOutput
{
    public $title = '';

    public $extension = 'pdf';

    public $icon = 'fa-file-pdf';
    public $hasRows = false;

    public $description = '';
    public $maxCols = 1;
    public $maxRows = 1;
    public $colorWarning = false;

    abstract public function render(Request $request, Signature $signature, $key, $col, $row, $label, $extension);

    public function getKey()
    {
        return Str::replace(['App\\Outputs\\', 'Output'], ['', ''], get_called_class());
    }


    protected function fileName($signature, $key, $col, $row, $label)
    {
        return $signature->sign.'_'.$this->getKey().'_'.$col.'_'.$row.' '.$label.'.'.$this->extension;
    }


}
