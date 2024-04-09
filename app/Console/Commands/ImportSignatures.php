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

class ImportSignatures extends Command
{
    public const AP_SOURCE = 'https://www.service.elk-wue.de/media/Dezernate/Dezernat_5/Referat_5.4.8/20220124_Aktenplan_LaKi2022.pdf';
    public const KEYWORDS_SOURCE = 'https://www.service.elk-wue.de/media/Dezernate/Dezernat_5/Referat_5.4.8/Stichwortverzeichnis_03_2024.pdf';
    public const MAPPING_SOURCE = 'https://www.service.elk-wue.de/media/Dezernate/Dezernat_5/Referat_5.4.8/Mapping-Tabelle__93.53-05-06-V07_5.4___SWA2cfc18cf7a8_.pdf';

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
    protected $description = 'Import complete list of signatures from OKR';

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

        Storage::put('import.pdf', file_get_contents(static::AP_SOURCE));
        exec('pdftotext -layout '.storage_path('app/import.pdf').' '.storage_path('app/import.txt'));

        DB::table('signatures')->truncate();

        $lines = explode("\n", file_get_contents(storage_path('app/import.txt')));
        $this->withProgressBar($lines, function ($line) {
            if (is_numeric(Str::substr($line, 0, 1))) {
                $sign = Str::before($line, ' ');
                $title = Str::trim(Str::substr($line, Str::length($sign)));
                Signature::create(['sign' => $sign, 'title' => $title, 'folder_path' => $this->getFolder($sign)]);
            }
        });

        $this->line('');
        $this->line(Signature::count().' signatures imported');
        $this->output->newLine(2);

        Storage::put('import2.pdf', file_get_contents(static::KEYWORDS_SOURCE));
        exec('pdftotext -layout '.storage_path('app/import2.pdf').' '.storage_path('app/import2.txt'));
        $lines = [];

        DB::table('keywords')->truncate();

        $lines = [];
        foreach (explode("\n", file_get_contents(storage_path('app/import2.txt'))) as $line) {
            if (Str::trim($line) == '') continue;
            if (Str::substr($line, 0, 1) == "\l") continue;
            if (Str::substr($line, 0, 9) == "Stichwort") continue;
            if (Str::length(Str::trim($line)) == 1) continue;
            if (Str::contains($line, 'Stichwortverzeichnis Stand:')) continue;
            if (Str::contains($line, ' s. ')) continue;
            if (trim($line) == 'e.V.') continue;
            if (Str::contains($line, 's.a.')) continue;
            if (trim($line) == 'Aktenplan-') continue;
            $lines[] = $line;
        }


        $swaps = [];
        foreach ($lines as $key => $line) {
            if (Str::substr(trim($line), 0, 1) == '°') $swaps[] = $key;
        }
        foreach ($swaps as $swap) {
            $tmp = $lines[$swap];
            $lines[$swap] = $lines[$swap+1].'                          '.$tmp;
            unset($lines[$swap+1]);
        }
        $filteredLines = array_values($lines);


        // resolve lists with dashes (-)
        $head = '';
        foreach ($filteredLines as $index => $line) {
            if (Str::substr(trim($line), 0,1) == '-') {
                $filteredLines[$index] = $head.Str::after($line, '  -');
            } else {
                $head = trim(Str::before($line, '°'));
            }
        }

        // re-assemble split lines;
        $collect = '';
        $lines = [];
        foreach ($filteredLines as $index => $line) {
            if (Str::contains($line, '°')) {
                $lines[] = trim($collect.$line);
                $collect = '';
            } else {
                $collect .= $line.' ';
            }
        }


        $this->withProgressBar($lines, function ($line)  {
            if (!Str::contains($line, '°')) return;
            $parts = explode('°', $line);
            Keyword::create(['reference' => trim($parts[1]), 'title' => trim($parts[0])]);
        });

        $this->line('');
        $this->line(Keyword::count().' key words imported');
        $this->output->newLine(2);


        $this->folders = $this->getFolderList(storage_path('app/ap.txt'));

        DB::table('old_signatures')->truncate();


        Storage::put('import3.pdf', file_get_contents(static::MAPPING_SOURCE));
        exec('pdftotext -layout ' . storage_path('app/import3.pdf') . ' ' . storage_path('app/import3.txt'));


        $record = ['oldSign' => '', 'oldTitle' => '', 'newSign' => '', 'newTitle' => ''];

        $flag = false;

        $parts = explode("\nNeues AZ", file_get_contents(storage_path('app/import3.txt')));
        $lines = explode("\n", $parts[0]);
        $this->withProgressBar($lines, function ($line) use (&$record, &$flag) {
            if (!trim($line)) return;
            if (Str::substr($line, 0, 6) == 'Stand:') return;
            if (Str::substr($line, 0, 8) == 'Altes AZ') return;
            if (Str::contains($line, '   Landeskirchlicher Aktenplan')) return;
            if (Str::contains($line, '   PC im Pfarramt - Vergleich')) return;
            $ctr = 0;
            $startWithCircle = (Str::substr($line, 0, 1) == '°');
            if ($startWithCircle) {
                $fragment = Str::substr(Str::before($line, ' '), 1);
                $record['oldSign'] .= $fragment . ' ';
                $line = trim(Str::after($line, $fragment));
                $fragment = trim(Str::before($line, '   '));
                $record['oldTitle'] .= $fragment . ' ';
                $line = trim(Str::after($line, $fragment));
            } else {
                $flag = true;
                $ctr = strlen($line) - strlen(trim($line));
                if ($ctr < 20) {
                    $record['oldTitle'] .= Str::before(trim($line), '   ') . ' ';
                    $line = trim(Str::after(trim($line), '   '));
                }
                $line = trim(Str::after(trim($line), '   '));
            }
            if (Str::substr(trim($line), 0, 1) == '°') {
                $record['newSign'] .= Str::substr(Str::before($line, '   '), 1) . ' ';
                $line = trim(Str::after($line, '   '));
            }
            $record['newTitle'] .= trim($line) . ' ';
            // commit:
            if ($startWithCircle) {
                $flag = false;
                if (trim($record['oldSign']) != trim($record['newSign'])) {
                    OldSignature::create([
                        'sign' => trim($record['oldSign']),
                        'title' => trim($record['oldTitle']),
                        'new_sign' => trim($record['newSign']),
                        'folder_path' => $this->getFolder(trim($record['oldSign'])),
                    ]);
                }
                $record = ['oldSign' => '', 'oldTitle' => '', 'newSign' => '', 'newTitle' => ''];
            }
        });

        $this->line('');
        $this->line(OldSignature::count() . ' old signatures imported');


        foreach (glob(storage_path('app/import*')) as $file) unlink($file);
        foreach (glob(storage_path('app/app/import*')) as $file) unlink($file);

    }
}
