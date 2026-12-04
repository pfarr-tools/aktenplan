<?php
// app/Jobs/ProcessUploadedFile.php

namespace App\Jobs;

use App\Models\Keyword;
use App\Models\OldSignature;
use App\Models\Signature;
use App\Services\UploadProgressStore;
use Carbon\Carbon;
use Closure;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ProcessUploadedFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $path,
        public string $uploadId
    ) {}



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
     * @param $filePath
     * @return string
     */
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

    protected function line($message) {
        UploadProgressStore::append($this->uploadId, $message);
    }


    protected function withProgressBar($message, $totalSteps, Closure $callback) {
        if (is_iterable($totalSteps)) {
            $step = 0;
            foreach ($totalSteps as $key => $value) {
                $step++;
                $this->line($message.' ['.$step.'/'.count($totalSteps).'] '.(int)(($step/count($totalSteps))*100).'%');
                $callback($value, $key);
            }
        }
    }



    /**
     * @return void
     */
    public function handle()
    {
        try {
            $this->import();
        } catch (\Throwable $exception) {
            UploadProgressStore::fail($this->uploadId, $exception->getMessage());
            throw $exception;
        }
    }

    /**
     * @return void
     */
    protected function import()
    {

        Log::debug('Neuer Aktenplan hochgeladen, Verarbeitung beginnt...');
        $this->line('Upload #'.$this->uploadId." erfolgreich hochgeladen.\n");

        $start = Carbon::now();
        $this->line('Lese Ordnerliste für den landeskirchlichen Aktenplan...');
        $this->folders = $this->getFolderList(storage_path('app/ap22.txt'));
        $this->line(count($this->folders)." Ordner aus der SharePoint-Struktur gelesen.\n");

        if (!file_exists($this->path)) {
            $message = 'Datendatei "'.$this->path.'" nicht gefunden.';
            $this->line('FEHLER: '.$message);
            UploadProgressStore::fail($this->uploadId, $message);
            return;
        }

        $size = $this->humanReadableFileSize($this->path);
        $this->line('Importiere Daten aus '.$this->path.' ('.$size.', das kann eine Weile dauern)...');

        $signatures = [];

        $reader = IOFactory::load($this->path);
        $this->line($size.' in '.abs(Carbon::now()->diffInSeconds($start))." Sekunden gelesen.\n");

        // Step 1: Read new signatures
        $sheet = $reader->getSheetByName('Apl_Gemeinde');
        $maxRow = $sheet->getHighestRow('B');

        DB::table('signatures')->truncate();
        $this->withProgressBar('Importiere Signaturen...', range(3, $maxRow), function($row) use ($sheet, &$signatures) {
            if ($sheet->getCell('B'.$row)->getValue() != '') {
                $sign = str_replace('°', '', $sheet->getCell('B' . $row)->getValue());
                $title = $sheet->getCell('C' . $row)->getValue();
                Signature::create(['sign' => $sign, 'title' => $title, 'folder_path' => $this->getFolder($sign)]);
                $signatures[$sign] = $title;
            }
        });

        $this->line(Signature::count()." Signaturen importiert.\n");

        // Step 2: Read old signatures
        $this->folders = $this->getFolderList(storage_path('app/ap.txt'));
        $sheet = $reader->getSheetByName('PC im Pfarramt - Mapping');
        $maxRow = $sheet->getHighestRow('A');

        DB::table('old_signatures')->truncate();
        $this->withProgressBar('Importiere alte Signaturen...', range(3, $maxRow), function($row) use ($sheet, $signatures) {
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

        $this->line(OldSignature::count()." alte Signaturen importiert.\n");


        // Step 3: Build translation table
        $sheet = $reader->getSheetByName('APl_alt inkl. Auswertung');
        $maxRow = $sheet->getHighestRow('A');
        $newSign = [];

        $this->withProgressBar('Lese Verweise...', range(3, $maxRow), function($row) use ($sheet, &$newSign) {
            if (($sheet->getCell('A'.$row)->getValue() != '') && ($sheet->getCell('D'.$row)->getValue() != '')) {
                $oldSign = str_replace('°', '', $sheet->getCell('A' . $row)->getValue());
                $sign = str_replace('°', '', $sheet->getCell('D' . $row)->getValue());
                $newSign[$oldSign] = $sign;
            }
        });

        $this->line(count($newSign)." Verweise gelesen.\n");


        // Step 4: Read keywords
        $sheet = $reader->getSheetByName('Stichwortverzeichnis');
        $maxRow = $sheet->getHighestRow('A');

        DB::table('keywords')->truncate();

        $lastHeading = '';
        $this->withProgressBar('Importiere Stichwortverzeichnis...', range(2, $maxRow), function($row) use ($sheet, $signatures, &$lastHeading, $newSign) {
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

        $this->line(Keyword::count().' Stichworte importiert.');

        $this->line('FERTIG: Import abgeschlossen in  '.abs(Carbon::now()->diffInSeconds($start))." Sekunden.\n");
        UploadProgressStore::finish($this->uploadId);

        Log::debug('Neuer Aktenplan hochgeladen, Verarbeitung abgeschlossen.');

    }
}
