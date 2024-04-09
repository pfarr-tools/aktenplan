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
