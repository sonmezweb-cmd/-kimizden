<?php
declare(strict_types=1);

namespace App;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\BadRequestException;
use Anthropic\Core\Exceptions\NotFoundException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;

/**
 * Anahtar kelime havuzundan sıradakini seçip Claude API ile özgün bir Türkçe blog yazısı üretir.
 * API anahtarı Yönetim → Blog ekranında şifreli saklanır (ai.api_key); tarayıcıya geri gönderilmez.
 */
final class BlogWriter
{
    public const DEFAULT_MODEL = 'claude-opus-5-5';

    /** Yapılandırılmış çıktı şeması: model yalnız bu biçimde JSON döndürür. */
    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'title' => ['type' => 'string', 'description' => 'SEO başlığı, en fazla 65 karakter, anahtar kelimeyi doğal biçimde içerir'],
            'meta_description' => ['type' => 'string', 'description' => 'Arama sonucu açıklaması, 140-155 karakter'],
            'excerpt' => ['type' => 'string', 'description' => 'Liste sayfası için 1-2 cümlelik özet'],
            'body_html' => ['type' => 'string', 'description' => 'Yazının gövdesi; yalnız h2, h3, p, ul, ol, li, strong, em, blockquote, a etiketleri'],
            'faq' => [
                'type' => 'array',
                'description' => '3-5 sık sorulan soru ve kısa yanıt',
                'items' => [
                    'type' => 'object',
                    'properties' => ['q' => ['type' => 'string'], 'a' => ['type' => 'string']],
                    'required' => ['q', 'a'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        'required' => ['title', 'meta_description', 'excerpt', 'body_html', 'faq'],
        'additionalProperties' => false,
    ];

    /** @return array{ok: bool, message: string, post_id?: int, keyword?: string} */
    public static function writeNext(): array
    {
        $kw = DB::one("SELECT * FROM blog_keywords WHERE is_active = 1 AND lang = 'tr' ORDER BY used_count ASC, priority DESC, RAND() LIMIT 1");
        if (!$kw) return ['ok' => false, 'message' => 'Etkin anahtar kelime kalmadı.'];
        return self::write($kw);
    }

    /** @return array{ok: bool, message: string, post_id?: int, keyword?: string} */
    public static function write(array $kw): array
    {
        $apiKey = Settings::secret('ai.api_key');
        if (!$apiKey) return ['ok' => false, 'message' => 'Claude API anahtarı girilmemiş.'];
        $model = trim((string)(Settings::get('blog.model') ?: self::DEFAULT_MODEL));

        $existing = DB::all("SELECT title FROM blog_posts WHERE lang = 'tr' ORDER BY id DESC LIMIT 60");
        $titles = implode("\n", array_map(fn($r) => '- ' . $r['title'], $existing)) ?: '(henüz yazı yok)';

        $client = new Client(
            apiKey: $apiKey,
            baseUrl: App::$config['anthropic_base_url'] ?? null, // yalnız yerel test için değiştirilir
            requestOptions: ['timeout' => 240, 'maxRetries' => 2],
            openTelemetry: false,
        );

        try {
            $msg = $client->beta->messages->create(
                model: $model,
                maxTokens: 16000,
                system: [['type' => 'text', 'text' => self::systemPrompt(), 'cacheControl' => ['type' => 'ephemeral']]],
                messages: [['role' => 'user', 'content' => self::userPrompt($kw, $titles)]],
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA],
                ],
                // Model bir isteği politika gereği reddederse sunucu tarafında yedek modelle yeniden dener.
                betas: ['server-side-fallback-2026-07-01'],
                fallbacks: 'default',
            );
        } catch (AuthenticationException | PermissionDeniedException $e) {
            return self::fail($kw, 'API anahtarı geçersiz ya da yetkisiz (' . $e->getMessage() . ')');
        } catch (NotFoundException $e) {
            return self::fail($kw, "Model bulunamadı: $model");
        } catch (RateLimitException $e) {
            return self::fail($kw, 'API hız sınırına takıldı; sonraki çalıştırmada yeniden denenecek.');
        } catch (BadRequestException $e) {
            return self::fail($kw, 'API isteği reddetti: ' . $e->getMessage());
        } catch (APIStatusException $e) {
            return self::fail($kw, 'API hatası: ' . $e->getMessage());
        } catch (APIConnectionException $e) {
            return self::fail($kw, 'API’ye bağlanılamadı (sunucunun dış bağlantısı kapalı olabilir): ' . $e->getMessage());
        }

        $stop = (string)$msg->stopReason;
        if ($stop === 'refusal') {
            DB::update('blog_keywords', ['used_count' => (int)$kw['used_count'] + 1], 'id = ?', [$kw['id']]);
            return self::fail($kw, 'Model bu konuda yazmayı reddetti; anahtar kelime atlandı.');
        }
        if ($stop === 'max_tokens') return self::fail($kw, 'Yanıt uzunluk sınırında kesildi.');

        $json = null;
        foreach ($msg->content as $block) {
            if ($block->type === 'text') { $json = json_decode($block->text, true); break; }
        }
        if (!is_array($json) || empty($json['title']) || empty($json['body_html'])) return self::fail($kw, 'Yanıt beklenen biçimde değil.');

        $lang = 'tr';
        $body = strtr((string)$json['body_html'], Blog::linkTokens($lang));
        $body = Blog::sanitize($body);
        if (mb_strlen(strip_tags($body)) < 1500) return self::fail($kw, 'Üretilen yazı çok kısa; kaydedilmedi.');

        $faq = [];
        foreach ((array)($json['faq'] ?? []) as $f) {
            $q = trim((string)($f['q'] ?? '')); $a = trim(strip_tags((string)($f['a'] ?? '')));
            if ($q !== '' && $a !== '') $faq[] = ['q' => mb_substr($q, 0, 300), 'a' => mb_substr($a, 0, 1200)];
        }
        $themes = Catalog::themes();
        $cover = $themes ? $themes[(int)DB::val('SELECT COUNT(*) FROM blog_posts') % count($themes)]['slug'] : null;
        $auto = Settings::get('blog.auto_publish', '1') === '1';
        $now = DB::now();
        $title = mb_substr(trim(strip_tags((string)$json['title'])), 0, 190);

        $id = DB::insert('blog_posts', [
            'slug' => Blog::uniqueSlug($title), 'lang' => $lang, 'title' => $title,
            'meta_description' => mb_substr(trim(strip_tags((string)$json['meta_description'])), 0, 300),
            'excerpt' => mb_substr(trim(strip_tags((string)$json['excerpt'])), 0, 600),
            'body_html' => $body, 'faq_json' => $faq ? jenc($faq) : null, 'keyword' => $kw['keyword'],
            'cover_theme' => $cover, 'status' => $auto ? 'published' : 'draft', 'source' => 'ai', 'model' => mb_substr($model, 0, 60),
            'created_at' => $now, 'updated_at' => $now, 'published_at' => $auto ? $now : null,
        ]);
        DB::update('blog_keywords', ['used_count' => (int)$kw['used_count'] + 1, 'last_used_at' => $now, 'last_error' => null], 'id = ?', [$kw['id']]);
        return ['ok' => true, 'message' => ($auto ? 'Yayınlandı: ' : 'Taslak kaydedildi: ') . $title, 'post_id' => $id, 'keyword' => $kw['keyword']];
    }

    private static function fail(array $kw, string $m): array
    {
        DB::update('blog_keywords', ['last_error' => mb_substr($m, 0, 290)], 'id = ?', [$kw['id']]);
        return ['ok' => false, 'message' => $m, 'keyword' => $kw['keyword']];
    }

    /** Sabit sistem istemi (önbelleğe alınır): marka, gerçek ürün bilgileri ve yazım kuralları. */
    public static function systemPrompt(): string
    {
        $site = (string)(Settings::get('site.name') ?: 'İkimizden');
        $pk = [];
        foreach (Catalog::packages(true) as $p) {
            $price = $p['price_minor'] !== null ? Fmt::money((int)$p['price_minor'], $p['currency']) : 'fiyat henüz belirlenmedi';
            $pk[] = '- ' . loc($p['name'], 'tr') . ': ' . $price . ', ' . (int)$p['revisions'] . ' revizyon hakkı. İçerik: ' . implode('; ', (array)($p['scope']['tr'] ?? []));
        }
        $th = implode(', ', array_map(fn($t) => loc($t['name'], 'tr'), Catalog::themes()));
        $packages = $pk ? implode("\n", $pk) : '- (paket bilgisi yok; fiyattan söz etme)';

        return <<<TXT
Sen "$site" adlı Türk dijital davetiye markasının blog editörüsün. Hedef okur: düğün, nişan, söz, kına veya nikâh hazırlığı yapan çiftler ve aileleri. Yazılar Türkiye Türkçesiyle, sıcak ama abartısız, akıcı ve imla kurallarına uygun yazılır.

Markanın gerçek ürün bilgileri (yalnız bunları kullan, başka özellik uydurma):
- Davetiye, misafirin telefonunda bir bağlantıyla açılır; misafir mühre dokunur ya da sayfayı kaydırır, zarf açılır ve çiftin bilgileri kâğıt dokusu üzerinde belirir.
- Temalar: $th.
- Davetiyede geri sayım, program, harita ile konum, WhatsApp ve arama düğmeleri, katılım bildirimi (LCV) formu bulunur.
- Aile veya kişi bazlı özel davet bağlantıları, misafir grupları, QR kod ve WhatsApp ile paylaşım vardır; LCV yanıtları panelde izlenir ve CSV olarak indirilir.
- Davetiye Türkçe, İngilizce ve Rusça olabilir.
- Bilgiler eksiksiz iletildikten ve ödeme onaylandıktan sonra davetiye 24 saat içinde hazırlanır; çift onaylayınca yayınlanır.
- Ödeme şu an WhatsApp üzerinden alınır.
Paketler:
$packages

Yazım kuralları:
1. Konu verilen anahtar kelimedir; okurun o aramayla gerçekten öğrenmek istediğini kapsamlı ve uygulanabilir biçimde anlat. 1200-1800 kelime.
2. Uydurma istatistik, anket, yüzde, araştırma, uzman görüşü, müşteri yorumu, gerçek kişi ya da gerçek kurum adı kullanma. Rakip markalardan söz etme. Emin olmadığın hukuki, dinî veya resmî bilgi verme; gerekirse "ilgili kurumdan teyit edin" de.
3. Davetiye sözü istenen yazılarda sözleri kendin özgün olarak yaz; şarkı, şiir veya kitaplardan alıntı yapma, kutsal metinlerden birebir alıntı verme.
4. Marka tanıtımı doğal ve ölçülü olsun: yazının genelinde bilgi ver, markadan en fazla iki yerde ve sonda kısa bir bölümde söz et. "En iyi", "1 numara" gibi kanıtlanamayan iddialar kullanma.
5. Biçim: body_html içinde başlık (h1) kullanma; bölümleri h2, alt bölümleri h3 ile ver. Paragraflar kısa olsun; uygun yerlerde ul/ol listeleri kullan. Satır içi stil, tablo, görsel, script kullanma.
6. Site içi bağlantılar için yalnız şu yer tutucuları href olarak kullan: {{koleksiyon}} (temalar), {{paketler}}, {{nasil}} (nasıl çalışır), {{sss}}, {{iletisim}}. Dış bağlantı verme.
7. faq alanına yazıyla ilgili, gövdede birebir tekrarlanmayan 3-5 soru-cevap yaz.
TXT;
    }

    private static function userPrompt(array $kw, string $titles): string
    {
        $intent = [
            'urun' => 'Okur bir hizmet arıyor: seçenekleri, nelere dikkat edeceğini ve nasıl karar vereceğini anlat.',
            'bilgi' => 'Okur bilgi arıyor: adım adım, örnekli ve pratik bir rehber yaz.',
            'soz' => 'Okur davetiye metni arıyor: farklı üsluplarda (resmî, samimi, kısa, şiirsel, esprili vb.) en az 15 özgün örnek ver ve nasıl kişiselleştirileceğini anlat.',
            'plan' => 'Okur hazırlık yapıyor: kontrol listesi ve zaman çizelgesi içeren uygulanabilir bir rehber yaz; davetiye adımını doğal biçimde yerleştir.',
        ][$kw['intent']] ?? 'Okura gerçekten işe yarayan bir rehber yaz.';
        $date = gmdate('Y-m-d');
        return "Anahtar kelime: \"{$kw['keyword']}\"\nOkur amacı: $intent\nBugünün tarihi: $date\n\nDaha önce yayımlanan başlıklar (aynı açıyı tekrarlama, farklı bir başlık ve içerik üret):\n$titles";
    }
}
