<?php /** Field bersama form disposisi (buat & teruskan). Var: $penerima, $p (prefix id) */ ?>
<div class="mb-3">
    <label class="form-label">Penerima <span class="text-danger">*</span></label>
    <input type="search" class="form-control form-control-sm mb-2" placeholder="Cari nama / jabatan…" data-filter-list="#list-<?= $p ?>">
    <div class="recipient-list" id="list-<?= $p ?>">
        <?php foreach ($penerima as $r): ?>
        <label class="recipient-item">
            <input class="form-check-input mt-0" type="checkbox" name="penerima[]" value="<?= $r['id'] ?>">
            <span class="flex-grow-1"><b><?= esc($r['nama']) ?></b><br><small><?= esc($r['jabatan'] ?: '-') ?></small></span>
            <?= badge($r['role'], 'role') ?>
        </label>
        <?php endforeach ?>
        <?php if (! $penerima): ?><div class="empty py-3">Belum ada pengguna lain yang dapat dipilih.</div><?php endif ?>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">Instruksi</label>
    <div class="row g-1">
        <?php foreach (daftar_instruksi() as $k => $lbl): ?>
        <div class="col-sm-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="instruksi[]" value="<?= $k ?>" id="<?= $p ?>-<?= $k ?>">
            <label class="form-check-label" for="<?= $p ?>-<?= $k ?>"><?= esc($lbl) ?></label></div></div>
        <?php endforeach ?>
    </div>
</div>
<div class="row g-3">
    <div class="col-sm-6"><label class="form-label">Prioritas</label>
        <select class="form-select" name="prioritas"><?php foreach (\App\Models\DisposisiModel::PRIORITAS as $k => $lbl): ?><option value="<?= $k ?>" <?= $k === 'normal' ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach ?></select></div>
    <div class="col-sm-6"><label class="form-label">Batas Waktu</label>
        <input type="date" class="form-control" name="batas_waktu" min="<?= date('Y-m-d') ?>"></div>
    <div class="col-12"><label class="form-label">Catatan / Arahan</label>
        <textarea class="form-control" name="catatan" rows="3" maxlength="2000" placeholder="Arahan tambahan untuk penerima…"></textarea></div>
</div>
