<?php

namespace App\Outputs;

use App\Models\Signature;
use App\Outputs\AbstractOutput;
use Illuminate\Http\Request;

class SmallFolderLabelOutput extends AbstractWordBasedFolderLabel
{

    public $title = 'Etikett für schmale Ordnerrücken (A4)';
    public $maxCols = 7;
    public $maxRows = 1;
    protected const COLUMNS = 7;
    protected const COLUMN_WIDTH = 3.8;
    protected const MARGIN_X = 1.9;
    protected const MARGIN_Y = 0.9;
    protected const FONT_SIZE_SIGN = 36;
    protected const FONT_SIZE_LABEL = 24;
}
