<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ImageUploader
{
    /**
     * Déplace un fichier uploadé dans public/<dossier> et retourne le chemin relatif.
     */
    public static function store(UploadedFile $file, string $folder = 'images/products'): string
    {
        $folder = trim($folder, '/');
        $directory = public_path($folder);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        $file->move($directory, $filename);

        return $folder.'/'.$filename;
    }

    /**
     * Supprime une image locale sans jamais toucher aux images par défaut.
     */
    public static function delete(?string $path): void
    {
        if (blank($path) || ! str_starts_with($path, 'images/')) {
            return;
        }

        if (str_contains($path, 'images/defaults/')) {
            return;
        }

        $fullPath = public_path($path);

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
