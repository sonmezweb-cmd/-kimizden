<?php
// Otomatik blog yazımı. cPanel → Cron Jobs: saatte bir çalıştırın:
//   0 * * * * php /home/KULLANICI/…/uygulama/bin/blog-cron.php
// Günlük adet (varsayılan 3) gün boyuna yayılır; her çalıştırmada en fazla bir yazı üretilir.
// Hemen bir yazı üretmek için: php bin/blog-cron.php --force
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') exit("Yalnız komut satırı\n");
if (!App\App::$installed) exit;
@set_time_limit(0);
$r = App\Blog::runDue('cron', in_array('--force', $argv ?? [], true));
echo ($r['ran'] ? (($r['ok'] ?? false) ? 'OK: ' : 'HATA: ') : 'BEKLE: ') . $r['message'] . "\n";
