<?php
// Blog ve otomatik yazım uçtan uca testi (YALNIZ YEREL). Ön koşul: run_clean.sh ile kurulum,
// storage/config.php içinde 'anthropic_base_url' => 'http://127.0.0.1:8091' ve tests/mock_anthropic.php çalışıyor.
// Kullanım: php tests/blog.php http://127.0.0.1:8080
$B = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function ok(bool $c, string $name, string $info = ''): void { global $pass, $fail; if ($c) { $pass++; echo "  ✓ $name\n"; } else { $fail++; echo "  ✗ $name" . ($info ? " — $info" : '') . "\n"; } }

final class C {
    public string $jar; public int $code = 0; public string $body = ''; public string $url = '';
    public function __construct(public string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'ikzb'); }
    public function req(string $m, string $p, array $data = []): string {
        $h = curl_init(str_starts_with($p, 'http') ? $p : $this->base . $p);
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 120]);
        if ($m === 'POST') { curl_setopt($h, CURLOPT_POST, true); curl_setopt($h, CURLOPT_POSTFIELDS, http_build_query($data)); }
        $this->body = (string)curl_exec($h); $this->code = (int)curl_getinfo($h, CURLINFO_HTTP_CODE); $this->url = (string)curl_getinfo($h, CURLINFO_EFFECTIVE_URL);
        return $this->body;
    }
    public function get(string $p): string { return $this->req('GET', $p); }
    public function csrf(string $p): string { $this->get($p); preg_match('/name="_csrf" value="([^"]+)"/', $this->body, $m); return $m[1] ?? ''; }
    public function post(string $p, array $d, string $from): string { $d['_csrf'] = $this->csrf($from); return $this->req('POST', $p, $d); }
}
$db = new PDO('mysql:host=127.0.0.1;dbname=ikimizden;charset=utf8mb4', 'iki', 'ikipass', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$val = fn(string $sql, array $p = []) => (function () use ($db, $sql, $p) { $s = $db->prepare($sql); $s->execute($p); return $s->fetchColumn(); })();
$lastReq = fn() => json_decode((string)@file_get_contents($ROOT . '/tests/_out/anthropic_last.json'), true) ?: [];

echo "== Blog: yetki ve kurulum ==\n";
$g = new C($B);
$g->get('/admin/blog'); ok(str_contains($g->url, '/login'), 'Ziyaretçi yönetim blog ekranına giremez (girişe yönlenir)');
$g->get('/blog'); ok($g->code === 200 && str_contains($g->body, 'Henüz yazı yayımlanmadı'), 'Boş blog sayfası 200 ve boş durum mesajı');
ok((int)$val('SELECT COUNT(*) FROM blog_keywords') >= 60, 'Anahtar kelime havuzu yüklendi (' . $val('SELECT COUNT(*) FROM blog_keywords') . ')');
ok($val("SELECT v FROM settings WHERE k='blog.enabled'") === '0', 'Otomatik yazım varsayılan olarak kapalı');

$a = new C($B);
$a->post('/login', ['email' => 'admin@example.test', 'password' => 'YonetimParola2026!'], '/login');
$a->get('/admin/blog'); ok($a->code === 200 && str_contains($a->body, 'Şimdi 1 yazı üret'), 'Yönetici blog ekranı açılır');
ok(str_contains($a->body, 'disabled'), 'API anahtarı yokken “şimdi üret” düğmesi kapalı');

$a->post('/admin/blog', ['action' => 'settings', 'enabled' => '1', 'auto_publish' => '1', 'per_day' => '3', 'model' => 'claude-opus-5-5', 'api_key' => 'sk-ant-test-SECRET123'], '/admin/blog?tab=settings');
ok((string)$val("SELECT v FROM settings WHERE k='ai.api_key'") !== 'sk-ant-test-SECRET123' && (int)$val("SELECT is_secret FROM settings WHERE k='ai.api_key'") === 1, 'API anahtarı veritabanında şifreli');
$a->get('/admin/blog?tab=settings');
ok(!str_contains($a->body, 'SECRET123') && str_contains($a->body, '✓'), 'Kayıtlı anahtar tarayıcıya geri gönderilmez');
$a->post('/admin/blog', ['action' => 'settings', 'enabled' => '1', 'auto_publish' => '1', 'per_day' => '3', 'model' => 'claude-opus-5-5', 'api_key' => ''], '/admin/blog?tab=settings');
ok((int)$val("SELECT is_secret FROM settings WHERE k='ai.api_key'") === 1 && (string)$val("SELECT v FROM settings WHERE k='ai.api_key'") !== '', 'Boş bırakılan anahtar alanı mevcut anahtarı korur');

echo "== Blog: yazı üretimi ==\n";
$a->post('/admin/blog', ['action' => 'run'], '/admin/blog');
$post = $db->query('SELECT * FROM blog_posts ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
ok((bool)$post && $post['status'] === 'published' && $post['source'] === 'ai', 'Yazı üretildi ve yayınlandı', json_encode($post['status'] ?? null));
$r = $lastReq();
ok(($r['path'] ?? '') === '/v1/messages', 'Messages API uç noktası çağrıldı');
ok(($r['body']['model'] ?? '') === 'claude-opus-5-5', 'Model: claude-opus-5-5');
ok(($r['body']['fallbacks'] ?? null) === 'default' && str_contains(json_encode($r['headers'] ?? []), 'server-side-fallback-2026-07-01'), 'Sunucu tarafı yedek model (fallbacks: default + beta başlığı)');
ok(($r['body']['output_config']['format']['type'] ?? '') === 'json_schema' && ($r['body']['output_config']['effort'] ?? '') === 'medium', 'Yapılandırılmış çıktı (json_schema) ve effort ayarı');
ok(($r['body']['system'][0]['cache_control']['type'] ?? '') === 'ephemeral', 'Sistem istemi önbelleğe alınıyor');
ok(!array_key_exists('thinking', $r['body'] ?? []) && !array_key_exists('temperature', $r['body'] ?? []), 'thinking/temperature gönderilmiyor (model varsayılanı)');
$sys = (string)($r['body']['system'][0]['text'] ?? '');
ok(str_contains($sys, 'Uydurma istatistik') && str_contains($sys, '24 saat'), 'Sistem istemi: uydurma yasağı ve gerçek ürün bilgisi');
ok(str_contains(json_encode($r['headers'] ?? []), 'sk-ant-test-SECRET123'), 'Şifre çözülmüş anahtar yalnız API isteğinde kullanılıyor');

$body = (string)$post['body_html'];
ok(!preg_match('/<script|onclick|onerror|javascript:|style=|<img|<h1/i', $body), 'HTML temizlendi (script, olay öznitelikleri, js: bağlantı, stil, img, h1 yok)');
ok(str_contains($body, '<h2>Başlık h2') && str_contains($body, 'href="' . $B . '/koleksiyon"'), 'h1 → h2 ve {{koleksiyon}} yer tutucusu gerçek adrese döndü');
$kwUsed = (int)$val('SELECT used_count FROM blog_keywords WHERE keyword = ?', [$post['keyword']]);
ok($kwUsed === 1, 'Kullanılan anahtar kelimenin sayacı arttı');
$next = (int)$val("SELECT v FROM settings WHERE k='blog.next_at'");
ok($next > time() + 7 * 3600 && $next < time() + 9 * 3600, 'Sıradaki yazı ~8 saat sonra (günde 3 → gün boyuna yayılır)');

echo "== Blog: ziyaretçi sayfaları ve SEO ==\n";
$g->get('/blog'); ok($g->code === 200 && str_contains($g->body, htmlspecialchars($post['title'], ENT_QUOTES)), 'Blog listesinde yazı görünür');
$g->get('/blog/' . $post['slug']);
ok($g->code === 200, 'Yazı sayfası 200');
ok(str_contains($g->body, '"@type":"BlogPosting"') && str_contains($g->body, '"@type":"FAQPage"'), 'BlogPosting ve FAQPage yapılandırılmış verisi');
ok(str_contains($g->body, '<link rel="canonical" href="' . $B . '/blog/' . $post['slug'] . '">'), 'Canonical adres doğru');
ok(!str_contains($g->body, '<link rel="alternate" hreflang="en"') && str_contains($g->body, '<link rel="alternate" hreflang="tr"'), 'Yalnız Türkçe hreflang (yanlış dil alternatifi yok)');
ok(str_contains($g->body, 'og:type" content="article'), 'og:type article');
ok(!preg_match('/<script(?![^>]*(ld\+json|src=))/i', $g->body), 'Sayfada satır içi zararlı script yok');
$g->get('/en/blog'); ok($g->code === 200 && str_contains($g->body, 'currently in Turkish') && str_contains($g->body, htmlspecialchars($post['title'], ENT_QUOTES)), 'İngilizce blog sayfası Türkçe yazıları notla gösterir');
$g->get('/sitemap.xml'); ok(str_contains($g->body, '/blog/' . $post['slug']), 'Sitemap yazıyı içerir');
$g->get('/robots.txt'); ok(str_contains($g->body, 'Disallow: /cron'), 'robots.txt cron adresini engeller');
$g->get('/blog/olmayan-yazi'); ok($g->code === 404, 'Olmayan yazı 404');

echo "== Blog: zamanlama, cron ve hata durumları ==\n";
$tok = (string)$val("SELECT v FROM settings WHERE k='blog.cron_token'");
$g->get('/cron/blog?key=yanlis'); ok($g->code === 403, 'Cron adresi yanlış anahtarla 403');
$g->get('/cron/blog?key=' . $tok); ok($g->code === 200 && str_starts_with($g->body, 'BEKLE'), 'Zamanı gelmeden cron yazı üretmez');
$n0 = (int)$val('SELECT COUNT(*) FROM blog_posts');
$db->exec("UPDATE settings SET v = '0' WHERE k = 'blog.next_at'");
$g->get('/cron/blog?key=' . $tok); ok(str_starts_with($g->body, 'OK') && (int)$val('SELECT COUNT(*) FROM blog_posts') === $n0 + 1, 'Zamanı gelince cron adresi yazı üretir');
$out = shell_exec('php ' . escapeshellarg($ROOT . '/bin/blog-cron.php') . ' 2>&1');
ok(str_starts_with((string)$out, 'BEKLE'), 'CLI cron: zamanı gelmeden bekler');
$out = shell_exec('php ' . escapeshellarg($ROOT . '/bin/blog-cron.php') . ' --force 2>&1');
ok(str_starts_with((string)$out, 'OK') && (int)$val('SELECT COUNT(*) FROM blog_posts') === $n0 + 2, 'CLI cron --force yazı üretir', trim((string)$out));
$titles = $db->query('SELECT slug FROM blog_posts')->fetchAll(PDO::FETCH_COLUMN);
ok(count($titles) === count(array_unique($titles)), 'Adresler (slug) benzersiz');
$r = $lastReq(); ok(str_contains((string)($r['body']['messages'][0]['content'] ?? ''), $post['title']), 'Önceki başlıklar tekrar önlemek için isteme ekleniyor');

$a->post('/admin/blog', ['action' => 'settings', 'enabled' => '1', 'per_day' => '3', 'model' => 'claude-opus-5-5', 'api_key' => 'bad-key'], '/admin/blog?tab=settings');
$n1 = (int)$val('SELECT COUNT(*) FROM blog_posts');
$a->post('/admin/blog', ['action' => 'run'], '/admin/blog');
ok((int)$val('SELECT COUNT(*) FROM blog_posts') === $n1 && str_contains($a->body, 'API anahtarı geçersiz'), 'Geçersiz anahtar: yazı oluşmaz, yöneticiye anlaşılır hata');
ok(!str_contains((string)@file_get_contents($ROOT . '/storage/logs/app-' . gmdate('Y-m-d') . '.log'), 'bad-key'), 'API anahtarı loglarda görünmez');

$a->post('/admin/blog', ['action' => 'settings', 'enabled' => '1', 'per_day' => '3', 'model' => 'claude-opus-5-5', 'api_key' => 'sk-ant-test-SECRET123'], '/admin/blog?tab=settings');
$a->post('/admin/blog', ['action' => 'run'], '/admin/blog');
$d = $db->query('SELECT * FROM blog_posts ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
ok($d['status'] === 'draft', 'Otomatik yayın kapalıyken yazı taslak olarak kalır');
$g->get('/blog/' . $d['slug']); ok($g->code === 404, 'Taslak yazı ziyaretçiye görünmez');
$a->post('/admin/blog/' . $d['id'], ['title' => 'Elle düzenlenmiş başlık', 'slug' => '', 'meta_description' => 'm', 'excerpt' => 'e', 'body_html' => '<p onclick="x">Merhaba</p><script>bad()</script><a href="//kotu.example">k</a>', 'status' => 'published'], '/admin/blog/' . $d['id']);
$d2 = $db->query('SELECT * FROM blog_posts WHERE id = ' . (int)$d['id'])->fetch(PDO::FETCH_ASSOC);
ok($d2['status'] === 'published' && $d2['slug'] === 'elle-duzenlenmis-baslik' && $d2['body_html'] === '<p>Merhaba</p>k', 'Elle düzenleme: Türkçe slug, temizlenmiş HTML, yayın', $d2['body_html'] . ' / ' . $d2['slug']);
$a->post('/admin/blog', ['action' => 'kw_add', 'keywords' => "Davetiye QR Kod Nasıl Yapılır\ndavetiye qr kod nasıl yapılır\n", 'intent' => 'bilgi'], '/admin/blog?tab=keywords');
ok((int)$val("SELECT COUNT(*) FROM blog_keywords WHERE keyword = 'davetiye qr kod nasıl yapılır'") === 1, 'Yeni anahtar kelime eklenir, tekrarlar birleşir');

$c = new C($B);
$c->post('/register', ['name' => 'Blog Test', 'email' => 'blogtest' . time() . '@example.test', 'phone' => '+90 555 000 0001', 'password' => 'CiftParola2026!', 'accept' => '1'], '/register');
$c->get('/admin/blog'); ok($c->code === 403, 'Müşteri yönetim blog ekranına giremez (403)');
$c->req('POST', '/admin/blog', ['action' => 'run']); ok($c->code === 403, 'Müşteri yazı üretimini tetikleyemez');

echo "\nSonuç: $pass / " . ($pass + $fail) . " geçti\n";
exit($fail ? 1 : 0);
