<?php
/**
 * Data access for the public pages. Read-only, prepared statements throughout.
 * Admin writes live in includes/admin_repo.php.
 */
declare(strict_types=1);

/** @return array<string,string> */
function all_settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (fetch_all('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = (string) $row['setting_value'];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    return all_settings()[$key] ?? $default;
}

/** @return list<array<string,mixed>> */
function get_metrics(): array
{
    return fetch_all('SELECT * FROM metrics WHERE is_visible = 1 ORDER BY sort_order, id');
}

/** @return list<array<string,mixed>> */
function get_project_categories(): array
{
    return fetch_all(
        'SELECT c.id, c.name, c.slug, COUNT(p.id) AS project_count
           FROM project_categories c
      LEFT JOIN projects p ON p.category_id = c.id AND p.is_visible = 1
       GROUP BY c.id, c.name, c.slug, c.sort_order
       ORDER BY c.sort_order, c.id'
    );
}

/**
 * Visible projects with their technology names attached as ['tech' => [...]].
 * Loaded once per request; the featured subset is filtered in PHP.
 * @return list<array<string,mixed>>
 */
function get_projects(bool $featuredOnly = false): array
{
    static $all = null;
    if ($all === null) {
        $all = fetch_all(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
               FROM projects p
               JOIN project_categories c ON c.id = p.category_id
              WHERE p.is_visible = 1
           ORDER BY p.sort_order, p.id'
        );
        if ($all) {
            $ids = array_map(static fn($p) => (int) $p['id'], $all);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $techRows = fetch_all(
                "SELECT pt.project_id, t.name
                   FROM project_technologies pt
                   JOIN technologies t ON t.id = pt.technology_id
                  WHERE pt.project_id IN ($placeholders)
               ORDER BY t.name",
                $ids
            );
            $byProject = [];
            foreach ($techRows as $row) {
                $byProject[(int) $row['project_id']][] = $row['name'];
            }
            foreach ($all as &$p) {
                $p['tech'] = $byProject[(int) $p['id']] ?? [];
            }
            unset($p);
        }
    }
    return $featuredOnly
        ? array_values(array_filter($all, static fn($p) => (int) $p['is_featured'] === 1))
        : $all;
}

/** @return list<array<string,mixed>> categories, each with ['skills' => [...]] */
function get_skill_groups(): array
{
    $cats = fetch_all('SELECT * FROM skill_categories ORDER BY sort_order, id');
    $skills = fetch_all('SELECT * FROM skills ORDER BY sort_order, id');
    $by = [];
    foreach ($skills as $s) {
        $by[(int) $s['category_id']][] = $s;
    }
    foreach ($cats as &$c) {
        $c['skills'] = $by[(int) $c['id']] ?? [];
    }
    unset($c);
    return array_values(array_filter($cats, static fn($c) => $c['skills'] !== []));
}

/** @return list<array<string,mixed>> education rows, degrees get ['courses' => [...]] */
function get_education(): array
{
    $rows = fetch_all('SELECT * FROM education ORDER BY sort_order, id');
    $courses = fetch_all('SELECT education_id, title FROM courses ORDER BY sort_order, id');
    $by = [];
    foreach ($courses as $c) {
        $by[(int) $c['education_id']][] = $c['title'];
    }
    foreach ($rows as &$r) {
        $r['courses'] = $by[(int) $r['id']] ?? [];
    }
    unset($r);
    return $rows;
}

/** @return list<array<string,mixed>> */
function get_experience(): array
{
    return fetch_all('SELECT * FROM experience ORDER BY (end_date IS NULL) DESC, start_date DESC, id DESC');
}

/* ------------------------------------------------------------ contact form */

function recent_message_count(string $ip, int $minutes = 60): int
{
    return (int) fetch_value(
        'SELECT COUNT(*) FROM messages WHERE ip_address = ? AND created_at > (NOW() - INTERVAL ? MINUTE)',
        [$ip, $minutes]
    );
}

/** @param array{name:string,email:string,subject:string,message:string} $m */
function save_message(array $m, string $ip): int
{
    run(
        'INSERT INTO messages (name, email, subject, message, ip_address) VALUES (?, ?, ?, ?, ?)',
        [$m['name'], $m['email'], $m['subject'], $m['message'], $ip]
    );
    return last_id();
}
