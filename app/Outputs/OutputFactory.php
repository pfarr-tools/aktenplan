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

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OutputFactory
{

    /**
     * @return array
     */
    public static function list(): Collection
    {
        $items = collect();
        foreach (glob(app_path('Outputs/*Output.php')) as $file) {
            if (Str::contains($file, 'Abstract')) continue;
            $key = Str::replace('Output', '', pathinfo($file, PATHINFO_FILENAME));
            $className = 'App\\Outputs\\' . $key . 'Output';
            $outputClass = new $className();
            $items->push([
                'class' => $className,
                'title' => $outputClass->title,
                'key' => $key,
                'extension' => $outputClass->extension,
                'icon' => $outputClass->icon,
                'hasRows' => $outputClass->hasRows,
                'maxCols' => $outputClass->maxCols,
                'maxRows' => $outputClass->maxRows,
                'colorWarning' => $outputClass->colorWarning,
            ]);
        }
        $items = $items->sortBy('title');
        return $items;
    }

    /**
     * @param $key
     * @return AbstractOutput
     * @throws \Exception
     */
    public static function get($key): AbstractOutput
    {
        $className = 'App\\Outputs\\'.$key.'Output';
        if (class_exists($className)) return new $className();
        else throw new \Exception('Output class not found');
    }

}
