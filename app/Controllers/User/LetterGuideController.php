<?php

namespace App\Controllers\User;

use App\Controllers\ProtectedController;
use App\Libraries\LetterGuide;

class LetterGuideController extends ProtectedController
{
    public function index()
    {
        if ($redirect = $this->guard(['user'])) {
            return $redirect;
        }

        return view('User/letter_guide/index', [
            'title' => 'Panduan Surat | Website Desa Bonto Marannu',
            'umum'  => LetterGuide::umum(),
            'jenis' => LetterGuide::jenisSurat(),
        ]);
    }
}
