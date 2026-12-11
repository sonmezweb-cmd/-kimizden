<?php $p = $post; ?>
<p class="eyebrow"><a href="<?= e(url('/admin/blog')) ?>"><?= e(t('admin.blog')) ?></a></p>
<div class="page-head"><h1 class="h2"><?= e(t('admin.blog_edit')) ?></h1>
  <?php if ($p['status'] === 'published'): ?><a class="btn btn-sm btn-ghost" href="<?= e(url('/blog/' . $p['slug'], 'tr')) ?>" target="_blank" rel="noopener"><?= e(t('admin.blog_open')) ?></a><?php endif; ?></div>
<form method="post" action="<?= e(url('/admin/blog/' . $p['id'])) ?>" class="card form" data-keep>
  <?= csrf_field() ?>
  <label class="field"><span><?= e(t('admin.blog_post_title')) ?></span><input name="title" maxlength="190" required value="<?= e($p['title']) ?>"></label>
  <label class="field"><span><?= e(t('admin.blog_slug')) ?></span><input name="slug" maxlength="190" value="<?= e($p['slug']) ?>"></label>
  <label class="field"><span><?= e(t('admin.blog_meta')) ?></span><textarea name="meta_description" rows="2" maxlength="300"><?= e($p['meta_description']) ?></textarea></label>
  <label class="field"><span><?= e(t('admin.blog_excerpt')) ?></span><textarea name="excerpt" rows="2" maxlength="600"><?= e($p['excerpt']) ?></textarea></label>
  <label class="field"><span><?= e(t('admin.blog_body')) ?></span><textarea name="body_html" rows="24" class="mono"><?= e($p['body_html']) ?></textarea>
    <small class="muted"><?= e(t('admin.blog_body_help')) ?></small></label>
  <fieldset class="radios"><legend><?= e(t('status.title')) ?></legend>
    <label class="check"><input type="radio" name="status" value="published" <?= $p['status'] === 'published' ? 'checked' : '' ?>> <?= e(t('admin.blog_published')) ?></label>
    <label class="check"><input type="radio" name="status" value="draft" <?= $p['status'] !== 'published' ? 'checked' : '' ?>> <?= e(t('admin.blog_draft')) ?></label></fieldset>
  <p class="small muted"><?= e(t('admin.blog_meta_info', ['kw' => (string)$p['keyword'], 'model' => (string)($p['model'] ?? '—')])) ?></p>
  <button class="btn btn-primary"><?= e(t('common.save')) ?></button>
</form>
