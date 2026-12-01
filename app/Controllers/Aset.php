<?php

namespace App\Controllers;

/** Menyajikan logo dari WRITEPATH (satu-satunya berkas yang bersifat publik). */
class Aset extends BaseController
{
    public function logo()
    {
        $nama = (string) setting('logo');
        $path = WRITEPATH . 'uploads/logo/' . $nama;
        if (! preg_match('/^[a-f0-9]{32}\.(png|jpg)$/', $nama) || ! is_file($path)) {
            $this->tidakAda();
        }
        $mime = str_ends_with($nama, '.png') ? 'image/png' : 'image/jpeg';
        return $this->response->download($path, null)->setContentType($mime)->inline()
            ->setHeader('Cache-Control', 'public, max-age=86400')->setHeader('X-Content-Type-Options', 'nosniff');
    }
}
