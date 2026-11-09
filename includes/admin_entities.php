<?php
/**
 * Declarative definitions for the simple CRUD screens (admin/manage.php).
 * Table and column names come only from this file, never from the request;
 * request values are always bound as parameters.
 *
 * Field keys: label, type (text|textarea|number|select|date|checkbox|url), rules (see validation.php),
 *             options | options_sql (for selects), help, null_if_empty (store NULL), default.
 */
declare(strict_types=1);

function admin_entities(): array
{
    return [
        'skills' => [
            'title' => 'Skills', 'singular' => 'skill', 'table' => 'skills', 'name_field' => 'name',
            'list' => 'SELECT s.id, c.name AS category, s.name, s.proficiency, s.status
                         FROM skills s JOIN skill_categories c ON c.id = s.category_id
                     ORDER BY c.sort_order, s.sort_order, s.id',
            'columns' => ['category' => 'Group', 'name' => 'Skill', 'proficiency' => 'Level', 'status' => 'Status'],
            'fields' => [
                'category_id' => ['label' => 'Group', 'type' => 'select', 'rules' => 'required|int',
                                  'options_sql' => 'SELECT id, name FROM skill_categories ORDER BY sort_order, id'],
                'name'        => ['label' => 'Skill', 'type' => 'text', 'rules' => 'required|max:60'],
                'proficiency' => ['label' => 'Level (1 to 10)', 'type' => 'number', 'rules' => 'required|int|between:1,10', 'default' => '5',
                                  'help' => 'Your own assessment of day-to-day confidence.'],
                'status'      => ['label' => 'Status', 'type' => 'select', 'rules' => 'required|in:core,learning',
                                  'options' => ['core' => 'Core skill', 'learning' => 'Still learning'], 'default' => 'core'],
                'sort_order'  => ['label' => 'Sort order', 'type' => 'number', 'rules' => 'required|int|between:0,9999', 'default' => '100'],
            ],
        ],
        'skill_categories' => [
            'title' => 'Skill groups', 'singular' => 'skill group', 'table' => 'skill_categories', 'name_field' => 'name',
            'list' => 'SELECT c.id, c.name, c.sort_order, (SELECT COUNT(*) FROM skills s WHERE s.category_id = c.id) AS skills
                         FROM skill_categories c ORDER BY c.sort_order, c.id',
            'columns' => ['name' => 'Group', 'skills' => 'Skills', 'sort_order' => 'Order'],
            'fields' => [
                'name'       => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:60'],
                'blurb'      => ['label' => 'One-line description', 'type' => 'text', 'rules' => 'max:200'],
                'sort_order' => ['label' => 'Sort order', 'type' => 'number', 'rules' => 'required|int|between:0,9999', 'default' => '100'],
            ],
        ],
        'education' => [
            'title' => 'Education', 'singular' => 'education entry', 'table' => 'education', 'name_field' => 'title',
            'list' => 'SELECT id, kind, status, institution, title, sort_order FROM education ORDER BY sort_order, id',
            'columns' => ['title' => 'Title', 'institution' => 'Institution', 'kind' => 'Type', 'status' => 'Status'],
            'fields' => [
                'kind'        => ['label' => 'Type', 'type' => 'select', 'rules' => 'required|in:degree,self_study,certification',
                                  'options' => ['degree' => 'Degree', 'self_study' => 'Self-study', 'certification' => 'Certification']],
                'status'      => ['label' => 'Status', 'type' => 'select', 'rules' => 'required|in:completed,in_progress,planned',
                                  'options' => ['completed' => 'Completed', 'in_progress' => 'In progress', 'planned' => 'Planned']],
                'institution' => ['label' => 'Institution', 'type' => 'text', 'rules' => 'required|max:120'],
                'title'       => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|max:160'],
                'start_date'  => ['label' => 'Start date', 'type' => 'date', 'rules' => 'date', 'null_if_empty' => true],
                'end_date'    => ['label' => 'End date (blank if ongoing)', 'type' => 'date', 'rules' => 'date', 'null_if_empty' => true],
                'grade_label' => ['label' => 'Grade label', 'type' => 'text', 'rules' => 'max:30', 'help' => 'For example: CGPA'],
                'grade_value' => ['label' => 'Grade value', 'type' => 'text', 'rules' => 'max:30', 'help' => 'For example: 3.70 / 4.00'],
                'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'required|max:1000'],
                'sort_order'  => ['label' => 'Sort order', 'type' => 'number', 'rules' => 'required|int|between:0,9999', 'default' => '100'],
            ],
        ],
        'courses' => [
            'title' => 'Coursework', 'singular' => 'course', 'table' => 'courses', 'name_field' => 'title',
            'list' => 'SELECT c.id, c.title, e.title AS education FROM courses c JOIN education e ON e.id = c.education_id ORDER BY e.sort_order, c.sort_order, c.id',
            'columns' => ['title' => 'Course', 'education' => 'Belongs to'],
            'fields' => [
                'education_id' => ['label' => 'Belongs to', 'type' => 'select', 'rules' => 'required|int',
                                   'options_sql' => 'SELECT id, title FROM education ORDER BY sort_order, id'],
                'title'        => ['label' => 'Course title', 'type' => 'text', 'rules' => 'required|max:80'],
                'sort_order'   => ['label' => 'Sort order', 'type' => 'number', 'rules' => 'required|int|between:0,9999', 'default' => '100'],
            ],
        ],
        'experience' => [
            'title' => 'Experience', 'singular' => 'role', 'table' => 'experience', 'name_field' => 'role',
            'list' => 'SELECT id, role, organization, start_date, end_date FROM experience ORDER BY (end_date IS NULL) DESC, start_date DESC, id DESC',
            'columns' => ['role' => 'Role', 'organization' => 'Organisation', 'start_date' => 'Started', 'end_date' => 'Ended'],
            'fields' => [
                'role'         => ['label' => 'Role', 'type' => 'text', 'rules' => 'required|max:120'],
                'organization' => ['label' => 'Organisation', 'type' => 'text', 'rules' => 'required|max:160'],
                'short_name'   => ['label' => 'Short name', 'type' => 'text', 'rules' => 'max:60', 'help' => 'Shown in the home page panel.'],
                'org_url'      => ['label' => 'Website', 'type' => 'url', 'rules' => 'url|max:255'],
                'start_date'   => ['label' => 'Start date', 'type' => 'date', 'rules' => 'required|date'],
                'end_date'     => ['label' => 'End date (blank if current)', 'type' => 'date', 'rules' => 'date', 'null_if_empty' => true],
                'summary'      => ['label' => 'Summary', 'type' => 'textarea', 'rules' => 'required|max:400'],
                'highlights'   => ['label' => 'Highlights, one per line', 'type' => 'textarea', 'rules' => 'required|max:3000'],
                'sort_order'   => ['label' => 'Sort order', 'type' => 'number', 'rules' => 'required|int|between:0,9999', 'default' => '100'],
            ],
        ],
        'metrics' => [
            'title' => 'Headline numbers', 'singular' => 'number', 'table' => 'metrics', 'name_field' => 'label',
            'list' => 'SELECT id, label, value_num, suffix, is_visible, sort_order FROM metrics ORDER BY sort_order, id',
            'columns' => ['label' => 'Label', 'value_num' => 'Value', 'is_visible' => 'Shown'],
            'fields' => [
                'label'      => ['label' => 'Label', 'type' => 'text', 'rules' => 'required|max:80'],
                'prefix'     => ['label' => 'Prefix', 'type' => 'text', 'rules' => 'max:8', 'help' => 'For example: <'],
                'value_num'  => ['label' => 'Value', 'type' => 'number', 'rules' => 'required|between:0,999999', 'step' => '0.01'],
                'decimals'   => ['label' => 'Decimal places', 'type' => 'number', 'rules' => 'required|int|between:0,2', 'default' => '0'],
                'suffix'     => ['label' => 'Suffix', 'type' => 'text', 'rules' => 'max:16', 'help' => 'For example: s'],
                'detail'     => ['label' => 'Detail line', 'type' => 'text', 'rules' => 'max:200'],
                'is_visible' => ['label' => 'Show on home page', 'type' => 'checkbox', 'rules' => '', 'default' => '1'],
                'sort_order' => ['label' => 'Sort order', 'type' => 'number', 'rules' => 'required|int|between:0,9999', 'default' => '100'],
            ],
        ],
        'project_categories' => [
            'title' => 'Project areas', 'singular' => 'project area', 'table' => 'project_categories', 'name_field' => 'name',
            'list' => 'SELECT c.id, c.name, c.slug, c.sort_order, (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id) AS projects
                         FROM project_categories c ORDER BY c.sort_order, c.id',
            'columns' => ['name' => 'Area', 'slug' => 'Code', 'projects' => 'Projects'],
            'fields' => [
                'name'       => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:60'],
                'slug'       => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|slug|max:60',
                                 'help' => 'web, systems, iot, ai and research control the signature wave shape.'],
                'sort_order' => ['label' => 'Sort order', 'type' => 'number', 'rules' => 'required|int|between:0,9999', 'default' => '100'],
            ],
        ],
    ];
}

/** @return array<string,string> value => label for a select field */
function field_options(array $field): array
{
    if (isset($field['options'])) {
        return $field['options'];
    }
    if (isset($field['options_sql'])) {
        $out = [];
        foreach (fetch_all($field['options_sql']) as $row) {
            $vals = array_values($row);
            $out[(string) $vals[0]] = (string) $vals[1];
        }
        return $out;
    }
    return [];
}
