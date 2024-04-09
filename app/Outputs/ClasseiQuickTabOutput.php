<?php

namespace App\Outputs;

use App\Models\Signature;
use App\Outputs\AbstractOutput;
use Illuminate\Http\Request;

class ClasseiQuickTabOutput extends AbstractWordBasedLabel
{
    public $title = 'Classei Quick Tab';
    public $hasRows = true;
    public $maxCols = 3;
    public $maxRows = 8;
    public $colorWarning = true;


    protected const COLUMNS = 3;
    protected const ROWS = 8;
    protected const COLUMN_WIDTH = 7;
    protected const ROW_HEIGHT = 3.5;
    protected const MARGIN_TOP = 3.1;
    protected const MARGIN_LEFT = 0.65;
    protected const FIX_ROW_HEIGHT = [
        4 => 4.4,
        8 => 0.9,
    ];
    protected const FIX_COL_WIDTH = [
        3 => 6,
    ];

    protected const FONT_SIZE = 14;


}
