<?= $this->extend('layouts/auth') ?>
<?= $this->section('title') ?>Masuk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<form action="<?= site_url('masuk') ?>" method="post" autocomplete="on">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label" for="login">Username atau Email</label>
        <div class="input-icon"><i class="bi bi-person"></i>
            <input type="text" id="login" name="login" class="form-control" value="<?= esc(old('login')) ?>" required maxlength="150" autofocus autocomplete="username"></div>
    </div>
    <div class="mb-4">
        <label class="form-label" for="password">Password</label>
        <div class="input-group">
            <div class="input-icon flex-grow-1"><i class="bi bi-lock"></i>
                <input type="password" id="password" name="password" class="form-control" required maxlength="200" autocomplete="current-password" style="border-top-right-radius:0;border-bottom-right-radius:0"></div>
            <button class="btn btn-soft" type="button" data-toggle-pass="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
    </div>
    <div class="mb-4">
        <div class="captcha-box" id="captcha" role="checkbox" aria-checked="false" tabindex="0" data-url="<?= site_url('captcha/tantangan') ?>">
            <span class="captcha-check"><i class="bi bi-check-lg"></i></span>
            <span class="captcha-label" id="captcha-label">Saya bukan robot</span>
            <span class="captcha-brand"><i class="bi bi-shield-lock"></i><br>Anti-bot</span>
        </div>
        <input type="hidden" name="captcha_nonce" id="captcha_nonce" value="">
        <input type="hidden" name="captcha_solusi" id="captcha_solusi" value="">
        <div class="hp-field" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <noscript><div class="small text-danger mt-1">Aktifkan JavaScript untuk menyelesaikan verifikasi.</div></noscript>
    </div>
    <button class="btn btn-orange w-100 py-2" type="submit" id="btn-masuk" disabled><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</button>
</form>
<p class="text-center text-muted small mt-4 mb-0">Lupa password? Hubungi administrator untuk reset.</p>
<?= $this->endSection() ?>
