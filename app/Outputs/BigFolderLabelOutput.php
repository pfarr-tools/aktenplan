<?php

namespace App\Outputs;

use App\Models\Signature;
use App\Outputs\AbstractOutput;
use Illuminate\Http\Request;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\Style\Table;
use PhpOffice\PhpWord\Writer\Word2007;
use PhpOffice\PhpWord\Shared\Converter;

class BigFolderLabelOutput extends AbstractWordBasedFolderLabel
{

    public $title = 'Etikett für breite Ordnerrücken (A4)';
    public $maxCols = 4;
    public $maxRows = 1;

    protected const COLUMNS = 4;
    protected const COLUMN_WIDTH = 6.1;
    protected const MARGIN_X = 2.6;
    protected const MARGIN_Y = 0.9;
    protected const FONT_SIZE_SIGN = 50;
    protected const FONT_SIZE_LABEL = 32;

}
