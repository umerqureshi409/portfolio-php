<?php
/**
 * Contact. Dynamic target: messages table.
 * Flow: CSRF check, honeypot, minimum fill time, per-IP rate limit, server validation,
 * prepared INSERT. Responds with JSON for the fetch() enhancement or redirects (PRG) without JS.
 */
declare(strict_types=1);
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/layout.php';

start_session();

const CONTACT_RULES = [
    'name'    => 'required|min:2|max:80',
    'email'   => 'required|email|max:160',
    'subject' => 'required|min:3|max:140',
    'message' => 'required|min:10|max:3000',
];
const CONTACT_LABELS = ['name' => 'Name', 'email' => 'Email', 'subject' => 'Subject', 'message' => 'Message'];

$errors = [];
$formError = '';
$GLOBALS['old_input'] = [];

if (is_post()) {
    require_csrf();

    // Bots fill hidden fields; people never see this one. Drop silently, but look successful.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        if (wants_json()) {
            json_out(['ok' => true, 'message' => 'Message sent.']);
        }
        flash('success', 'Message sent.');
        redirect(url('contact.php') . '#sent');
    }

    [$clean, $errors] = validate($_POST, CONTACT_RULES, CONTACT_LABELS);

    if (!$errors) {
        $openedAt = (int) ($_SESSION['contact_opened'] ?? 0);
        $limit = (int) cfg('security.contact_per_hour');
        if ($openedAt === 0 || time() - $openedAt < 3) {
            $formError = 'That was very fast. Take a moment to check your message, then send it again.';
        } elseif (recent_message_count(client_ip()) >= $limit) {
            $formError = 'You have sent several messages in the last hour. Please wait a while before sending another.';
        } else {
            save_message($clean, client_ip());
            unset($_SESSION['contact_opened']);
            unset($_SESSION['csrf']);   // rotate the token after a state change
            if (wants_json()) {
                json_out(['ok' => true, 'message' => 'Message sent. Thank you, ' . $clean['name'] . '.']);
            }
            flash('success', 'Message sent. Thank you, ' . $clean['name'] . '.');
            redirect(url('contact.php') . '#sent');
        }
    }

    if (wants_json()) {
        json_out(['ok' => false, 'errors' => $errors, 'message' => $formError !== '' ? $formError : 'Please fix the highlighted fields.'], $formError !== '' ? 429 : 422);
    }
    $GLOBALS['old_input'] = $_POST;
    http_response_code($formError !== '' ? 429 : 422);
} else {
    $_SESSION['contact_opened'] = time();
}

$flashes = is_post() ? [] : take_flash();
$sent = false;
foreach ($flashes as $f) {
    $sent = $sent || $f['type'] === 'success';
    $sentMessage = $f['message'];
}

$email  = setting('email');
$github = safe_href(setting('github_url'));
$linked = safe_href(setting('linkedin_url'));
$resume = setting('resume_path');

/** Per-field attributes shared by every input. */
function field_attrs(string $name, array $errors): string
{
    $a = ' id="f-' . $name . '" name="' . $name . '" aria-describedby="' . ($errors[$name] ?? false ? 'e-' . $name . ' ' : '') . 'h-' . $name . '"';
    return $a . (isset($errors[$name]) ? ' aria-invalid="true"' : '');
}

page_start([
    'title'       => 'Contact',
    'page'        => 'contact',
    'description' => 'Write to ' . setting('owner_name') . ' about a project, an internship or a collaboration.',
]);
?>
<header class="page-head tone-nil">
  <div class="container-xxl">
    <h1 class="page-head__title">Let's talk</h1>
    <p class="page-head__lede"><?= e(setting('contact_intro')) ?></p>
  </div>
  <span class="page-head__glyph" lang="ar" dir="rtl" aria-hidden="true">سلام</span>
</header>

<section class="section section--tight" aria-label="Contact form and details">
  <div class="container-xxl">
    <div class="row gx-5 gy-5">
      <div class="col-lg-7">
        <div class="postcard tone-paper">
          <span class="postcard__stamp" aria-hidden="true"></span>
          <h2 class="postcard__title">Send me a message</h2>
          <p class="postcard__sub">It lands in my inbox. I answer from my own address.</p>

          <div id="sent" class="notice notice--success" role="status" tabindex="-1"<?= $sent ? '' : ' hidden' ?> data-success>
            <span class="stamp" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12 5 5L20 6"/></svg></span>
            <p class="notice__title">Message sent</p>
            <p data-success-text><?= $sent ? e($sentMessage ?? '') : '' ?></p>
            <p>It is saved in my inbox. If it needs an answer, I will reply to the address you gave.</p>
            <a class="btn btn-line" href="<?= e(url('contact.php')) ?>">Send another message</a>
          </div>

          <form class="contact-form" method="post" action="<?= e(url('contact.php')) ?>" novalidate data-contact-form<?= $sent ? ' hidden' : '' ?>>
            <?= csrf_field() ?>

            <div class="notice notice--error" role="alert" tabindex="-1" data-form-error<?= ($errors || $formError !== '') ? '' : ' hidden' ?>>
              <p class="notice__title"><?= $formError !== '' ? e($formError) : 'Please fix the highlighted fields.' ?></p>
              <ul data-error-list>
                <?php foreach ($errors as $f => $m): ?><li><a href="#f-<?= e($f) ?>"><?= e($m) ?></a></li><?php endforeach; ?>
              </ul>
            </div>

            <div class="field">
              <label for="f-name" class="form-label">Your name</label>
              <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" type="text"<?= field_attrs('name', $errors) ?>
                     value="<?= e(old('name')) ?>" autocomplete="name" required minlength="2" maxlength="80">
              <p class="field__hint" id="h-name">First and last name, so I know who to reply to.</p>
              <p class="field__error" id="e-name" data-error-for="name"><?= e($errors['name'] ?? '') ?></p>
            </div>

            <div class="field">
              <label for="f-email" class="form-label">Email address</label>
              <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" type="email"<?= field_attrs('email', $errors) ?>
                     value="<?= e(old('email')) ?>" autocomplete="email" required maxlength="160" inputmode="email">
              <p class="field__hint" id="h-email">I only use it to answer you.</p>
              <p class="field__error" id="e-email" data-error-for="email"><?= e($errors['email'] ?? '') ?></p>
            </div>

            <div class="field">
              <label for="f-subject" class="form-label">Subject</label>
              <input class="form-control<?= isset($errors['subject']) ? ' is-invalid' : '' ?>" type="text"<?= field_attrs('subject', $errors) ?>
                     value="<?= e(old('subject')) ?>" required minlength="3" maxlength="140">
              <p class="field__hint" id="h-subject">For example: Internship, website rebuild, or hardware question.</p>
              <p class="field__error" id="e-subject" data-error-for="subject"><?= e($errors['subject'] ?? '') ?></p>
            </div>

            <div class="field">
              <label for="f-message" class="form-label">Message</label>
              <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>"<?= field_attrs('message', $errors) ?>
                        rows="7" required minlength="10" maxlength="3000"><?= e(old('message')) ?></textarea>
              <p class="field__hint" id="h-message"><span data-chars>0</span> of 3000 characters. At least 10.</p>
              <p class="field__error" id="e-message" data-error-for="message"><?= e($errors['message'] ?? '') ?></p>
            </div>

            <div class="hp" aria-hidden="true">
              <label for="f-website">Leave this field empty</label>
              <input type="text" id="f-website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <button class="btn btn-signal btn-lg" type="submit" data-submit><span data-submit-label>Send message</span> <?= icon('arrow', 20) ?></button>
          </form>
        </div>
      </div>

      <aside class="col-lg-4 offset-lg-1" aria-label="Other ways to reach me">
        <h2 class="section__title section__title--sm">Other ways to reach me</h2>
        <ul class="contact-list">
          <?php if ($email !== ''): ?>
            <li>
              <span class="contact-list__label">Email</span>
              <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
              <button type="button" class="tool-btn" data-copy="<?= e($email) ?>" aria-label="Copy email address">
                <span data-copy-idle><?= icon('copy', 18) ?></span><span data-copy-done hidden><?= icon('check', 18) ?></span>
              </button>
              <span class="visually-hidden" role="status" data-copy-status></span>
            </li>
          <?php endif; ?>
          <?php if ($github !== ''): ?>
            <li><span class="contact-list__label">GitHub</span><a href="<?= e($github) ?>" rel="noopener"><?= e(preg_replace('#^https?://#', '', $github)) ?></a></li>
          <?php endif; ?>
          <?php if ($linked !== ''): ?>
            <li><span class="contact-list__label">LinkedIn</span><a href="<?= e($linked) ?>" rel="noopener"><?= e(preg_replace('#^https?://(www\.)?#', '', $linked)) ?></a></li>
          <?php endif; ?>
          <li>
            <span class="contact-list__label">Based in</span>
            <span><?= e(setting('location')) ?></span>
            <span class="readout"><time data-clock datetime="">--:--:--</time> PKT</span>
          </li>
          <?php if ($resume !== ''): ?>
            <li><span class="contact-list__label">Résumé</span><a href="<?= e(url($resume)) ?>" download>Download as PDF</a></li>
          <?php endif; ?>
        </ul>

        <h3 class="contact-tips__title">A good first message includes</h3>
        <ul class="contact-tips">
          <li>What you are building, or the role you are hiring for</li>
          <li>Any deadline or technology you already use</li>
          <li>A link, if there is something I can look at</li>
        </ul>
      </aside>
    </div>
  </div>
</section>
<?php
page_end(false, false);
