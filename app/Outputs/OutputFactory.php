<?php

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
