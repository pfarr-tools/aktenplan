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
use Illuminate\Support\Str;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\Style\Table;
use PhpOffice\PhpWord\Writer\Word2007;

abstract class AbstractWordBasedLabel extends AbstractOutput
{

    public $icon = 'fa-file-word';
    public $extension = 'docx';

    protected const COLUMNS = 3;
    protected const ROWS = 8;
    protected const COLUMN_WIDTH = 7;
    protected const ROW_HEIGHT = 3.5;
    protected const MARGIN_TOP = 3;
    protected const MARGIN_LEFT = 0.6;
    protected const FIX_COL_WIDTH = [];
    protected const FIX_ROW_HEIGHT = [];
    protected const FONT_SIZE = 14;



    public function render(Request $request, Signature $signature, $key, $col, $row, $label, $extension)
    {
        $doc = new PhpWord();
        $doc->setDefaultFontSize(1);
        $section = $doc->addSection(
            [
                'orientation' => 'portrait',
                'pageSizeH' => Converter::cmToTwip(29.7),
                'pageSizeW' => Converter::cmToTwip(21),
                'marginTop' => Converter::cmToTwip(static::MARGIN_TOP),
                'marginBottom' => Converter::cmToTwip(0),
                'marginLeft' => Converter::cmToTwip(static::MARGIN_LEFT),
                'marginRight' => Converter::cmToTwip(0),
            ]
        );

        $table = $section->addTable([
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'alignment' => JcTable::CENTER,
            'layout' => Table::LAYOUT_FIXED,
        ]);

        for ($y = 1; $y<=static::ROWS; $y++) {
            $table->addRow(Converter::cmToTwip(static::FIX_ROW_HEIGHT[$y] ?? static::ROW_HEIGHT));
            for ($x = 1; $x<=static::COLUMNS; $x++) {
                $cell = $table->addCell(Converter::cmToTwip(static::FIX_COL_WIDTH[$x] ?? static::COLUMN_WIDTH), ['valign' => 'top', 'alignment' => Jc::LEFT]);
                if (($col == $x) && ($row == $y)) {
                    $cell->addText($this->getLabelText($signature, $label), ['name' => 'Helvetica Condensed', 'size' => static::FONT_SIZE, 'bold' => true]);
                }
            }
        }

        $fileName = $this->fileName($signature, $key, $col, $row, $label);
        $filePath = storage_path('app/labels/'.$fileName);
        $writer = new Word2007($doc);
        $writer->save($filePath);
        return $filePath;
    }

    public function getLabelText(Signature $signature, $label)
    {
        return $signature->sign.(is_numeric(Str::substr($label, 0, 1))  ? '_' : ' ').$label;
    }


}
