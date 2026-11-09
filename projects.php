<?php
/**
 * Projects.
 * Dynamic sources: projects, project_categories, technologies (via project_technologies).
 * The server applies ?q=, ?cat= and ?status= so the page works without JavaScript;
 * assets/js/site.js then filters the same cards instantly in the browser.
 */
declare(strict_types=1);
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/layout.php';

$projects   = get_projects();
$categories = get_project_categories();
$total      = count($projects);

$validCats     = array_column($categories, 'slug');
$validStatuses = array_values(array_unique(array_column($projects, 'status')));

$q      = mb_strtolower(clean_text(substr((string) ($_GET['q'] ?? ''), 0, 80)));
$cat    = in_array($_GET['cat'] ?? '', $validCats, true) ? (string) $_GET['cat'] : 'all';
$status = in_array($_GET['status'] ?? '', $validStatuses, true) ? (string) $_GET['status'] : 'any';

$shown = 0;
foreach ($projects as &$p) {
    $haystack = mb_strtolower(implode(' ', [$p['title'], $p['tagline'], $p['summary'], $p['category_name'], implode(' ', $p['tech'])]));
    $p['haystack'] = $haystack;
    $p['match'] = ($q === '' || str_contains($haystack, $q))
        && ($cat === 'all' || $p['category_slug'] === $cat)
        && ($status === 'any' || $p['status'] === $status);
    $shown += $p['match'] ? 1 : 0;
}
unset($p);

page_start([
    'title'       => 'Projects',
    'page'        => 'projects',
    'description' => $total . ' projects across web platforms, systems, IoT and AI: production university sites, a hospital system, an OS simulator and more.',
]);
?>
<header class="page-head tone-nil">
  <div class="container-xxl">
    <h1 class="page-head__title">Projects</h1>
    <p class="page-head__lede"><?= $total ?> builds across <?= count($categories) ?> areas. Open any card for the full story and the stack behind it.</p>
  </div>
  <span class="page-head__glyph" lang="ar" dir="rtl" aria-hidden="true">عمل</span>
</header>

<section class="section section--tight" aria-label="Project list">
  <div class="container-xxl">
    <form class="filters" method="get" action="<?= e(url('projects.php')) ?>" role="search" data-filters>
      <div class="filters__search">
        <label for="q" class="filters__label">Search projects</label>
        <div class="field-icon">
          <?= icon('search', 20) ?>
          <input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Try ESP32 or security" autocomplete="off" maxlength="80">
        </div>
      </div>
      <div class="filters__status">
        <label for="status" class="filters__label">Status</label>
        <select class="form-select" id="status" name="status">
          <option value="any">Any status</option>
          <?php foreach ($validStatuses as $s): ?>
            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filters__actions">
        <button type="submit" class="btn btn-line" data-no-js>Apply filters</button>
        <a class="btn btn-text" href="<?= e(url('projects.php')) ?>" data-reset>Reset</a>
      </div>
      <fieldset class="filters__cats">
        <legend class="filters__label">Area</legend>
        <div class="chipset">
          <label class="chipset__item"><input type="radio" name="cat" value="all"<?= $cat === 'all' ? ' checked' : '' ?>><span>All <b><?= $total ?></b></span></label>
          <?php foreach ($categories as $c): if ((int) $c['project_count'] === 0) { continue; } ?>
            <label class="chipset__item"><input type="radio" name="cat" value="<?= e($c['slug']) ?>"<?= $cat === $c['slug'] ? ' checked' : '' ?>><span><?= e($c['name']) ?> <b><?= (int) $c['project_count'] ?></b></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    </form>

    <p class="results" role="status" aria-live="polite">Showing <span data-result-count><?= $shown ?></span> of <?= $total ?> projects</p>

    <div class="module-grid" data-grid>
      <?php foreach ($projects as $p): ?>
        <article class="module sheen<?= (int) $p['is_featured'] ? ' module--featured' : '' ?>" id="<?= e($p['slug']) ?>"
                 data-slug="<?= e($p['slug']) ?>" data-category="<?= e($p['category_slug']) ?>" data-status="<?= e($p['status']) ?>"
                 data-search="<?= e($p['haystack']) ?>"<?= $p['match'] ? '' : ' hidden' ?>>
          <div class="module__sig"><?= project_signature($p['slug'], $p['category_slug']) ?></div>
          <div class="module__meta">
            <span class="badge-state badge-state--<?= e($p['status']) ?>"><?= e(status_label($p['status'])) ?></span>
            <?php if ($p['year_label'] !== ''): ?><span class="readout module__year"><?= e($p['year_label']) ?></span><?php endif; ?>
          </div>
          <h2 class="module__title">
            <button type="button" class="module__open" data-open="<?= e($p['slug']) ?>" aria-haspopup="dialog"><?= e($p['title']) ?></button>
          </h2>
          <p class="module__tag"><?= e($p['tagline']) ?></p>
          <?php if ($p['highlight_value'] !== ''): ?>
            <p class="module__stat"><span class="readout"><?= e($p['highlight_value']) ?></span> <?= e($p['highlight_label']) ?></p>
          <?php endif; ?>
          <ul class="chips" aria-label="Main technologies">
            <?php foreach (array_slice($p['tech'], 0, 4) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?>
            <?php if (count($p['tech']) > 4): ?><li class="chips__more">+<?= count($p['tech']) - 4 ?></li><?php endif; ?>
          </ul>

          <template data-detail>
            <p class="detail__cat"><?= e($p['category_name']) ?> &middot; <?= e(status_label($p['status'])) ?><?= $p['year_label'] !== '' ? ' &middot; ' . e($p['year_label']) : '' ?></p>
            <p class="detail__summary"><?= e($p['summary']) ?></p>
            <ul class="detail__list">
              <?php foreach (lines($p['details']) as $line): ?><li><?= e($line) ?></li><?php endforeach; ?>
            </ul>
            <h3 class="detail__sub">Built with</h3>
            <ul class="chips chips--wrap">
              <?php foreach ($p['tech'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?>
            </ul>
            <?php $live = safe_href($p['live_url']); $repo = safe_href($p['repo_url']); ?>
            <?php if ($live !== '' || $repo !== ''): ?>
              <div class="detail__links">
                <?php if ($live !== ''): ?><a class="btn btn-signal" href="<?= e($live) ?>" rel="noopener" target="_blank">Visit the live site <?= icon('external', 16) ?></a><?php endif; ?>
                <?php if ($repo !== ''): ?><a class="btn btn-line" href="<?= e($repo) ?>" rel="noopener" target="_blank">View the source <?= icon('github', 16) ?></a><?php endif; ?>
              </div>
            <?php endif; ?>
          </template>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="empty" data-empty<?= $shown > 0 ? ' hidden' : '' ?>>
      <p class="empty__title">No project matches those filters.</p>
      <p>Try a shorter search word, or clear the filters to see all <?= $total ?> projects.</p>
      <a class="btn btn-signal" href="<?= e(url('projects.php')) ?>" data-reset>Clear filters</a>
    </div>

    <?php if (safe_href(setting('github_url')) !== ''): ?>
      <p class="more-repos">More repositories, including work not listed here, are on
        <a href="<?= e(safe_href(setting('github_url'))) ?>" rel="noopener">GitHub</a>.</p>
    <?php endif; ?>
  </div>
</section>

<div class="modal fade" id="project-modal" tabindex="-1" aria-labelledby="project-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="project-modal-title"></h2>
        <button type="button" class="tool-btn" data-bs-dismiss="modal" aria-label="Close"><?= icon('close', 20) ?></button>
      </div>
      <div class="modal-body" data-modal-body></div>
    </div>
  </div>
</div>
<?php
page_end();
