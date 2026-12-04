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
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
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
     * Normalise a workbook cell into a nullable, trimmed UTF-8 string.
     */
    protected function cleanCell($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $value));

        return $text === '' ? null : $text;
    }

    function humanReadableFileSize($filePath)
    {
        $bytes = File::size($filePath); // Get file size in bytes
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB']; // Units for conversion

        // Calculate the unit based on the size
        $power = $bytes > 0 ? floor(log($bytes, 1024)) : 0;

        // Convert the size to a human-readable format
        $size = number_format($bytes / pow(1024, $power), 2) . ' ' . $units[$power];

        return $size;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $start = Carbon::now();
        $this->folders = $this->getFolderList(storage_path('app/ap22.txt'));

        if (!file_exists(base_path(static::AP_SOURCE))) {
            $this->error('Source file "'.base_path(static::AP_SOURCE).'" not found');
            return;
        }

        $size = $this->humanReadableFileSize(base_path(static::AP_SOURCE));
        $this->info('Importing data from '.static::AP_SOURCE.' ('.$size.', this may take a while)...');

        $signatures = [];

        $reader = IOFactory::load(base_path(static::AP_SOURCE));
        $this->line('Read '.$size.' in '.abs(Carbon::now()->diffInSeconds($start)).' seconds.');

        // Step 1: Read new signatures
        $sheet = $reader->getSheetByName('Apl_Gemeinde');
        $maxRow = $sheet->getHighestRow('B');

        DB::table('signatures')->truncate();
        $this->withProgressBar(range(3, $maxRow), function($row) use ($sheet, &$signatures) {
            if ($sheet->getCell('B'.$row)->getValue() != '') {
                $sign = str_replace('°', '', $sheet->getCell('B' . $row)->getValue());
                $title = $sheet->getCell('C' . $row)->getValue();
                Signature::create([
                    'sign' => $sign,
                    'title' => $title,
                    'folder_path' => $this->getFolder($sign),
                    'prescribed_records' => $this->cleanCell($sheet->getCell('G'.$row)->getValue()),
                    'formation_keywords' => $this->cleanCell($sheet->getCell('H'.$row)->getValue()),
                    'structure_proposal' => $this->cleanCell($sheet->getCell('I'.$row)->getValue()),
                    'filing_help' => $this->cleanCell($sheet->getCell('J'.$row)->getValue()),
                ]);
                $signatures[$sign] = $title;
            }
        });

        $this->line('');
        $this->line(Signature::count().' signatures imported');
        $this->output->newLine(2);

        // Step 1b: Querverweise (VERWEISE) aus dem Gesamtplan übernehmen
        $sheet = $reader->getSheetByName('APl_neu_gesamt');
        $maxRow = $sheet->getHighestRow('B');
        $references = 0;

        $this->withProgressBar(range(2, $maxRow), function ($row) use ($sheet, &$references) {
            $rawSign = $sheet->getCell('B'.$row)->getValue();
            $rawReferences = $this->cleanCell($sheet->getCell('L'.$row)->getValue());
            $crossReferences = $rawReferences === null ? null : str_replace('°', '', $rawReferences);

            if (($rawSign === null || trim((string) $rawSign) === '') || $crossReferences === null) {
                return;
            }

            $sign = str_replace('°', '', trim((string) $rawSign));
            if ($sign === '') {
                return;
            }

            $references += Signature::where('sign', $sign)->update(['cross_references' => $crossReferences]);
        });

        $this->line('');
        $this->line($references.' cross-reference lists imported');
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


        // Step 3: Build translation table
        $sheet = $reader->getSheetByName('APl_alt inkl. Auswertung');
        $maxRow = $sheet->getHighestRow('A');
        $newSign = [];

        $this->withProgressBar(range(3, $maxRow), function($row) use ($sheet, &$newSign) {
            if (($sheet->getCell('A'.$row)->getValue() != '') && ($sheet->getCell('D'.$row)->getValue() != '')) {
                $oldSign = str_replace('°', '', $sheet->getCell('A' . $row)->getValue());
                $sign = str_replace('°', '', $sheet->getCell('D' . $row)->getValue());
                $newSign[$oldSign] = $sign;
            }
        });

        $this->line('');
        $this->line(count($newSign).' translations read');
        $this->output->newLine(2);


        // Step 4: Read keywords
        $sheet = $reader->getSheetByName('Stichwortverzeichnis');
        $maxRow = $sheet->getHighestRow('A');

        DB::table('keywords')->truncate();

        $lastHeading = '';
        $this->withProgressBar(range(2, $maxRow), function($row) use ($sheet, $signatures, &$lastHeading, $newSign) {
            if ($sheet->getCell('C'.$row)->getValue() != '') {
                $sign = str_replace('°', '', $sheet->getCell('C' . $row)->getValue());
                if (substr($sign, 0, 1)=='=') {
                    $sign = str_replace('°', '', $sheet->getCell('B' . $row)->getValue());
                    $sign = $newSign[$sign] ?? 'NONE';
                }
                $title = $sheet->getCell('A'.$row)->getValue();
                if (Str::contains($title, '- ','- ')) {
                    $title = $lastHeading.', '.Str::after($title, '- ');
                } else {
                    $lastHeading = $title;
                }
                if (isset($signatures[$sign]) && is_numeric(substr($sign, 0, 1))) {
                    Keyword::firstOrCreate(['reference' => $sign, 'title' => $title]);
                }

            } else {
                $title = $sheet->getCell('A'.$row)->getValue();
                if (!Str::contains($title, ' s.') && !Str::contains($title, '- ')) {
                    $lastHeading = trim($title);
                }
            }
        });

        $this->line('');
        $this->line(Keyword::count().' keywords imported');
        $this->output->newLine(2);

        $this->info('Done in '.abs(Carbon::now()->diffInSeconds($start)).' seconds');

    }
}
