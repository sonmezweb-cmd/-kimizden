<?php
use App\Fmt;
$base = rtrim(url('/', 'tr'), '/');
$cronUrl = url_raw('/cron/blog', ['key' => $cronToken]);
?>
<div class="page-head"><h1 class="h2"><?= e(t('admin.blog')) ?></h1>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/blog', 'tr')) ?>" target="_blank" rel="noopener"><?= e(t('admin.blog_view')) ?></a></div>

<div class="card blog-status">
  <p>
    <?= $set['enabled'] && $set['has_key'] ? '<span class="badge badge-ok">' . e(t('admin.blog_on')) . '</span>' : '<span class="badge">' . e(t('admin.blog_off')) . '</span>' ?>
    <span class="badge badge-info"><?= e(t('admin.blog_per_day_badge', ['n' => $set['per_day']])) ?></span>
    <span class="badge"><?= e(t('admin.blog_last24', ['n' => $today])) ?></span>
    <?php if ($set['enabled'] && $set['next_at']): ?><span class="muted small"><?= e(t('admin.blog_next', ['d' => Fmt::dt(gmdate('Y-m-d H:i:s', $set['next_at']))])) ?></span><?php endif; ?>
  </p>
  <?php if ($set['last'] !== ''): ?><p class="small muted"><?= e(t('admin.blog_last')) ?>: <?= e($set['last']) ?></p><?php endif; ?>
  <form method="post" action="<?= e(url('/admin/blog')) ?>" class="inline" data-busy="<?= e(t('admin.blog_busy')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="run">
    <button class="btn btn-sm btn-primary" <?= $set['has_key'] ? '' : 'disabled' ?>><?= e(t('admin.blog_run_now')) ?></button>
    <span class="muted small"><?= e(t('admin.blog_run_note')) ?></span>
  </form>
</div>

<nav class="tabs"><?php foreach (['posts', 'keywords', 'settings'] as $tb): ?><a href="<?= e(url('/admin/blog', null, ['tab' => $tb])) ?>" <?= $tab === $tb ? 'aria-current="page"' : '' ?>><?= e(t('admin.blog_tab.' . $tb)) ?></a><?php endforeach; ?></nav>

<?php if ($tab === 'posts'): ?>
<div class="card table-wrap">
  <?php if (!$posts): ?><p class="muted"><?= e(t('admin.blog_none')) ?></p><?php else: ?>
  <table class="table"><thead><tr><th><?= e(t('admin.blog_post_title')) ?></th><th><?= e(t('admin.blog_keyword')) ?></th><th><?= e(t('status.title')) ?></th><th><?= e(t('admin.created')) ?></th><th></th></tr></thead>
  <tbody><?php foreach ($posts as $p): ?><tr>
    <td><a href="<?= e(url('/admin/blog/' . $p['id'])) ?>"><?= e($p['title']) ?></a><?= $p['source'] === 'ai' ? ' <span class="badge badge-info">AI</span>' : '' ?></td>
    <td class="small muted"><?= e((string)$p['keyword']) ?></td>
    <td><?= $p['status'] === 'published' ? '<span class="badge badge-ok">' . e(t('admin.blog_published')) . '</span>' : '<span class="badge">' . e(t('admin.blog_draft')) . '</span>' ?></td>
    <td class="small"><?= e(Fmt::dt($p['created_at'])) ?></td>
    <td class="nowrap">
      <?php if ($p['status'] === 'published'): ?><a class="btn btn-xs btn-ghost" href="<?= e(url('/blog/' . $p['slug'], 'tr')) ?>" target="_blank" rel="noopener"><?= e(t('admin.blog_open')) ?></a><?php endif; ?>
      <form method="post" action="<?= e(url('/admin/blog')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <?php if ($p['status'] === 'published'): ?><button class="btn btn-xs" name="action" value="unpublish"><?= e(t('admin.blog_unpublish')) ?></button>
        <?php else: ?><button class="btn btn-xs" name="action" value="publish"><?= e(t('admin.blog_publish')) ?></button><?php endif; ?>
        <button class="btn btn-xs btn-danger" name="action" value="delete" data-confirm="<?= e(t('admin.blog_delete_confirm')) ?>"><?= e(t('admin.blog_delete')) ?></button>
      </form>
    </td></tr><?php endforeach; ?></tbody></table>
  <?php endif; ?>
</div>

<?php elseif ($tab === 'keywords'): ?>
<form method="post" action="<?= e(url('/admin/blog')) ?>" class="card form">
  <?= csrf_field() ?><input type="hidden" name="action" value="kw_add">
  <p class="muted"><?= e(t('admin.blog_kw_help')) ?></p>
  <label class="field"><span><?= e(t('admin.blog_kw_new')) ?></span><textarea name="keywords" rows="4" placeholder="dijital davetiye nasıl gönderilir"></textarea></label>
  <label class="field"><span><?= e(t('admin.blog_intent')) ?></span><select name="intent"><?php foreach (['bilgi', 'urun', 'soz', 'plan'] as $i): ?><option value="<?= $i ?>"><?= e(t('admin.blog_intent.' . $i)) ?></option><?php endforeach; ?></select></label>
  <button class="btn btn-primary"><?= e(t('admin.blog_kw_add')) ?></button>
</form>
<div class="card table-wrap">
  <table class="table"><thead><tr><th><?= e(t('admin.blog_keyword')) ?></th><th><?= e(t('admin.blog_intent')) ?></th><th><?= e(t('admin.blog_priority')) ?></th><th><?= e(t('admin.blog_used')) ?></th><th></th></tr></thead>
  <tbody><?php foreach ($keywords as $k): ?><tr class="<?= (int)$k['is_active'] ? '' : 'muted' ?>">
    <td><?= e($k['keyword']) ?><?php if ($k['last_error']): ?><br><small class="err"><?= e($k['last_error']) ?></small><?php endif; ?></td>
    <td class="small"><?= e(t('admin.blog_intent.' . $k['intent'])) ?></td>
    <td><?= str_repeat('★', (int)$k['priority']) ?></td>
    <td><?= (int)$k['used_count'] ?></td>
    <td><form method="post" action="<?= e(url('/admin/blog')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="kw_toggle"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><button class="btn btn-xs"><?= e(t((int)$k['is_active'] ? 'admin.blog_kw_off' : 'admin.blog_kw_on')) ?></button></form></td>
  </tr><?php endforeach; ?></tbody></table>
</div>

<?php else: ?>
<form method="post" action="<?= e(url('/admin/blog')) ?>" class="card form" autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="action" value="settings">
  <label class="check"><input type="checkbox" name="enabled" value="1" <?= $set['enabled'] ? 'checked' : '' ?>> <?= e(t('admin.blog_enable')) ?></label>
  <label class="check"><input type="checkbox" name="auto_publish" value="1" <?= $set['auto_publish'] ? 'checked' : '' ?>> <?= e(t('admin.blog_auto_publish')) ?></label>
  <p class="small muted"><?= e(t('admin.blog_auto_publish_help')) ?></p>
  <div class="grid-2">
    <label class="field"><span><?= e(t('admin.blog_per_day')) ?></span><input type="number" name="per_day" min="1" max="6" value="<?= (int)$set['per_day'] ?>"></label>
    <label class="field"><span><?= e(t('admin.blog_model')) ?></span><input name="model" value="<?= e($set['model']) ?>" pattern="[a-z0-9.\-]{3,60}"><small class="muted"><?= e(t('admin.blog_model_help')) ?></small></label>
  </div>
  <label class="field"><span><?= e(t('admin.blog_api_key')) ?></span>
    <input type="password" name="api_key" value="" autocomplete="new-password" placeholder="<?= $set['has_key'] ? e(t('paytr.saved_keep')) : 'sk-ant-…' ?>">
    <small class="secret-state"><?= $set['has_key'] ? '✓ ' . e(t('paytr.secret_saved')) : '— ' . e(t('paytr.secret_missing')) ?></small>
    <?php if ($set['has_key']): ?><label class="check small"><input type="checkbox" name="clear_key" value="1"> <?= e(t('paytr.clear')) ?></label><?php endif; ?>
    <small class="muted"><?= e(t('admin.blog_api_help')) ?></small></label>
  <button class="btn btn-primary"><?= e(t('common.save')) ?></button>
</form>

<div class="card">
  <h2 class="h4"><?= e(t('admin.blog_schedule')) ?></h2>
  <p><?= e(t('admin.blog_schedule_help', ['n' => $set['per_day'], 'h' => round(24 / $set['per_day'], 1)])) ?></p>
  <h3 class="h5"><?= e(t('admin.blog_cron_cpanel')) ?></h3>
  <div class="copy-row"><input readonly value="0 * * * * php <?= e($cronPath) ?>" aria-label="cron"><button type="button" class="btn btn-sm" data-copy="0 * * * * php <?= e($cronPath) ?>"><?= e(t('common.copy')) ?></button></div>
  <h3 class="h5"><?= e(t('admin.blog_cron_url')) ?></h3>
  <div class="copy-row"><input readonly value="<?= e($cronUrl) ?>" aria-label="cron url"><button type="button" class="btn btn-sm" data-copy="<?= e($cronUrl) ?>"><?= e(t('common.copy')) ?></button></div>
  <p class="small muted"><?= e(t('admin.blog_cron_url_help')) ?></p>
  <p class="small <?= $finishSupported ? 'muted' : 'err' ?>"><?= e(t($finishSupported ? 'admin.blog_self_ok' : 'admin.blog_self_no')) ?></p>
</div>
<?php endif; ?>
