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

namespace App\Console\Commands;

use App\Models\Keyword;
use App\Models\OldSignature;
use App\Models\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportSignaturesFromExcel extends Command
{
    public const AP_SOURCE = 'aktenplan.xlsm';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'aktenplan:import';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import complete list of signatures from OKR Excel file (aktenplan.xlsm)';

    protected $folders = [];

    /**
     * @param $path
     * @return array
     */
    protected function getFolderList($path) {
        $folders = [];
        $folderList = explode("\n", file_get_contents($path));
        foreach ($folderList as $folder) {
            if (!trim($folder)) continue;
            $lastPart = Str::afterLast($folder, '\\');
            while (!is_numeric(Str::substr($lastPart, 0, 1))) {
                $folder = Str::beforeLast($folder, '\\');
                $lastPart = Str::afterLast($folder, '\\');

            }
            $sign = Str::before(Str::afterLast($folder, '\\'), ' ');
            $folders[$sign] = $folder;
        }
        return $folders;
    }

    /**
     * @param $sign
     * @return mixed|null
     */
    protected function getFolder($sign) {
        if (isset($this->folders[$sign])) return $this->folders[$sign];
        while ((!isset($this->folders[$sign])) && $sign != '') $sign = substr($sign, 0, -1);
        if (!$sign) return null;
        return $this->folders[$sign];
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->folders = $this->getFolderList(storage_path('app/ap22.txt'));

        if (!file_exists(base_path(static::AP_SOURCE))) {
            $this->error('Source file "'.base_path(static::AP_SOURCE).'" not found');
            return;
        }

        $signatures = [];

        $reader = IOFactory::load(base_path(static::AP_SOURCE));

        // Step 1: Read new signatures
        $sheet = $reader->getSheetByName('Apl_Gemeinde');
        $maxRow = $sheet->getHighestRow('B');

        DB::table('signatures')->truncate();
        $this->withProgressBar(range(3, $maxRow), function($row) use ($sheet, &$signatures) {
            if ($sheet->getCell('B'.$row)->getValue() != '') {
                $sign = str_replace('°', '', $sheet->getCell('B' . $row)->getValue());
                $title = $sheet->getCell('C' . $row)->getValue();
                Signature::create(['sign' => $sign, 'title' => $title, 'folder_path' => $this->getFolder($sign)]);
                $signatures[$sign] = $title;
            }
        });

        $this->line('');
        $this->line(Signature::count().' signatures imported');
        $this->output->newLine(2);

        // Step 2: Read old signatures
        $this->folders = $this->getFolderList(storage_path('app/ap.txt'));
        $sheet = $reader->getSheetByName('PC im Pfarramt - Mapping');
        $maxRow = $sheet->getHighestRow('A');

        DB::table('old_signatures')->truncate();
        $this->withProgressBar(range(3, $maxRow), function($row) use ($sheet, $signatures) {
            if ($sheet->getCell('A'.$row)->getValue() != '') {

                $sign = str_replace('°', '', $sheet->getCell('C' . $row)->getValue());

                if (isset($signatures[$sign])) {
                    $oldSign = str_replace('°', '', $sheet->getCell('A' . $row)->getValue());
                    if ($oldSign != $sign) {
                        $oldTitle = $sheet->getCell('B' . $row)->getValue();
                        OldSignature::create([
                            'sign' => $oldSign,
                            'title' => $oldTitle,
                            'new_sign' => $sign,
                            'folder_path' => $this->getFolder(trim($oldSign)),
                        ]);
                    }
                }

            }
        });

        $this->line('');
        $this->line(OldSignature::count().' old signatures imported');
        $this->output->newLine(2);

        // Step 3: Read keywords
        $sheet = $reader->getSheetByName('Stichwortverzeichnis');
        $maxRow = $sheet->getHighestRow('A');

        DB::table('keywords')->truncate();

        $lastHeading = '';
        $this->withProgressBar(range(2, $maxRow), function($row) use ($sheet, $signatures, &$lastHeading) {
            if ($sheet->getCell('C'.$row)->getValue() != '') {
                $sign = str_replace('°', '', $sheet->getCell('C' . $row)->getValue());
                if (isset($signatures[$sign])) {
                    $title = $sheet->getCell('A'.$row)->getValue();
                    if (substr(trim($title), 0, 1) == '-') {
                        $title = $lastHeading.', '.Str::after($title, '- ');
                    }
                    Keyword::create(['reference' => $sign, 'title' => $title]);
                }

            } else {
                $lastHeading = $sheet->getCell('A'.$row)->getValue();
            }
        });

        $this->line('');
        $this->line(Keyword::count().' keywords imported');
        $this->output->newLine(2);


    }
}
