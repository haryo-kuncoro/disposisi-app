<?php

namespace App\Controllers;

use Config\Database;

class Notifikasi extends BaseController
{
    public function index()
    {
        $b = Database::connect()->table('notifikasi')->where('user_id', $this->user()['id'])->orderBy('id', 'DESC');
        [$rows, $pager, $total] = $this->paginasi($b, 'default', 15);
        return view('notifikasi/index', compact('rows', 'pager', 'total'));
    }

    public function buka(int $id)
    {
        $db = Database::connect();
        $n = $db->table('notifikasi')->where('id', $id)->where('user_id', $this->user()['id'])->get()->getRowArray();
        if (! $n) {
            $this->tidakAda();
        }
        if (! $n['dibaca_at']) {
            $db->table('notifikasi')->where('id', $id)->update(['dibaca_at' => date('Y-m-d H:i:s')]);
        }
        return redirect()->to($this->amanUrl($n['url'], '/notifikasi'));
    }

    public function bacaSemua()
    {
        Database::connect()->table('notifikasi')->where('user_id', $this->user()['id'])->where('dibaca_at', null)->update(['dibaca_at' => date('Y-m-d H:i:s')]);
        return $this->sukses('Semua notifikasi ditandai sudah dibaca.');
    }
}
