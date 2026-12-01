<?php

namespace App\Http;

use apivalk\apivalk\Http\Request\File\File;

final class Upload
{
    public function name(File $file): string
    {
        return $file->getName();
    }
}
