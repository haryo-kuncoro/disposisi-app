<?php

namespace App\Controllers;

use App\Libraries\Auth;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url', 'text', 'app'];

    /** Jumlah baris per halaman */
    protected int $perPage = 10;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    protected function user(): array
    {
        return Auth::user() ?? [];
    }

    protected function sukses(string $pesan)
    {
        return redirect()->back()->with('success', $pesan);
    }

    protected function gagal(string $pesan)
    {
        return redirect()->back()->with('error', $pesan);
    }

    /** Throw 404 halaman tidak ditemukan. */
    protected function tidakAda(): never
    {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    /** Hanya izinkan redirect internal (cegah open redirect). */
    protected function amanUrl(?string $url, string $default = '/dashboard'): string
    {
        $url = (string) $url;
        return ($url !== '' && $url[0] === '/' && ! str_starts_with($url, '//') && ! str_contains($url, '\\')) ? $url : $default;
    }

    /** Pagination dari query builder dengan search. Return [rows, pager]. */
    protected function paginasi($builder, string $group = 'default', ?int $perPage = null): array
    {
        $perPage ??= $this->perPage;
        $page  = max(1, (int) ($this->request->getGet('page') ?: 1));
        $total = (clone $builder)->countAllResults(false);
        $rows  = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        $pager = service('pager');
        $pager->setPath(current_url(), $group);
        $html  = $pager->makeLinks($page, $perPage, $total, 'bootstrap_full', 0, $group);
        return [$rows, $html, $total];
    }
}
