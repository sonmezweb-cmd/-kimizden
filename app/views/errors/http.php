<?php
$default = match ((int)$code) { 404 => t('error.not_found'), 403 => t('error.forbidden'), 405 => t('error.method'), 429 => t('auth.too_many'), default => t('error.generic') };
$heading = (isset($msg) && $msg !== '') ? $msg : $default;
?>
<section class="section">
  <div class="wrap narrow center">
    <p class="eyebrow"><?= (int)$code ?></p>
    <h1 class="h1"><?= e($heading) ?></h1>
    <p><a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('error.home')) ?></a></p>
  </div>
</section>
