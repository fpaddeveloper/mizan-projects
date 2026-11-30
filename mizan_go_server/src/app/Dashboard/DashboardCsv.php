<?php

namespace App\Dashboard;

use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds and updates many dashboards from one CSV, and writes the same format for download.
 *
 * One row per filter; rows with the same title are one dashboard. Columns (any order, any case):
 *   title, description, kategori, sort_order, is_active, link_looker, embed,
 *   filter_id, filter_parameter, hide_if_no_match, show_button, button_label, button_positions
 *
 * - Dashboards are matched by title (case and extra spaces ignored): a new title adds a dashboard,
 *   a known one is updated and its filters are replaced by the file's.
 * - Dashboards not in the file are left alone; thumbnails are kept.
 * - Dashboard columns may be filled on every row of the dashboard or only once, but not with different values.
 * - "embed" may be empty when "link_looker" is filled; the embed link is made from it.
 * - yes/no columns accept only yes or no. button_positions are separated by "|".
 * - If any row is wrong, nothing is saved and the problems are listed.
 */
class DashboardCsv
{
    public const COLUMNS = [
        'title', 'description', 'kategori', 'sort_order', 'is_active', 'link_looker', 'embed',
        'filter_id', 'filter_parameter', 'hide_if_no_match', 'show_button', 'button_label', 'button_positions',
    ];

    private const ALIASES = [
        'category' => 'kategori',
        'active' => 'is_active',
        'isactive' => 'is_active',
        'embed_url' => 'embed',
        'filter_attribute' => 'filter_parameter',
    ];

    private const MAX_PROBLEMS = 20;

    public function __construct(private DashboardService $service) {}

    /** @return array{created: int, updated: int} */
    public function import(string $path, User $uploader): array
    {
        $dashboards = $this->parse($path);

        $existing = [];
        foreach (Dashboard::get(['id', 'title']) as $d) {
            $existing[$this->key($d->title)][] = $d->id;
        }

        return DB::transaction(function () use ($dashboards, $existing, $uploader) {
            $created = $updated = 0;
            $problems = [];
            foreach ($dashboards as $d) {
                $ids = $existing[$this->key($d['request']['title'])] ?? [];
                try {
                    if (count($ids) > 1) {
                        throw new DashboardException(400, 'duplicate_title', count($ids).' dashboards already have this title; rename one in the form first.');
                    }
                    if ($ids) {
                        $this->service->update($ids[0], $d['request']);
                        $updated++;
                    } else {
                        $this->service->create($uploader->email, $d['request']);
                        $created++;
                    }
                } catch (DashboardException $e) {
                    $problems[] = "Line {$d['line']} “{$d['request']['title']}”: {$e->getMessage()}";
                    if (count($problems) >= self::MAX_PROBLEMS) {
                        break;
                    }
                }
            }
            if ($problems) {
                throw new DashboardImportException('Some dashboards have problems. Fix them and upload again; nothing was saved.', $problems);
            }

            return ['created' => $created, 'updated' => $updated];
        });
    }

    /**
     * Rows grouped into dashboard requests for DashboardService, in file order.
     *
     * @return list<array{line: int, request: array}>
     */
    public function parse(string $path): array
    {
        $handle = @fopen($path, 'r');
        if ($handle === false) {
            throw new DashboardImportException('The file could not be read.');
        }

        try {
            $first = fgets($handle);
            if ($first === false || trim($first) === '') {
                throw new DashboardImportException('The file is empty.');
            }
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delimiter = $this->detectDelimiter($first);
            $columns = $this->columns(str_getcsv($first, $delimiter, '"', ''));

            $groups = [];
            $problems = [];
            $line = 1;
            while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $line++;
                if ($cells === [null] || trim(implode('', $cells)) === '') {
                    continue;
                }
                $value = function (string $name) use ($columns, $cells): string {
                    foreach ($columns[$name] ?? [] as $i) {
                        $v = trim((string) ($cells[$i] ?? ''));
                        if ($v !== '') {
                            return $v;
                        }
                    }

                    return '';
                };

                $title = preg_replace('/\s+/u', ' ', $value('title'));
                if ($title === '') {
                    $problems[] = "Line {$line}: title is empty.";

                    continue;
                }
                $key = $this->key($title);
                $groups[$key] ??= ['line' => $line, 'title' => $title, 'fields' => [], 'filters' => []];
                $group = &$groups[$key];

                $row = [
                    'description' => $value('description'),
                    'kategori' => $value('kategori'),
                    'sort_order' => $value('sort_order'),
                    'is_active' => strtolower($value('is_active')),
                    'embed' => $value('embed') ?: $this->embedFromLink($value('link_looker')),
                ];
                if ($row['sort_order'] !== '' && ! preg_match('/^-?\d+$/', $row['sort_order'])) {
                    $problems[] = "Line {$line}: sort_order \"{$row['sort_order']}\" is not a whole number.";
                }
                foreach ($row as $field => $v) {
                    if ($v === '') {
                        continue;
                    }
                    $known = $group['fields'][$field] ?? null;
                    if ($known !== null && $known !== $v) {
                        $problems[] = "Line {$line}: {$field} differs from an earlier row of “{$title}” (\"{$known}\" vs \"{$v}\").";
                    }
                    $group['fields'][$field] ??= $v;
                }

                $filter = $this->filter($line, $value, $problems);
                if ($filter !== null) {
                    $group['filters'][] = $filter;
                }
                unset($group);

                if (count($problems) >= self::MAX_PROBLEMS) {
                    break;
                }
            }
        } finally {
            fclose($handle);
        }

        foreach ($groups as $g) {
            if (! isset($g['fields']['embed']) && count($problems) < self::MAX_PROBLEMS) {
                $problems[] = "Line {$g['line']}: “{$g['title']}” has no embed or link_looker.";
            }
            if (isset($g['fields']['is_active']) && ! in_array($g['fields']['is_active'], ['yes', 'no'], true)) {
                $problems[] = "Line {$g['line']}: is_active must be yes or no.";
            }
        }
        if ($problems) {
            throw new DashboardImportException('Some rows have problems. Fix them and upload again; nothing was saved.', array_slice($problems, 0, self::MAX_PROBLEMS));
        }
        if ($groups === []) {
            throw new DashboardImportException('The file has no dashboards.');
        }

        return array_map(fn (array $g) => [
            'line' => $g['line'],
            'request' => [
                'title' => $g['title'],
                'description' => $g['fields']['description'] ?? null,
                'category' => $g['fields']['kategori'] ?? null,
                'embedUrl' => $g['fields']['embed'],
                'sortOrder' => (int) ($g['fields']['sort_order'] ?? 0),
                'active' => ($g['fields']['is_active'] ?? 'yes') === 'yes',
                'filters' => $g['filters'],
            ],
        ], array_values($groups));
    }

    /** All dashboards as CSV, for editing and uploading again. */
    public function export(): string
    {
        $rows = [];
        foreach ($this->service->adminList() as $d) {
            $base = [
                $d->title, (string) $d->description, (string) $d->category, $d->sort_order, $d->active ? 'yes' : 'no',
                $this->linkFromEmbed($d->embed_url), $d->embed_url,
            ];
            if ($d->filters->isEmpty()) {
                $rows[] = [...$base, '', '', '', '', '', ''];
            }
            foreach ($d->filters as $f) {
                $rows[] = [
                    ...$base,
                    $f->param_id,
                    $f->attribute?->value ?? '',
                    $f->unmatched === UnmatchedBehavior::HIDE ? 'yes' : 'no',
                    $f->user_selectable ? 'yes' : 'no',
                    (string) $f->button_label,
                    implode('|', $f->visiblePositions()),
                ];
            }
        }

        return $this->toCsv($rows);
    }

    /** A small file showing every column: a dashboard with an area filter and a branch button, and one without filters. */
    public function example(): string
    {
        $casa = [
            '1. CASA Lock Overview', 'Saldo dan booking CASA Lock', 'CASA Lock', '1', 'yes',
            'https://datastudio.google.com/reporting/e6cfca0c-2a09-43d2-9747-5ae5a61ed350/page/p_uawsvc7k8d',
            'https://datastudio.google.com/embed/reporting/e6cfca0c-2a09-43d2-9747-5ae5a61ed350/page/p_uawsvc7k8d',
        ];
        $fee = [
            '6. Beban Bagi Hasil Funding', 'Beban bagi hasil per bulan', 'Feebased Income', '7', 'no',
            'https://datastudio.google.com/reporting/2198f260-f574-4ece-8a28-c639eb23d8ea/page/p_fbucyhrjwd',
            '',
        ];

        return $this->toCsv([
            [...$casa, 'df9', 'AREA', 'yes', 'no', '', ''],
            [...$casa, 'df8', 'BRANCH', 'yes', 'yes', 'Branch', 'Head area|GBRM'],
            [...$fee, '', '', '', '', '', ''],
        ]);
    }

    /** Looker share link → embed link: "https://host/reporting/…" → "https://host/embed/reporting/…". */
    public function embedFromLink(string $link): string
    {
        $parts = parse_url($link);
        if ($link === '' || $parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return $link;
        }
        $path = $parts['path'] ?? '';
        if (str_starts_with($path, '/embed/')) {
            return $link;
        }
        $prefix = $parts['scheme'].'://'.$parts['host'];

        return $prefix.'/embed'.substr($link, strlen($prefix));
    }

    private function linkFromEmbed(string $embed): string
    {
        return preg_replace('#^(https://[^/]+)/embed/#', '$1/', $embed);
    }

    /** @param callable(string): string $value */
    private function filter(int $line, callable $value, array &$problems): ?array
    {
        $paramId = $value('filter_id');
        $attribute = strtoupper($value('filter_parameter'));
        if ($paramId === '' && $attribute === '') {
            return null;
        }
        if ($paramId === '' || $attribute === '') {
            $problems[] = "Line {$line}: fill both filter_id and filter_parameter, or leave both empty.";

            return null;
        }
        if (ProfileAttribute::tryFrom($attribute) === null) {
            $allowed = implode(', ', array_column(ProfileAttribute::cases(), 'value'));
            $problems[] = "Line {$line}: filter_parameter \"{$value('filter_parameter')}\" must be one of {$allowed}.";

            return null;
        }

        $flags = [];
        foreach (['hide_if_no_match', 'show_button'] as $column) {
            $v = strtolower($value($column));
            if (! in_array($v, ['', 'yes', 'no'], true)) {
                $problems[] = "Line {$line}: {$column} must be yes or no.";
            }
            $flags[$column] = $v === 'yes';
        }

        return [
            'paramId' => $paramId,
            'attribute' => $attribute,
            'unmatched' => $flags['hide_if_no_match'] ? UnmatchedBehavior::HIDE->value : UnmatchedBehavior::NO_FILTER->value,
            'userSelectable' => $flags['show_button'],
            'buttonLabel' => $value('button_label'),
            'visiblePositions' => array_map('trim', explode('|', $value('button_positions'))),
        ];
    }

    /** @return array<string, list<int>> column name => indexes (a column may appear twice, e.g. kategori) */
    private function columns(array $header): array
    {
        $columns = [];
        foreach ($header as $i => $h) {
            $name = preg_replace('/[\s_]+/', '_', strtolower(trim((string) $h)));
            $name = self::ALIASES[$name] ?? $name;
            $columns[$name][] = $i;
        }

        if (! isset($columns['title'])) {
            throw new DashboardImportException('Missing column: title.');
        }
        if (! isset($columns['embed']) && ! isset($columns['link_looker'])) {
            throw new DashboardImportException('Missing column: embed (or link_looker).');
        }

        return $columns;
    }

    private function key(string $title): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($title)));
    }

    private function detectDelimiter(string $header): string
    {
        $counts = [',' => substr_count($header, ','), ';' => substr_count($header, ';'), "\t" => substr_count($header, "\t")];
        arsort($counts);

        return array_key_first($counts);
    }

    private function toCsv(array $rows): string
    {
        $out = fopen('php://temp', 'r+');
        // BOM so Excel opens the file as UTF-8
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::COLUMNS, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, $row, ',', '"', '');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }
}
