<?php

namespace App\Livewire;

use App\Models\RaceUpload;
use App\Race\RaceCsvImporter;
use App\Race\RaceImportException;
use App\Race\RaceImportMode;
use App\Race\RaceMetric;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Upload the Position and Acquisition CSVs that feed the sales race in the app. */
#[Title('Race Data')]
class RaceData extends Component
{
    use WithFileUploads;

    public $positionFile = null;

    public $acquisitionFile = null;

    /** Chosen RaceImportMode per metric. */
    public array $modes = ['position' => 'replace', 'acquisition' => 'replace'];

    /** Problems from the last failed upload, per metric. */
    public array $problems = [];

    // Not named "upload": that name is taken by Livewire's JavaScript file-upload API.
    public function importCsv(string $metric, RaceCsvImporter $importer): void
    {
        $metric = RaceMetric::from($metric);
        $field = $metric === RaceMetric::Position ? 'positionFile' : 'acquisitionFile';
        $this->problems[$metric->value] = [];

        $this->validate([
            $field => ['required', 'file', 'mimes:csv,txt', 'max:'.config('race.max_upload_kb')],
            "modes.{$metric->value}" => ['required', Rule::enum(RaceImportMode::class)],
        ], [], [$field => 'CSV file', "modes.{$metric->value}" => 'upload mode']);
        $mode = RaceImportMode::from($this->modes[$metric->value]);

        $file = $this->{$field};
        try {
            $upload = $importer->import($metric, $file->getRealPath(), $file->getClientOriginalName(), auth()->user(), $mode);
        } catch (RaceImportException $e) {
            $this->problems[$metric->value] = [$e->getMessage(), ...$e->problems];

            return;
        }

        $this->reset($field);
        session()->flash('success', sprintf(
            '%s (%s): %s rows imported (%s – %s), %s rows without a sales code or name skipped.',
            $metric->label(),
            strtolower($mode->label()),
            number_format($upload->rows_imported),
            $upload->first_date->format('M Y'),
            $upload->last_date->format('M Y'),
            number_format($upload->rows_skipped),
        ));
    }

    public function render()
    {
        $summary = [];
        foreach (RaceMetric::cases() as $metric) {
            $stats = DB::table('sales_volumes')->where('metric', $metric->value)
                ->selectRaw('COUNT(*) as rows_count, COUNT(DISTINCT marketing_name) as people, MIN(date) as first_date, MAX(date) as last_date')
                ->first();
            $summary[$metric->value] = $stats;
        }

        return view('livewire.race-data', [
            'metrics' => RaceMetric::cases(),
            'importModes' => RaceImportMode::cases(),
            'summary' => $summary,
            'uploads' => RaceUpload::with('uploader')->latest()->limit(10)->get(),
        ]);
    }
}
