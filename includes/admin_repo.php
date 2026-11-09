<?php
/**
 * Admin write operations: generic entity CRUD, projects (with technologies), messages, settings.
 */
declare(strict_types=1);

/* ------------------------------------------------------- generic entities */

/**
 * Validate a submitted entity form against its field definitions.
 * @return array{0:array<string,string>,1:array<string,string>} [clean, errors]
 */
function entity_validate(array $cfg, array $input): array
{
    $rules = [];
    $labels = [];
    foreach ($cfg['fields'] as $name => $f) {
        $rules[$name] = $f['rules'] ?? '';
        $labels[$name] = $f['label'];
    }
    [$clean, $errors] = validate($input, $rules, $labels);

    foreach ($cfg['fields'] as $name => $f) {
        if ($f['type'] === 'checkbox') {
            $clean[$name] = !empty($input[$name]) ? '1' : '0';
            unset($errors[$name]);
        }
        if ($f['type'] === 'select' && !isset($errors[$name])) {
            if (!array_key_exists($clean[$name] ?? '', field_options($f))) {
                $errors[$name] = 'Choose a valid option for ' . $f['label'] . '.';
            }
        }
    }
    return [$clean, $errors];
}

function entity_find(array $cfg, int $id): ?array
{
    return fetch_one('SELECT * FROM `' . $cfg['table'] . '` WHERE id = ?', [$id]);
}

/** Insert (id = 0) or update. Column names come from the entity config only. */
function entity_save(array $cfg, int $id, array $clean): int
{
    $cols = [];
    $vals = [];
    foreach ($cfg['fields'] as $name => $f) {
        $v = $clean[$name] ?? '';
        $cols[] = $name;
        $vals[] = ($v === '' && !empty($f['null_if_empty'])) ? null : $v;
    }
    if ($id > 0) {
        $set = implode(', ', array_map(static fn($c) => "`$c` = ?", $cols));
        run('UPDATE `' . $cfg['table'] . '` SET ' . $set . ' WHERE id = ?', [...$vals, $id]);
        return $id;
    }
    $colSql = implode(', ', array_map(static fn($c) => "`$c`", $cols));
    $marks = implode(', ', array_fill(0, count($cols), '?'));
    run('INSERT INTO `' . $cfg['table'] . "` ($colSql) VALUES ($marks)", $vals);
    return last_id();
}

/** @return string|null error message, null on success */
function entity_delete(array $cfg, int $id): ?string
{
    try {
        run('DELETE FROM `' . $cfg['table'] . '` WHERE id = ?', [$id]);
        return null;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // foreign-key restriction
            return 'This ' . $cfg['singular'] . ' is still in use. Move or remove what depends on it first.';
        }
        throw $e;
    }
}

/* ---------------------------------------------------------------- projects */

const PROJECT_RULES = [
    'title'           => 'required|min:2|max:120',
    'slug'            => 'required|slug|max:80',
    'tagline'         => 'required|max:200',
    'summary'         => 'required|max:500',
    'details'         => 'required|max:6000',
    'category_id'     => 'required|int',
    'status'          => 'required|in:production,shipped,prototype,research,in_development',
    'year_label'      => 'max:20',
    'live_url'        => 'url|max:255',
    'repo_url'        => 'url|max:255',
    'highlight_value' => 'max:20',
    'highlight_label' => 'max:60',
    'sort_order'      => 'required|int|between:0,9999',
];
const PROJECT_LABELS = [
    'title' => 'Title', 'slug' => 'Address slug', 'tagline' => 'Tagline', 'summary' => 'Summary',
    'details' => 'Details', 'category_id' => 'Area', 'status' => 'Status', 'year_label' => 'Year',
    'live_url' => 'Live site URL', 'repo_url' => 'Source URL', 'highlight_value' => 'Highlight value',
    'highlight_label' => 'Highlight label', 'sort_order' => 'Sort order',
];

/** @return list<string> unique technology names parsed from "A, B, C" */
function parse_tech_list(string $raw): array
{
    $seen = [];
    foreach (explode(',', $raw) as $name) {
        $name = clean_text($name);
        if ($name !== '' && !isset($seen[mb_strtolower($name)])) {
            $seen[mb_strtolower($name)] = $name;
        }
    }
    return array_values($seen);
}

/**
 * Validate the project form.
 * @return array{0:array<string,mixed>,1:array<string,string>}
 */
function project_validate(array $input, int $id): array
{
    [$clean, $errors] = validate($input, PROJECT_RULES, PROJECT_LABELS);

    if (!isset($errors['category_id']) && (int) fetch_value('SELECT COUNT(*) FROM project_categories WHERE id = ?', [(int) $clean['category_id']]) === 0) {
        $errors['category_id'] = 'Choose a valid area.';
    }
    if (!isset($errors['slug']) && $clean['slug'] !== '') {
        $taken = fetch_value('SELECT COUNT(*) FROM projects WHERE slug = ? AND id <> ?', [$clean['slug'], $id]);
        if ((int) $taken > 0) {
            $errors['slug'] = 'Another project already uses this address slug.';
        }
    }

    $tech = parse_tech_list((string) ($input['technologies'] ?? ''));
    foreach ($tech as $t) {
        if (mb_strlen($t) > 50) {
            $errors['technologies'] = 'Each technology name must be at most 50 characters.';
        }
    }
    if (count($tech) > 16) {
        $errors['technologies'] = 'List at most 16 technologies.';
    }
    $clean['technologies'] = $tech;
    $clean['is_featured'] = !empty($input['is_featured']) ? 1 : 0;
    $clean['is_visible']  = !empty($input['is_visible']) ? 1 : 0;
    return [$clean, $errors];
}

/** Insert or update a project and rewrite its technology links in one transaction. */
function project_save(int $id, array $c): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $fields = [
            $c['slug'], $c['title'], $c['tagline'], $c['summary'], $c['details'], (int) $c['category_id'], $c['status'],
            $c['year_label'], $c['repo_url'], $c['live_url'], $c['highlight_value'], $c['highlight_label'],
            $c['is_featured'], $c['is_visible'], (int) $c['sort_order'],
        ];
        if ($id > 0) {
            run(
                'UPDATE projects SET slug=?, title=?, tagline=?, summary=?, details=?, category_id=?, status=?, year_label=?,
                        repo_url=?, live_url=?, highlight_value=?, highlight_label=?, is_featured=?, is_visible=?, sort_order=?
                  WHERE id = ?',
                [...$fields, $id]
            );
        } else {
            run(
                'INSERT INTO projects (slug, title, tagline, summary, details, category_id, status, year_label,
                        repo_url, live_url, highlight_value, highlight_label, is_featured, is_visible, sort_order)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                $fields
            );
            $id = last_id();
        }

        run('DELETE FROM project_technologies WHERE project_id = ?', [$id]);
        foreach ($c['technologies'] as $name) {
            run('INSERT IGNORE INTO technologies (name) VALUES (?)', [$name]);
            $tid = (int) fetch_value('SELECT id FROM technologies WHERE name = ?', [$name]);
            run('INSERT IGNORE INTO project_technologies (project_id, technology_id) VALUES (?, ?)', [$id, $tid]);
        }
        run('DELETE FROM technologies WHERE id NOT IN (SELECT technology_id FROM project_technologies)');

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function project_delete(int $id): void
{
    run('DELETE FROM projects WHERE id = ?', [$id]);   // links cascade
    run('DELETE FROM technologies WHERE id NOT IN (SELECT technology_id FROM project_technologies)');
}

function project_tech_string(int $id): string
{
    return implode(', ', array_column(fetch_all(
        'SELECT t.name FROM project_technologies pt JOIN technologies t ON t.id = pt.technology_id WHERE pt.project_id = ? ORDER BY t.name',
        [$id]
    ), 'name'));
}

/* ---------------------------------------------------------------- messages */

function unread_message_count(): int
{
    return (int) fetch_value('SELECT COUNT(*) FROM messages WHERE is_read = 0');
}
