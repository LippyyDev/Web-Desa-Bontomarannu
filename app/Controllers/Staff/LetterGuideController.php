<?php

namespace App\Controllers\Staff;

use App\Controllers\ProtectedController;
use App\Libraries\LetterGuide;

class LetterGuideController extends ProtectedController
{
    public function index()
    {
        if ($redirect = $this->guard(['staf'])) {
            return $redirect;
        }

        return view('Staff/letter_guide/index', [
            'title' => 'Panduan Surat | Website Desa Bonto Marannu',
            'umum'  => LetterGuide::umum(),
            'jenis' => LetterGuide::jenisSurat(),
        ]);
    }
}
