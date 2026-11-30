<?php

namespace App\Dashboard;

use App\Imports\XlsxReader;
use App\Models\Dashboard;
use App\Models\DashboardCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The team's dashboard list workbook ("Parameter All Looker.xlsx", sheet "Link Dashboard") brought into the dashboards.
 *
 * Columns: No, Nama Looker, Link Looker, (check mark), parameter area, parameter branch, (note).
 * A row with a name but no link starts a category when a dashboard follows it; a row with neither ends the category,
 * so the dashboards after it have none. Rows with a link but no name, or a name with no link and no dashboard after
 * it, are skipped and listed. An editor link ("…/edit") is read as its share link.
 *
 * Categories take the spelling already in use ("CASA LOCK" is the existing "CASA Lock").
 * A dashboard is found by its Looker report id first, then by title, so renumbered titles update the same card.
 * Description, active and thumbnail of a known dashboard are kept, and so are the button settings of its area and
 * branch filters; only the parameter ids change. New dashboards get the usual setup: area from the profile, and a
 * Branch button for the Area Managers (their job titles as the employee data spells them, "Area Manager - Area 1" …). Dashboards not in the file are left alone.
 */
class LookerSheet
{
    public const SHEET = 'Link Dashboard';

    public function __construct(private DashboardService $service, private DashboardCsv $csv) {}

    /**
     * @return array{rows: list<array{line:int, title:string, category:?string, sortOrder:int, embedUrl:string, area:string, branch:string, id:?int, change:string}>, skipped: list<string>}
     */
    public function plan(string $path): array
    {
        $reader = XlsxReader::open($path);
        if (! in_array(self::SHEET, $reader->sheetNames(), true)) {
            throw new RuntimeException('The workbook has no sheet "'.self::SHEET.'".');
        }

        $lines = [];
        $header = true;
        foreach ($reader->rows(self::SHEET) as $line => $cells) {
            if ($header) {
                $header = false;

                continue;
            }
            $lines[] = [
                'line' => $line,
                'title' => preg_replace('/\s+/u', ' ', trim($cells[1] ?? '')),
                // An editor link ("…/edit") opens the same page as the share link
                'link' => preg_replace('#/edit/?$#', '', trim($cells[2] ?? '')),
                'area' => trim($cells[4] ?? ''),
                'branch' => trim($cells[5] ?? ''),
            ];
        }

        $rows = [];
        $skipped = [];
        $categories = [];
        $category = null;
        foreach ($lines as $i => $l) {
            if ($l['link'] === '') {
                if ($l['title'] === '') {
                    $category = null;
                } elseif (($lines[$i + 1]['link'] ?? '') !== '') {
                    $category = $l['title'];
                    $categories[$category] ??= count($categories) + 1;
                } else {
                    $skipped[] = "Line {$l['line']} “{$l['title']}”: no link.";
                }

                continue;
            }
            if ($l['title'] === '') {
                $skipped[] = "Line {$l['line']}: link without a name.";

                continue;
            }
            $rows[] = [
                'line' => $l['line'],
                'title' => $l['title'],
                'category' => $category,
                'sortOrder' => $category === null ? count($categories) + 1 : $categories[$category],
                'embedUrl' => $this->csv->embedFromLink($l['link']),
                'area' => $l['area'],
                'branch' => $l['branch'],
            ];
        }
        if ($rows === []) {
            throw new RuntimeException('The sheet has no dashboards.');
        }

        $known = Dashboard::with('filters')->orderBy('id')->get();
        $spellings = [];
        foreach ([...DashboardCategory::pluck('name'), ...$known->pluck('category')->filter()] as $name) {
            $spellings[self::key($name)] ??= $name;
        }
        $seen = [];
        foreach ($rows as &$row) {
            if ($row['category'] !== null) {
                $row['category'] = $spellings[self::key($row['category'])] ?? $row['category'];
            }
            $match = $known->first(fn (Dashboard $d) => ! isset($seen[$d->id]) && self::reportId($d->embed_url) === self::reportId($row['embedUrl']))
                ?? $known->first(fn (Dashboard $d) => ! isset($seen[$d->id]) && self::key($d->title) === self::key($row['title']));
            if ($match !== null) {
                $seen[$match->id] = true;
            }
            $row['id'] = $match?->id;
            $row['change'] = $match === null ? 'new' : ($this->same($match, $row) ? 'same' : 'changed');
        }
        unset($row);

        return ['rows' => $rows, 'skipped' => $skipped];
    }

    /** @return array{created:int, updated:int, same:int} */
    public function apply(array $plan, string $actor): array
    {
        return DB::transaction(function () use ($plan, $actor) {
            $count = ['created' => 0, 'updated' => 0, 'same' => 0];
            foreach ($plan['rows'] as $row) {
                if ($row['change'] === 'same') {
                    $count['same']++;

                    continue;
                }
                $known = $row['id'] ? Dashboard::with('filters')->find($row['id']) : null;
                $request = [
                    'title' => $row['title'],
                    'description' => $known?->description,
                    'category' => $row['category'],
                    'embedUrl' => $row['embedUrl'],
                    'sortOrder' => $row['sortOrder'],
                    'active' => $known?->active ?? true,
                    'filters' => $this->filters($row, $known),
                ];
                if ($known) {
                    $this->service->update($known->id, $request);
                    $count['updated']++;
                } else {
                    $this->service->create($actor, $request);
                    $count['created']++;
                }
            }

            return $count;
        });
    }

    /** Area and branch filters, keeping how the known dashboard had them set up. */
    private function filters(array $row, ?Dashboard $known): array
    {
        $filters = [];
        foreach ([ProfileAttribute::AREA->value => $row['area'], ProfileAttribute::BRANCH->value => $row['branch']] as $attribute => $paramId) {
            if ($paramId === '') {
                continue;
            }
            $old = $known?->filters->first(fn ($f) => $f->attribute?->value === $attribute);
            $branch = $attribute === ProfileAttribute::BRANCH->value;
            $filters[] = [
                'paramId' => $paramId,
                'attribute' => $attribute,
                'unmatched' => $old?->unmatched->value ?? UnmatchedBehavior::HIDE->value,
                'userSelectable' => $old?->user_selectable ?? $branch,
                'buttonLabel' => $old ? (string) $old->button_label : ($branch ? 'Branch' : ''),
                'visiblePositions' => $old ? $old->visiblePositions() : ($branch ? self::areaManagers() : []),
            ];
        }

        return $filters;
    }

    /** Job titles of the Area Managers, as users have them ("Area Manager - Area 1", …). */
    public static function areaManagers(): array
    {
        return User::query()
            ->where(fn ($q) => $q->where('job_title', 'Area Manager')->orWhere('job_title', 'like', 'Area Manager - %'))
            ->distinct()->orderBy('job_title')->pluck('job_title')->all();
    }

    private function same(Dashboard $d, array $row): bool
    {
        $params = fn (string $attribute) => (string) $d->filters->first(fn ($f) => $f->attribute?->value === $attribute)?->param_id;
        $others = $d->filters->filter(fn ($f) => ! in_array($f->attribute?->value, ['AREA', 'BRANCH'], true));

        return $d->title === $row['title']
            && $d->category === $row['category']
            && $d->sort_order === $row['sortOrder']
            && $d->embed_url === $row['embedUrl']
            && $params('AREA') === $row['area']
            && $params('BRANCH') === $row['branch']
            && $others->isEmpty();
    }

    /** The report's id in a Looker link ("…/reporting/<id>/page/…"); the whole link when it has none. */
    private static function reportId(string $url): string
    {
        return preg_match('#/reporting/([^/?]+)#', $url, $m) ? strtolower($m[1]) : $url;
    }

    private static function key(string $title): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($title)));
    }
}
