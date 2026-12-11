<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Audit;
use App\Blog;
use App\DB;
use App\Settings;
use App\View;

final class AdminBlogController
{
    private function show(string $tpl, array $data): void
    {
        View::show('admin/' . $tpl, $data + ['robots' => 'noindex'], 'panel');
    }

    public function index(): void
    {
        $tab = in_array($_GET['tab'] ?? '', ['posts', 'keywords', 'settings'], true) ? $_GET['tab'] : 'posts';
        $this->show('blog', [
            'title' => t('admin.blog'), 'tab' => $tab,
            'posts' => DB::all('SELECT id, slug, title, status, source, keyword, created_at, published_at FROM blog_posts ORDER BY id DESC LIMIT 200'),
            'keywords' => DB::all('SELECT * FROM blog_keywords ORDER BY is_active DESC, used_count ASC, priority DESC, keyword'),
            'set' => [
                'enabled' => Settings::get('blog.enabled') === '1', 'auto_publish' => Settings::get('blog.auto_publish', '1') === '1',
                'per_day' => Blog::perDay(), 'model' => (string)(Settings::get('blog.model') ?: \App\BlogWriter::DEFAULT_MODEL),
                'has_key' => Settings::hasSecret('ai.api_key'), 'next_at' => (int)(Settings::get('blog.next_at') ?: 0),
                'last' => (string)Settings::get('blog.last_result'),
            ],
            'cronToken' => Blog::cronToken(),
            'cronPath' => APP_ROOT . '/bin/blog-cron.php',
            'finishSupported' => function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'),
            'today' => (int)DB::val("SELECT COUNT(*) FROM blog_posts WHERE source = 'ai' AND created_at >= ?", [gmdate('Y-m-d H:i:s', time() - 86400)]),
        ]);
    }

    public function action(): void
    {
        $a = (string)($_POST['action'] ?? '');
        $tab = null;
        switch ($a) {
            case 'settings':
                Settings::set('blog.enabled', !empty($_POST['enabled']) ? '1' : '0');
                Settings::set('blog.auto_publish', !empty($_POST['auto_publish']) ? '1' : '0');
                Settings::set('blog.per_day', (string)max(1, min(6, (int)($_POST['per_day'] ?? 3))));
                $model = trim((string)($_POST['model'] ?? ''));
                if (preg_match('/^[a-z0-9.\-]{3,60}$/', $model)) Settings::set('blog.model', $model);
                $key = trim((string)($_POST['api_key'] ?? ''));
                if ($key !== '') Settings::set('ai.api_key', $key, true);   // boş bırakılırsa mevcut anahtar korunur
                if (!empty($_POST['clear_key'])) Settings::set('ai.api_key', null);
                Audit::log('blog.settings_saved', null, null, ['enabled' => Settings::get('blog.enabled'), 'per_day' => Settings::get('blog.per_day'), 'model' => Settings::get('blog.model'), 'key_changed' => $key !== '']);
                $tab = 'settings';
                break;
            case 'run':
                @set_time_limit(300);
                $r = Blog::runDue('admin', true);
                flash(($r['ok'] ?? false) ? 'success' : 'error', $r['message']);
                redirect(url('/admin/blog'));
            case 'publish':
            case 'unpublish':
                $id = (int)($_POST['id'] ?? 0);
                $pub = $a === 'publish';
                DB::q('UPDATE blog_posts SET status = ?, published_at = ' . ($pub ? 'COALESCE(published_at, ?)' : 'published_at') . ', updated_at = ? WHERE id = ?',
                    $pub ? ['published', DB::now(), DB::now(), $id] : ['draft', DB::now(), $id]);
                Audit::log('blog.' . $a, 'blog_post', $id);
                break;
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                DB::q('DELETE FROM blog_posts WHERE id = ?', [$id]);
                Audit::log('blog.deleted', 'blog_post', $id);
                break;
            case 'kw_add':
                $n = 0;
                foreach (preg_split('/\R/u', (string)($_POST['keywords'] ?? '')) ?: [] as $line) {
                    $k = mb_strtolower(trim($line), 'UTF-8');
                    if ($k === '' || mb_strlen($k) > 180) continue;
                    $intent = in_array($_POST['intent'] ?? '', ['urun', 'bilgi', 'soz', 'plan'], true) ? $_POST['intent'] : 'bilgi';
                    $n += DB::q('INSERT IGNORE INTO blog_keywords (keyword, lang, intent, priority, created_at) VALUES (?,?,?,?,?)', [$k, 'tr', $intent, 3, DB::now()])->rowCount();
                }
                flash('success', t('admin.blog_kw_added', ['n' => $n]));
                redirect(url('/admin/blog', null, ['tab' => 'keywords']));
            case 'kw_toggle':
                DB::q('UPDATE blog_keywords SET is_active = 1 - is_active WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
                $tab = 'keywords';
                break;
            default:
                abort(400);
        }
        flash('success', t('common.saved'));
        redirect(url('/admin/blog', null, $tab ? ['tab' => $tab] : []));
    }

    public function edit(string $id): void
    {
        $p = DB::one('SELECT * FROM blog_posts WHERE id = ?', [(int)$id]) ?? abort(404);
        $this->show('blog_edit', ['title' => t('admin.blog_edit'), 'post' => $p]);
    }

    public function save(string $id): void
    {
        $p = DB::one('SELECT * FROM blog_posts WHERE id = ?', [(int)$id]) ?? abort(404);
        $title = trim(str_in('title', 190));
        if ($title === '') { flash('error', t('blog.err_title')); redirect(url('/admin/blog/' . $p['id'])); }
        $slugIn = trim(str_in('slug', 190));
        $status = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
        DB::update('blog_posts', [
            'title' => $title, 'slug' => Blog::uniqueSlug($slugIn !== '' ? $slugIn : $title, (int)$p['id']),
            'meta_description' => str_in('meta_description', 300), 'excerpt' => str_in('excerpt', 600),
            'body_html' => Blog::sanitize((string)($_POST['body_html'] ?? '')),
            'status' => $status, 'published_at' => $status === 'published' ? ($p['published_at'] ?? DB::now()) : $p['published_at'],
            'updated_at' => DB::now(),
        ], 'id = ?', [$p['id']]);
        Audit::log('blog.edited', 'blog_post', (int)$p['id']);
        flash('success', t('common.saved'));
        redirect(url('/admin/blog/' . $p['id']));
    }
}
