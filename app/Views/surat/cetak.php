<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Lembar Disposisi<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="no-print d-flex gap-2 mb-3">
    <a href="<?= site_url('surat/' . $surat['id']) ?>" class="btn btn-soft"><i class="bi bi-arrow-left"></i> Kembali</a>
    <button class="btn btn-orange" data-print><i class="bi bi-printer me-1"></i> Cetak</button>
</div>
<div class="print-sheet">
    <div class="kop"><div style="font-size:18px;font-weight:700"><?= esc(strtoupper(setting('instansi_nama'))) ?></div>
        <div style="font-size:12px"><?= esc(setting('instansi_alamat')) ?><?= setting('instansi_telp') ? ' · Telp. ' . esc(setting('instansi_telp')) : '' ?></div></div>
    <div style="text-align:center;font-weight:700;margin-bottom:10px;font-size:15px">LEMBAR DISPOSISI</div>
    <table>
        <tr><td style="width:28%"><b>No. Agenda</b></td><td><?= esc($surat['nomor_agenda']) ?></td></tr>
        <tr><td><b>Nomor Surat</b></td><td><?= esc($surat['nomor_surat']) ?></td></tr>
        <tr><td><b>Tanggal Surat</b></td><td><?= tgl_panjang($surat['tanggal_surat']) ?></td></tr>
        <tr><td><b>Tanggal Diterima</b></td><td><?= tgl_panjang($surat['tanggal_terima']) ?></td></tr>
        <tr><td><b>Asal Surat</b></td><td><?= esc($surat['asal_surat']) ?></td></tr>
        <tr><td><b>Perihal</b></td><td><?= esc($surat['perihal']) ?></td></tr>
        <tr><td><b>Sifat / Kategori</b></td><td><?= esc(ucfirst($surat['sifat'])) ?> / <?= esc($kategori['nama'] ?? '-') ?></td></tr>
    </table>
    <div style="font-weight:700;margin:14px 0 6px">Riwayat Disposisi</div>
    <table>
        <thead><tr><th>No</th><th>Dari</th><th>Kepada</th><th>Instruksi &amp; Catatan</th><th>Batas</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (! $disposisi): ?><tr><td colspan="6" style="text-align:center">Belum ada disposisi</td></tr><?php endif ?>
        <?php foreach ($disposisi as $i => $d):
            $ins = array_map(fn ($k) => daftar_instruksi()[$k] ?? $k, (array) json_decode((string) $d['instruksi_standar'], true)); ?>
        <tr><td><?= $i + 1 ?></td><td><?= esc($d['dari_nama']) ?><br><small><?= esc($d['dari_jabatan']) ?></small></td>
            <td><?= esc($d['kepada_nama']) ?><br><small><?= esc($d['kepada_jabatan']) ?></small></td>
            <td><?= $ins ? '<ul style="margin:0;padding-left:16px"><li>' . implode('</li><li>', array_map('esc', $ins)) . '</li></ul>' : '' ?><?= esc($d['catatan']) ?>
                <?php if ($d['catatan_keputusan']): ?><br><i>Keputusan: <?= esc($d['catatan_keputusan']) ?></i><?php endif ?></td>
            <td><?= tgl($d['batas_waktu']) ?></td><td><?= esc(ucfirst($d['status'])) ?></td></tr>
        <?php endforeach ?></tbody>
    </table>
    <div style="margin-top:12px;font-size:11px;color:#555">Dicetak <?= tgl(date('Y-m-d H:i:s'), true) ?> oleh <?= esc(auth_user()['nama']) ?></div>
</div>
<?= $this->endSection() ?>
