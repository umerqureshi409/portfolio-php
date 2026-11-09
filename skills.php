<?php
/**
 * Skills and education.
 * Dynamic sources: education, courses, experience, skill_categories, skills.
 */
declare(strict_types=1);
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/layout.php';

$education  = get_education();
$experience = get_experience();
$groups     = get_skill_groups();

$degrees = array_values(array_filter($education, static fn($r) => $r['kind'] === 'degree'));
$roadmap = array_values(array_filter($education, static fn($r) => $r['kind'] !== 'degree'));

$statusText = ['completed' => 'Completed', 'in_progress' => 'In progress', 'planned' => 'Planned'];

page_start([
    'title'       => 'Skills and education',
    'page'        => 'skills',
    'description' => 'Education, experience and the technical skills of ' . setting('owner_name') . ', from firmware and C to Next.js and PostgreSQL.',
]);
?>
<header class="page-head tone-nil">
  <div class="container-xxl">
    <h1 class="page-head__title">Skills and education</h1>
    <p class="page-head__lede">What I have studied, where I have worked, and the tools I trust in production.</p>
  </div>
  <span class="page-head__glyph" lang="ar" dir="rtl" aria-hidden="true">علم</span>
</header>

<div class="subnav-wrap">
  <nav class="subnav" aria-label="On this page" data-subnav>
    <a href="#education">Education</a>
    <?php if ($roadmap): ?><a href="#roadmap">Security roadmap</a><?php endif; ?>
    <a href="#experience">Experience</a>
    <a href="#skills">Skills</a>
  </nav>
</div>

<section class="section section--tight" id="education" aria-labelledby="edu-title">
  <div class="container-xxl split">
    <div class="split__side"><h2 id="edu-title" class="section__title section__title--sm">Education</h2></div>
    <div>
      <?php foreach ($degrees as $d): ?>
        <article class="entry">
          <div class="entry__meta">
            <p class="readout"><?= e(month_year($d['start_date'])) ?> to <?= e(month_year($d['end_date'])) ?></p>
            <?php if ($d['start_date']): ?>
              <p class="entry__elapsed">
                <span class="readout" data-since="<?= e($d['start_date']) ?>"><?= e(duration_label(months_between($d['start_date']))) ?></span> in
              </p>
            <?php endif; ?>
          </div>
          <div class="entry__main">
            <h3 class="entry__title"><?= e($d['title']) ?></h3>
            <p class="entry__org"><?= e($d['institution']) ?></p>
            <?php if ($d['grade_value'] !== ''): ?>
              <p class="entry__grade"><span class="readout"><?= e($d['grade_value']) ?></span> <span><?= e($d['grade_label']) ?></span></p>
            <?php endif; ?>
            <p class="entry__text"><?= e($d['description']) ?></p>
            <?php if ($d['courses']): ?>
              <h4 class="entry__sub">Coursework</h4>
              <ul class="chips chips--wrap">
                <?php foreach ($d['courses'] as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($roadmap): ?>
<section class="section section--tight tone-flip" id="roadmap" aria-labelledby="road-title">
  <div class="container-xxl">
    <div class="section__head">
      <h2 id="road-title" class="section__title section__title--sm">Security roadmap</h2>
      <p class="section__lede">Where I am heading after graduation, in the order I plan to take it.</p>
    </div>
    <ol class="track">
      <?php foreach ($roadmap as $i => $r): ?>
        <li class="track__step track__step--<?= e($r['status']) ?>">
          <span class="track__no readout" aria-hidden="true"><?= $i + 1 ?></span>
          <h3 class="track__title"><?= e($r['title']) ?></h3>
          <p><span class="badge-state badge-state--<?= e($r['status']) ?>"><?= e($statusText[$r['status']] ?? $r['status']) ?></span></p>
          <p class="track__org"><?= e($r['institution']) ?></p>
          <p class="track__text"><?= e($r['description']) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<section class="section section--tight" id="experience" aria-labelledby="exp-title">
  <div class="container-xxl split">
    <div class="split__side"><h2 id="exp-title" class="section__title section__title--sm">Experience</h2></div>
    <div class="timeline">
      <?php foreach ($experience as $x): ?>
        <article class="entry<?= $x['end_date'] === null ? ' entry--current' : '' ?>">
          <div class="entry__meta">
            <p class="readout"><?= e(month_year($x['start_date'])) ?> to <?= e(month_year($x['end_date'])) ?></p>
            <p class="entry__elapsed">
              <span class="readout" <?= $x['end_date'] === null ? 'data-since="' . e($x['start_date']) . '"' : '' ?>><?= e(duration_label(months_between($x['start_date'], $x['end_date']))) ?></span>
            </p>
          </div>
          <div class="entry__main">
            <h3 class="entry__title"><?= e($x['role']) ?></h3>
            <p class="entry__org">
              <?php $href = safe_href($x['org_url']); ?>
              <?php if ($href !== ''): ?><a href="<?= e($href) ?>" rel="noopener"><?= e($x['organization']) ?></a><?php else: ?><?= e($x['organization']) ?><?php endif; ?>
            </p>
            <p class="entry__text"><?= e($x['summary']) ?></p>
            <ul class="entry__list">
              <?php foreach (lines($x['highlights']) as $line): ?><li><?= e($line) ?></li><?php endforeach; ?>
            </ul>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--tight tone-flip" id="skills" aria-labelledby="skills-title">
  <div class="container-xxl">
    <div class="section__head">
      <h2 id="skills-title" class="section__title section__title--sm">Skills</h2>
      <p class="section__lede">A fuller chip and heavier type mean I use the tool more fluently. This is my own assessment, not a test score.</p>
    </div>
    <div class="skill-grid">
      <?php foreach ($groups as $g): ?>
        <section class="skill-group" aria-labelledby="sg-<?= (int) $g['id'] ?>">
          <h3 id="sg-<?= (int) $g['id'] ?>" class="skill-group__title"><?= e($g['name']) ?></h3>
          <?php if ($g['blurb'] !== ''): ?><p class="skill-group__blurb"><?= e($g['blurb']) ?></p><?php endif; ?>
          <ul class="skill-list">
            <?php foreach ($g['skills'] as $s): ?>
              <?php if ($s['status'] === 'learning'): ?>
                <li class="skill skill--learning">
                  <span class="skill__name"><?= e($s['name']) ?></span>
                  <span class="badge-state badge-state--in_progress">Learning</span>
                </li>
              <?php else: ?>
                <li class="skill" style="--lv:<?= max(0, min(10, (int) $s['proficiency'])) ?>">
                  <span class="skill__name"><?= e($s['name']) ?></span>
                  <span class="visually-hidden">, level <?= (int) $s['proficiency'] ?> of 10, self-assessed</span>
                </li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
page_end();
