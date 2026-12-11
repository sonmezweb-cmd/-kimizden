<?php
declare(strict_types=1);

namespace App;

/**
 * Blog: yazı sorguları, HTML temizliği ve otomatik yazım zamanlaması.
 *
 * Zamanlama: günlük adet (blog.per_day, varsayılan 3) gün boyuna yayılır — her çalıştırmada en fazla
 * bir yazı üretilir ve iki yazı arasında 24/per_day saat beklenir. Çalıştırıcılar: cPanel cron
 * (bin/blog-cron.php), dış cron hizmetinin çağırdığı /cron/blog?key=… adresi ya da (sunucu
 * fastcgi_finish_request/litespeed_finish_request destekliyorsa) yanıt gönderildikten sonra sitenin kendisi.
 */
final class Blog
{
    public const ALLOWED = ['h2', 'h3', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'blockquote', 'a', 'br'];

    public static function find(string $slug): ?array
    {
        return DB::one("SELECT * FROM blog_posts WHERE slug = ? AND status = 'published'", [$slug]);
    }

    public static function published(string $lang, int $limit = 30, int $offset = 0): array
    {
        $rows = DB::all("SELECT id, slug, lang, title, excerpt, cover_theme, published_at FROM blog_posts WHERE status = 'published' AND lang = ? ORDER BY published_at DESC, id DESC LIMIT $limit OFFSET $offset", [$lang]);
        return $rows;
    }

    public static function countPublished(string $lang): int
    {
        return (int)DB::val("SELECT COUNT(*) FROM blog_posts WHERE status = 'published' AND lang = ?", [$lang]);
    }

    public static function related(array $post, int $n = 3): array
    {
        return DB::all("SELECT slug, title, excerpt, cover_theme FROM blog_posts WHERE status = 'published' AND lang = ? AND id <> ? ORDER BY published_at DESC LIMIT $n", [$post['lang'], $post['id']]);
    }

    public static function slugify(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = strtr($s, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'i̇' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
        $s = trim($s, '-');
        return mb_substr($s !== '' ? $s : 'yazi', 0, 120);
    }

    public static function uniqueSlug(string $base, ?int $exceptId = null): string
    {
        $slug = self::slugify($base);
        $try = $slug;
        for ($i = 2; $i < 200; $i++) {
            $hit = DB::val('SELECT id FROM blog_posts WHERE slug = ?' . ($exceptId ? ' AND id <> ' . (int)$exceptId : ''), [$try]);
            if ($hit === null) return $try;
            $try = $slug . '-' . $i;
        }
        return $slug . '-' . bin2hex(random_bytes(3));
    }

    /** Bağlantı yer tutucuları: yazıda site içi bağlantılar dil önekiyle doğru adrese gider. */
    public static function linkTokens(string $lang): array
    {
        return [
            '{{koleksiyon}}' => url('/koleksiyon', $lang), '{{paketler}}' => url('/packages', $lang),
            '{{nasil}}' => url('/how-it-works', $lang), '{{sss}}' => url('/faq', $lang),
            '{{iletisim}}' => url('/contact', $lang), '{{blog}}' => url('/blog', $lang),
        ];
    }

    /** Yalnız izinli etiketler; bağlantılar site içi ya da https, öznitelikler temizlenir. */
    public static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') return '';
        $doc = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED);
        libxml_clear_errors();
        $root = $doc->getElementById('__root');
        if (!$root) return '';
        self::clean($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $c) $out .= $doc->saveHTML($c);
        return trim($out);
    }

    private static function clean(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math'], true)) {
                    $node->removeChild($child);
                    continue;
                }
                self::clean($child);
                if ($tag === 'h1') $tag = 'h2';
                if (!in_array($tag, self::ALLOWED, true)) {
                    // etiketi kaldır, içeriği koru
                    while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                    $node->removeChild($child);
                    continue;
                }
                $href = $tag === 'a' ? trim($child->getAttribute('href')) : '';
                foreach (iterator_to_array($child->attributes) as $attr) $child->removeAttribute($attr->name);
                if ($tag !== $child->tagName) {
                    $new = $child->ownerDocument->createElement($tag);
                    while ($child->firstChild) $new->appendChild($child->firstChild);
                    $node->replaceChild($new, $child);
                    $child = $new;
                }
                if ($tag === 'a') {
                    $ok = str_starts_with($href, App::baseUrl() . '/') || (preg_match('~^(https://|/)~', $href) && !str_starts_with($href, '//'));
                    if (!$ok) {
                        while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                        $node->removeChild($child);
                        continue;
                    }
                    $child->setAttribute('href', $href);
                    if (str_starts_with($href, 'https://') && !str_starts_with($href, App::baseUrl())) {
                        $child->setAttribute('rel', 'noopener nofollow');
                        $child->setAttribute('target', '_blank');
                    }
                }
            } elseif ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
            }
        }
    }

    // ------------------------------------------------------------------ zamanlama

    public static function enabled(): bool
    {
        return Settings::get('blog.enabled') === '1' && Settings::hasSecret('ai.api_key');
    }

    public static function perDay(): int
    {
        return max(1, min(6, (int)(Settings::get('blog.per_day') ?: 3)));
    }

    /** Sıradaki yazının zamanı geldi mi? (ucuz kontrol: yalnız ayarlar okunur) */
    public static function due(): bool
    {
        if (!self::enabled()) return false;
        $next = (int)(Settings::get('blog.next_at') ?: 0);
        return time() >= $next;
    }

    /** Site isteği bittikten sonra çalıştır (yalnız sunucu yanıtı önce kapatabiliyorsa). */
    public static function scheduleAfterResponse(): void
    {
        if (PHP_SAPI === 'cli' || !App::$installed) return;
        if (!function_exists('fastcgi_finish_request') && !function_exists('litespeed_finish_request')) return;
        try {
            if (!self::due()) return;
        } catch (\Throwable) {
            return; // tablo henüz yoksa (güncelleme uygulanmadan) sessizce geç
        }
        App::onShutdown(function () {
            @set_time_limit(300);
            @ignore_user_abort(true);
            self::runDue('site');
        });
    }

    /**
     * Zamanı geldiyse bir yazı üretir. Aynı anda iki çalıştırmayı dosya kilidiyle engeller.
     * @return array{ran: bool, ok?: bool, message: string, post_id?: int}
     */
    public static function runDue(string $via, bool $force = false): array
    {
        if (!self::enabled()) return ['ran' => false, 'message' => 'Otomatik blog kapalı ya da API anahtarı girilmemiş.'];
        if (!$force && !self::due()) return ['ran' => false, 'message' => 'Sıradaki yazının zamanı gelmedi.'];
        $lock = @fopen(App::storagePath('cache/blog.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return ['ran' => false, 'message' => 'Başka bir yazım işlemi sürüyor.'];
        try {
            $gap = (int)round(86400 / self::perDay());
            // Önce sıradaki zamanı ileri al: hata olsa bile her istekte yeniden denenmez (1 saat sonra tekrar)
            Settings::set('blog.next_at', (string)(time() + 3600));
            $r = BlogWriter::writeNext();
            if ($r['ok']) {
                Settings::set('blog.next_at', (string)(time() + $gap));
                Audit::log('blog.generated', 'blog_post', $r['post_id'], ['via' => $via, 'keyword' => $r['keyword'] ?? null]);
            } else {
                Log::error('Blog yazımı başarısız: ' . Log::scrub($r['message']));
            }
            Settings::set('blog.last_result', mb_substr(gmdate('Y-m-d H:i') . ' UTC · ' . $via . ' · ' . ($r['ok'] ? 'OK' : 'HATA') . ' · ' . $r['message'], 0, 300));
            return ['ran' => true] + $r;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function cronToken(): string
    {
        $t = (string)Settings::get('blog.cron_token');
        if (strlen($t) < 24) {
            $t = bin2hex(random_bytes(16));
            Settings::set('blog.cron_token', $t);
        }
        return $t;
    }
}
