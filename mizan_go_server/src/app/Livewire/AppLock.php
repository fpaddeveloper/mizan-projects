<?php

namespace App\Livewire;

use App\AppGate\AppGate;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Maintenance mode and required app versions for the mobile app. Times are entered in WIB. */
#[Title('App Lock')]
class AppLock extends Component
{
    public const TIMEZONE = 'Asia/Jakarta';

    private const VERSION = 'regex:/^\d+(\.\d+){0,2}$/';

    public bool $maintenance = false;

    public string $maintenanceMessage = '';

    /** WIB, from <input type="datetime-local"> */
    public string $endsAt = '';

    public bool $allowAdmins = true;

    public string $updateMessage = '';

    /** @var array<string, array{min_version: string, latest_version: string, store_url: string}> */
    public array $platforms = [];

    public function mount(AppGate $gate): void
    {
        $s = $gate->settings();
        $this->maintenance = $s['maintenance']['active'];
        $this->maintenanceMessage = (string) $s['maintenance']['message'];
        $this->endsAt = $s['maintenance']['ends_at'] ? Carbon::parse($s['maintenance']['ends_at'])->timezone(self::TIMEZONE)->format('Y-m-d\TH:i') : '';
        $this->allowAdmins = $s['maintenance']['allow_admins'];
        $this->updateMessage = (string) $s['update_message'];
        $this->platforms = collect($s['platforms'])->map(fn ($p) => array_map(fn ($v) => (string) $v, $p))->all();
    }

    public function save(AppGate $gate): void
    {
        $rules = [
            'maintenance' => ['boolean'],
            'maintenanceMessage' => ['nullable', 'string', 'max:300'],
            'endsAt' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'allowAdmins' => ['boolean'],
            'updateMessage' => ['nullable', 'string', 'max:300'],
        ];
        $names = [];
        foreach (AppGate::PLATFORMS as $key => $label) {
            $rules["platforms.$key.min_version"] = ['nullable', self::VERSION];
            $rules["platforms.$key.latest_version"] = ['nullable', self::VERSION];
            $rules["platforms.$key.store_url"] = ['nullable', 'url:https', 'max:500', "required_with:platforms.$key.min_version,platforms.$key.latest_version"];
            $names += ["platforms.$key.min_version" => "$label minimum version", "platforms.$key.latest_version" => "$label latest version", "platforms.$key.store_url" => "$label update link"];
        }
        $this->validate($rules, ['regex' => 'Use a version like 1.4 or 1.4.2.'], $names);

        foreach (AppGate::PLATFORMS as $key => $label) {
            $p = $this->platforms[$key];
            if ($p['min_version'] !== '' && $p['latest_version'] !== '' && version_compare($p['min_version'], $p['latest_version'], '>')) {
                $this->addError("platforms.$key.latest_version", "The latest version can't be older than the minimum.");

                return;
            }
        }

        $gate->save([
            'maintenance' => [
                'active' => $this->maintenance,
                'message' => trim($this->maintenanceMessage) ?: null,
                'ends_at' => $this->endsAt !== '' ? Carbon::createFromFormat('Y-m-d\TH:i', $this->endsAt, self::TIMEZONE)->utc()->toIso8601String() : null,
                'allow_admins' => $this->allowAdmins,
            ],
            'update_message' => trim($this->updateMessage) ?: null,
            'platforms' => collect($this->platforms)->map(fn ($p) => array_map(fn ($v) => trim($v) ?: null, $p))->all(),
        ], auth()->user());

        session()->flash('success', $this->maintenance ? 'Saved. The app is now in maintenance.' : 'Saved.');
    }

    public function render(AppGate $gate)
    {
        return view('livewire.app-lock', ['last' => $gate->lastChange(), 'labels' => AppGate::PLATFORMS]);
    }
}
