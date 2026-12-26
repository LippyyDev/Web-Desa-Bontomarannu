<?php

namespace App\Controllers\Admin;

use App\Controllers\ProtectedController;
use App\Libraries\LetterGuide;

class LetterGuideController extends ProtectedController
{
    public function index()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return view('Admin/letter_guide/index', [
            'title' => 'Panduan Surat | Website Desa Bonto Marannu',
            'umum'  => LetterGuide::umum(),
            'jenis' => LetterGuide::jenisSurat(),
        ]);
    }
}
