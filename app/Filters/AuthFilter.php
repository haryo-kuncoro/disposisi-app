<?php

namespace App\Filters;

use App\Libraries\Auth;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Pemakaian: 'auth' (wajib login) atau 'auth:superadmin,admin' (wajib login + salah satu role).
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = Auth::user();
        if (! $user) {
            if ($request->is('get')) {
                session()->set('intended', (string) $request->getUri()->getPath());
            }
            return redirect()->to('/masuk')->with('warning', 'Silakan masuk terlebih dahulu.');
        }

        // Paksa ganti password bila diwajibkan
        $path = trim((string) $request->getUri()->getPath(), '/');
        if ((int) $user['must_change_password'] === 1 && ! in_array($path, ['profil/password', 'keluar'], true)) {
            return redirect()->to('/profil/password')->with('warning', 'Anda wajib mengganti password sebelum melanjutkan.');
        }

        if ($arguments && ! in_array($user['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody(view('errors/forbidden'));
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
