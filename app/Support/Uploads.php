<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class Uploads
{
    /**
     * Simpan berkas unggahan ke public/uploads/<folder> dan kembalikan nama filenya.
     * ponytail: simpan di public/uploads supaya tidak butuh storage:link (symlink butuh admin di Windows).
     */
    public static function store(UploadedFile $file, string $folder): string
    {
        $dir = public_path('uploads/'.$folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $name = $folder.'-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.$file->getClientOriginalExtension();
        $file->move($dir, $name);

        return $folder.'/'.$name;
    }
}
