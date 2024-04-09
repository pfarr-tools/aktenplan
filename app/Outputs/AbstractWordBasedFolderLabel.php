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
