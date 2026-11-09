<?php
/**
 * Home and About.
 * Dynamic sources: settings, metrics, experience (current roles), projects (featured).
 */
declare(strict_types=1);
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/layout.php';

$metrics   = get_metrics();
$featured  = get_projects(true);
$current   = array_values(array_filter(get_experience(), static fn($x) => $x['end_date'] === null));
$resume    = setting('resume_path');
$brand     = setting('brand_name', 'Umer Qureshi');
$nameLines = preg_split('/\s+/', trim($brand)) ?: [$brand];

// The strongest skills, for the moving band under the hero.
$topSkills = [];
foreach (get_skill_groups() as $g) {
    foreach ($g['skills'] as $sk) {
        if ($sk['status'] !== 'learning') {
            $topSkills[] = $sk;
        }
    }
}
usort($topSkills, static fn($a, $b) => (int) $b['proficiency'] <=> (int) $a['proficiency']);
$topSkills = array_slice(array_column($topSkills, 'name'), 0, 14);

// Each layer of the stack, with the project that proves it. Slugs must exist in `projects`.
$layers = [
    ['Browser',          'Fast, accessible interfaces in Next.js, Tailwind and hand-drawn Canvas dashboards.', 'creative-studio-site'],
    ['Server',           'Authenticated APIs and admin CMSs in Next.js, PHP and FastAPI, with an audit log on every change.', 'iict-portal'],
    ['Database',         'Normalised schemas, JSONB where reads dominate, and queries that cannot be injected.', 'cs-muet-website'],
    ['Network',          'Real-time and offline-first: WebSocket, WebRTC and an embedded TURN relay.', 'nexus-ecosystem'],
    ['Operating system', 'Schedulers, allocators and deadlock detection in C, beside live /proc data.', 'kernelviz-os'],
    ['Firmware',         'ESP32 code that samples ECG at 200 Hz and decides when to sound an alarm.', 'meditrack'],
];
$bySlug = [];
foreach (get_projects() as $p) {
    $bySlug[$p['slug']] = $p;
}

page_start([
    'title'       => '',
    'page'        => 'home',
    'description' => setting('hero_headline') . ' ' . setting('hero_intro'),
]);
?>
<section class="hero tone-nil" aria-labelledby="hero-title">
  <div class="container-xxl hero__grid">
    <div class="hero__copy">
      <p class="hero__hello"><span class="hero__salaam" lang="ar" dir="rtl" aria-hidden="true">سلام</span><span class="hero__role"><?= e(setting('role_title')) ?></span></p>
      <h1 id="hero-title" class="hero__name" data-hero-name>
        <?php foreach ($nameLines as $line): ?><span class="hero__line"><?= e($line) ?></span><?php endforeach; ?>
      </h1>
      <p class="hero__lede"><?= e(setting('hero_headline')) ?></p>
      <p class="hero__intro"><?= e(setting('hero_intro')) ?></p>
      <div class="hero__actions">
        <a class="btn btn-signal btn-lg" data-magnetic href="<?= e(url('projects.php')) ?>">See the projects <?= icon('arrow', 20) ?></a>
        <?php if ($resume !== ''): ?>
          <a class="btn btn-line btn-lg" href="<?= e(url($resume)) ?>" download><?= icon('download', 18) ?> Download résumé</a>
        <?php endif; ?>
      </div>
      <a class="sticker" href="#about">
        <span class="visually-hidden">Scroll down to the about section</span>
        <svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">
          <defs><path id="sticker-ring" d="M50,50 m-37,0 a37,37 0 1,1 74,0 a37,37 0 1,1 -74,0"/></defs>
          <g class="sticker__ring"><text font-size="11" font-weight="700" fill="currentColor" textLength="228" lengthAdjust="spacing"><textPath href="#sticker-ring">scroll down • scroll down • </textPath></text></g>
        </svg>
        <?= icon('down', 30) ?>
      </a>
    </div>

    <aside class="badge" aria-labelledby="now-title" data-badge>
      <span class="badge__strap" aria-hidden="true"></span>
      <span class="badge__clip" aria-hidden="true"></span>
      <div class="badge__card tone-paper">
        <div class="badge__top tone-crimson">
          <img src="<?= e(asset('img/mark.svg')) ?>" width="44" height="44" alt="">
          <p class="badge__name"><?= e(setting('owner_name')) ?></p>
          <p class="badge__role"><?= e(setting('role_title')) ?></p>
        </div>
        <div class="badge__body">
          <h2 id="now-title" class="badge__title">Right now</h2>
          <dl class="readouts">
            <div>
              <dt>Local time</dt>
              <dd class="readout"><time data-clock datetime="">--:--:--</time> <span class="readout__unit">PKT</span></dd>
            </div>
            <div>
              <dt>Based in</dt>
              <dd><?= e(setting('location')) ?></dd>
            </div>
            <div>
              <dt>Availability</dt>
              <dd><span class="status-dot" aria-hidden="true"></span><?= e(setting('availability')) ?></dd>
            </div>
          </dl>
          <?php if ($current): ?>
            <h3 class="panel__sub">In post</h3>
            <ul class="roles">
              <?php foreach ($current as $x): ?>
                <li>
                  <span class="roles__org"><?= e($x['short_name'] !== '' ? $x['short_name'] : $x['organization']) ?></span>
                  <span class="roles__role"><?= e($x['role']) ?></span>
                  <span class="readout roles__time" data-since="<?= e($x['start_date']) ?>"><?= e(duration_label(months_between($x['start_date']))) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
        <div class="badge__code" aria-hidden="true"></div>
      </div>
    </aside>
  </div>

</section>

<?php if ($topSkills): ?>
<div class="marquee-wrap">
  <div class="marquee tone-crimson" aria-hidden="true">
    <div class="marquee__track">
      <ul class="marquee__list"><?php foreach ($topSkills as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul>
      <ul class="marquee__list" data-dup><?php foreach ($topSkills as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($metrics): ?>
<section class="readings" aria-label="Key figures">
  <ul class="container-xxl readings__list">
    <?php foreach ($metrics as $m): ?>
      <li class="reading">
        <p class="reading__value readout" data-count="<?= e($m['value_num']) ?>" data-decimals="<?= (int) $m['decimals'] ?>"
           data-prefix="<?= e($m['prefix']) ?>" data-suffix="<?= e($m['suffix']) ?>"><?= e($m['prefix'] . number_format((float) $m['value_num'], (int) $m['decimals']) . $m['suffix']) ?></p>
        <p class="reading__label"><?= e($m['label']) ?></p>
        <p class="reading__detail"><?= e($m['detail']) ?></p>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="section about tone-flip" id="about" aria-labelledby="about-title">
  <div class="container-xxl">
    <h2 id="about-title" class="about__statement"><?= words_wrap('I work where hardware, operating systems and the web meet.') ?></h2>
    <div class="about__cols"><?= paragraphs(setting('about_body')) ?></div>
    <p class="prose__links">
      <a class="link-arrow" href="<?= e(url('skills.php')) ?>">Skills, education and experience <?= icon('arrow', 20) ?></a>
    </p>
  </div>
</section>

<section class="section layers-section" aria-labelledby="layers-title">
  <div class="container-xxl">
    <div class="section__head">
      <h2 id="layers-title" class="section__title">One engineer, every layer of the stack.</h2>
      <p class="section__lede">Open a layer to see the project where I did that work.</p>
    </div>
    <ol class="layers" data-layers>
      <?php foreach ($layers as $i => [$name, $what, $slug]): ?>
        <?php $proj = $bySlug[$slug] ?? null; ?>
        <li class="layer<?= $i === 0 ? ' is-open' : '' ?>">
          <h3 class="layer__name"><button type="button" class="layer__tab" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="layer-<?= $i ?>"><?= e($name) ?></button></h3>
          <div class="layer__body" id="layer-<?= $i ?>">
            <p class="layer__what"><?= e($what) ?></p>
            <?php if ($proj): ?>
              <a class="layer__proof" href="<?= e(url('projects.php') . '#' . $proj['slug']) ?>"><?= e($proj['title']) ?> <?= icon('arrow', 16) ?></a>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section tone-flip" aria-labelledby="work-title">
  <div class="container-xxl">
    <div class="section__head section__head--split">
      <h2 id="work-title" class="section__title">Selected work</h2>
      <a class="link-arrow" href="<?= e(url('projects.php')) ?>">All <?= count(get_projects()) ?> projects <?= icon('arrow', 20) ?></a>
    </div>
    <ul class="work">
      <?php foreach ($featured as $p): ?>
        <li class="work__item sheen" data-cat="<?= e($p['category_slug']) ?>">
          <div class="work__sig"><?= project_signature($p['slug'], $p['category_slug']) ?></div>
          <?php if ($p['highlight_value'] !== ''): ?>
            <p class="work__stat"><span class="readout"><?= e($p['highlight_value']) ?></span><span><?= e($p['highlight_label']) ?></span></p>
          <?php endif; ?>
          <div class="work__body">
            <p class="work__cat"><?= e($p['category_name']) ?></p>
            <h3 class="work__title"><a href="<?= e(url('projects.php') . '#' . $p['slug']) ?>"><?= e($p['title']) ?></a></h3>
            <p class="work__tag"><?= e($p['tagline']) ?></p>
            <ul class="chips" aria-label="Technologies">
              <?php foreach (array_slice($p['tech'], 0, 5) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?>
            </ul>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php
page_end(true);
