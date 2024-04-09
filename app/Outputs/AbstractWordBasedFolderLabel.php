<?php

namespace App\Outputs;

use App\Models\Signature;
use Illuminate\Http\Request;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\Style\Table;
use PhpOffice\PhpWord\Writer\Word2007;

abstract class AbstractWordBasedFolderLabel extends AbstractOutput
{

    public $icon = 'fa-file-word';
    public $extension = 'docx';

    protected const COLUMNS = 4;
    protected const COLUMN_WIDTH = 6.1;
    protected const MARGIN_X = 2.6;
    protected const MARGIN_Y = 0.9;
    protected const FONT_SIZE_SIGN = 50;
    protected const FONT_SIZE_LABEL = 32;

    public function render(Request $request, Signature $signature, $key, $col, $row, $label, $extension)
    {
        $doc = new PhpWord();
        $doc->setDefaultFontSize(1);
        $section = $doc->addSection(
            [
                'orientation' => 'landscape',
                'pageSizeH' => Converter::cmToTwip(21),
                'pageSizeW' => Converter::cmToTwip(29.7),
                'marginTop' => Converter::cmToTwip(static::MARGIN_Y),
                'marginBottom' => Converter::cmToTwip(static::MARGIN_Y),
                'marginLeft' => Converter::cmToTwip(static::MARGIN_X),
                'marginRight' => Converter::cmToTwip(static::MARGIN_X),
            ]
        );



        $table = $section->addTable([
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'alignment' => JcTable::CENTER,
            'layout' => Table::LAYOUT_FIXED,
        ]);
        $table->addRow(Converter::cmToTwip(2.97));
        for ($i=1; $i<=static::COLUMNS; $i++) {
            $cell = $table->addCell(Converter::cmToTwip(static::COLUMN_WIDTH), ['valign' => 'bottom', 'alignment' => Jc::CENTER]);
            if ($i == $col) {
                $cell->addText($signature->sign, ['name' => 'Helvetica Condensed', 'size' => static::FONT_SIZE_SIGN, 'bold' => true], ['align' => 'center']);
            }
        }
        $table->addRow(Converter::cmToTwip(1.16));
        for ($i=1; $i<=static::COLUMNS; $i++) {
            $cell = $table->addCell(Converter::cmToTwip(static::COLUMN_WIDTH),
                ['valign' => 'bottom', 'alignment' => Jc::CENTER, 'bgColor' => $i==$col ? $signature->color : '']);
        }
        $table->addRow(Converter::cmToTwip(15));
        for ($i=1; $i<=static::COLUMNS; $i++) {
            $cell = $table->addCell(Converter::cmToTwip(static::COLUMN_WIDTH), ['valign' => 'top', 'alignment' => Jc::CENTER]);
            if ($i == $col) {
                $cell->addTextBreak(1, ['name' => 'Helvetica Condensed', 'size' => static::FONT_SIZE_LABEL, 'bold' => true]);
                $cell->addText($label, ['name' => 'Helvetica Condensed', 'size' => static::FONT_SIZE_LABEL, 'bold' => true], ['align' => 'center']);
            }
        }

        $fileName = $this->fileName($signature, $key, $col, $row, $label);
        $filePath = storage_path('app/labels/'.$fileName);
        $writer = new Word2007($doc);
        $writer->save($filePath);
        return $filePath;
    }


}
