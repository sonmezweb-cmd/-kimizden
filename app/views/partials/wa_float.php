<?php
/** Sabit "canlı destek" WhatsApp düğmesi — numara Yönetim → Ayarlar → Şirket ve iletişim (WhatsApp). */
$waDigits = preg_replace('/\D/', '', (string)\App\Settings::get('company.whatsapp'));
if ($waDigits === '') return;
$waHref = 'https://wa.me/' . $waDigits . '?text=' . rawurlencode(t('wa.float_message'));
?>
<div class="wa-float" data-wa-float>
  <div class="wa-bubble" role="status" hidden data-wa-bubble>
    <button type="button" class="wa-bubble-x" aria-label="<?= e(t('common.close')) ?>" data-wa-close>×</button>
    <p class="wa-bubble-t"><?= e(t('wa.float_greet')) ?></p>
    <p class="wa-bubble-s"><?= e(t('wa.float_sub')) ?></p>
  </div>
  <a class="wa-btn" href="<?= e($waHref) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('wa.float_label')) ?>">
    <span class="wa-ico" aria-hidden="true">
      <svg viewBox="0 0 32 32" width="28" height="28"><path fill="currentColor" d="M16.04 3C8.86 3 3.03 8.82 3.03 16c0 2.3.6 4.53 1.74 6.5L3 29l6.68-1.75A12.95 12.95 0 0 0 16.04 29C23.2 29 29 23.18 29 16S23.2 3 16.04 3Zm0 23.73c-1.95 0-3.86-.52-5.53-1.52l-.4-.24-3.96 1.04 1.06-3.86-.26-.4A10.7 10.7 0 0 1 5.3 16c0-5.92 4.82-10.73 10.74-10.73 5.9 0 10.7 4.81 10.7 10.73 0 5.92-4.8 10.73-10.7 10.73Zm5.88-8.04c-.32-.16-1.91-.94-2.2-1.05-.3-.1-.51-.16-.73.16-.21.32-.83 1.05-1.02 1.27-.19.21-.38.24-.7.08-.32-.16-1.36-.5-2.59-1.6-.96-.85-1.6-1.9-1.79-2.23-.19-.32-.02-.5.14-.66.14-.14.32-.38.48-.56.16-.19.21-.32.32-.54.1-.21.05-.4-.03-.56-.08-.16-.72-1.74-.99-2.38-.26-.62-.52-.54-.72-.55h-.62c-.21 0-.56.08-.85.4-.3.32-1.12 1.1-1.12 2.67 0 1.58 1.15 3.1 1.31 3.32.16.21 2.26 3.45 5.47 4.84.77.33 1.36.53 1.83.68.77.24 1.47.21 2.02.13.62-.09 1.91-.78 2.18-1.53.27-.75.27-1.4.19-1.53-.08-.13-.3-.21-.62-.37Z"/></svg>
    </span>
    <span class="wa-txt"><span class="wa-live"><i></i><?= e(t('wa.float_live')) ?></span><strong><?= e(t('wa.float_label')) ?></strong></span>
  </a>
</div>
