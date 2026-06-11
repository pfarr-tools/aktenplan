<?php

namespace App\Outputs;

use App\Models\Signature;
use App\Outputs\AbstractOutput;
use Illuminate\Http\Request;

class ClasseiQuickTab extends AbstractOutput
{
    public $title = 'Classei Quick Tab';
    public $hasRows = true;
    public function render(Request $request, Signature $signature)
    {
        // TODO: Implement render() method.
    }
}
