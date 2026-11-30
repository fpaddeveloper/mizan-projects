<?php

namespace App\Livewire\Campaigns;

use App\Campaigns\CampaignImages;
use App\Campaigns\Placeholders;
use App\Campaigns\RichText;
use App\Images\InvalidImage;
use App\Livewire\Concerns\PicksAudience;
use App\Models\Campaign;
use App\Models\Dashboard;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Create or edit a campaign: artwork, where it leads, who sees it and when. */
#[Title('Campaign')]
class Form extends Component
{
    use PicksAudience;
    use WithFileUploads;

    public ?int $campaignId = null;

    public string $title = '';

    public string $altText = '';

    public string $ctaLabel = '';

    public string $target = 'home';

    public ?int $dashboardId = null;

    // HTML from the rich text editor, for target "page"
    public string $body = '';

    // {name} => value for the page text, as rows the admin edits
    /** @var list<array{name: string, value: string}> */
    public array $values = [];

    // For target "link"
    public string $linkUrl = '';

    public string $bgColor = '#062550';

    public int $priority = 0;

    // Local time in push.timezone, from <input type="datetime-local">
    public string $startsAt = '';

    public string $endsAt = '';

    public bool $active = true;

    // The banner also runs above the login form, for everyone
    public bool $showOnLogin = false;

    public $banner = null;

    public $popup = null;

    public bool $removePopup = false;

    public ?string $currentBanner = null;

    public ?string $currentPopup = null;

    public function mount(?int $id = null): void
    {
        $tz = config('push.timezone');
        if ($id === null) {
            $start = now($tz)->addHour()->startOfHour();
            $this->startsAt = $start->format('Y-m-d\TH:i');
            $this->endsAt = $start->copy()->addDays(14)->format('Y-m-d\TH:i');

            return;
        }

        $campaign = Campaign::findOrFail($id);
        $this->campaignId = $campaign->id;
        $this->title = $campaign->title;
        $this->altText = $campaign->alt_text;
        $this->ctaLabel = $campaign->cta_label;
        $this->target = $campaign->target;
        $this->dashboardId = $campaign->target_id;
        $this->body = (string) $campaign->body;
        $this->values = collect($campaign->body_values ?? [])
            ->map(fn ($value, $name) => ['name' => (string) $name, 'value' => (string) $value])
            ->values()->all();
        $this->linkUrl = (string) $campaign->link_url;
        $this->bgColor = $campaign->bg_color;
        $this->priority = $campaign->priority;
        $this->startsAt = $campaign->starts_at->timezone($tz)->format('Y-m-d\TH:i');
        $this->endsAt = $campaign->ends_at->timezone($tz)->format('Y-m-d\TH:i');
        $this->active = $campaign->active;
        $this->showOnLogin = $campaign->show_on_login;
        $this->currentBanner = Campaign::imageUrl($campaign->banner_path);
        $this->currentPopup = Campaign::imageUrl($campaign->popup_path);
        $this->fillAudience($campaign->audienceOf());
    }

    public function addValue(): void
    {
        $this->values[] = ['name' => '', 'value' => ''];
    }

    public function removeValue(int $index): void
    {
        unset($this->values[$index]);
        $this->values = array_values($this->values);
    }

    /** Adds a row for every {name} in the text that has none yet. */
    public function pickUpValues(): void
    {
        $have = array_map(fn ($r) => strtolower(trim($r['name'])), $this->values);
        foreach (Placeholders::names($this->body) as $name) {
            if (! in_array($name, $have, true)) {
                $this->values[] = ['name' => $name, 'value' => ''];
            }
        }
    }

    public function save(CampaignImages $images)
    {
        $this->title = trim($this->title);
        $this->altText = trim($this->altText);
        $this->ctaLabel = trim($this->ctaLabel);
        $this->linkUrl = trim($this->linkUrl);
        $this->body = RichText::clean($this->body);
        $this->values = array_values(array_filter(
            array_map(fn ($r) => ['name' => trim(trim((string) $r['name']), '{}'), 'value' => trim((string) $r['value'])], $this->values),
            fn ($r) => $r['name'] !== '' || $r['value'] !== '',
        ));
        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'altText' => ['required', 'string', 'max:160'],
            'ctaLabel' => ['required', 'string', 'max:24'],
            'target' => ['required', Rule::in(array_keys(Campaign::TARGETS))],
            'body' => [Rule::requiredIf($this->target === 'page'), 'string', 'max:100000'],
            'linkUrl' => [Rule::requiredIf($this->target === 'link'), 'nullable', 'string', 'max:2048', 'url:http,https'],
            'dashboardId' => ['nullable', 'integer', Rule::exists('dashboards', 'id')],
            'bgColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'priority' => ['required', 'integer', 'between:0,100'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['required', 'date', 'after:startsAt'],
            'banner' => [$this->campaignId ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'popup' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'values' => ['array', 'max:50'],
            'values.*.name' => ['required', 'regex:/^[A-Za-z0-9_]{1,40}$/', 'distinct:ignore_case'],
            'values.*.value' => ['required', 'string', 'max:200'],
        ], [
            'banner.required' => 'Upload the 1080 × 450 banner.',
            'endsAt.after' => 'The end must be after the start.',
            'bgColor.regex' => 'Use a color like #062550.',
            'body.required' => 'Write what the page should say.',
            'linkUrl.required' => 'Enter the website address.',
            'linkUrl.url' => 'Use a full address starting with https://',
            'values.*.name.required' => 'Name this value.',
            'values.*.name.regex' => 'Letters, digits and _ only, like aset_total.',
            'values.*.name.distinct' => 'This name is already used.',
            'values.*.value.required' => 'Enter the value.',
        ]);
        if ($this->target === 'page') {
            $have = array_map(fn ($r) => strtolower($r['name']), $this->values);
            $missing = array_diff(Placeholders::names($this->body), $have);
            if ($missing) {
                $this->addError('values', 'Give '.implode(', ', array_map(fn ($n) => '{'.$n.'}', $missing)).' a value below, or take it out of the text.');

                return null;
            }
        }
        if ($this->audience->isEmpty()) {
            $this->addError('audience', 'Choose who should see this campaign.');

            return null;
        }

        $campaign = $this->campaignId ? Campaign::findOrFail($this->campaignId) : new Campaign;

        $stored = [];
        try {
            $bannerPath = $this->banner ? $stored[] = $images->store($this->banner, CampaignImages::BANNER) : $campaign->banner_path;
        } catch (InvalidImage $e) {
            $this->addError('banner', $e->getMessage());

            return null;
        }
        try {
            $popupPath = match (true) {
                (bool) $this->popup => $stored[] = $images->store($this->popup, CampaignImages::POPUP),
                $this->removePopup => null,
                default => $campaign->popup_path,
            };
        } catch (InvalidImage $e) {
            $images->delete(...$stored);
            $this->addError('popup', $e->getMessage());

            return null;
        }

        $tz = config('push.timezone');
        $oldBanner = $campaign->banner_path;
        $oldPopup = $campaign->popup_path;
        // A new popup should reach people who already closed the old one
        $version = ($campaign->version ?? 0) + ($campaign->exists && $popupPath === $oldPopup ? 0 : 1);

        $campaign->fill([
            'title' => $this->title,
            'alt_text' => $this->altText,
            'cta_label' => $this->ctaLabel,
            'target' => $this->target,
            'target_id' => $this->target === 'dashboard' ? $this->dashboardId : null,
            'body' => $this->target === 'page' ? $this->body : null,
            'body_values' => $this->target === 'page' && $this->values
                ? collect($this->values)->mapWithKeys(fn ($r) => [strtolower($r['name']) => $r['value']])->all()
                : null,
            'link_url' => $this->target === 'link' ? $this->linkUrl : null,
            'bg_color' => strtoupper($this->bgColor),
            'priority' => $this->priority,
            'starts_at' => Carbon::parse($this->startsAt, $tz)->utc(),
            'ends_at' => Carbon::parse($this->endsAt, $tz)->utc(),
            'active' => $this->active,
            'show_on_login' => $this->showOnLogin,
            'audience' => $this->audience->toArray(),
            'banner_path' => $bannerPath,
            'popup_path' => $popupPath,
            'version' => max(1, $version),
        ]);
        if (! $campaign->exists) {
            $campaign->created_by = auth()->id();
        }
        $campaign->save();

        $images->delete(
            $oldBanner !== $bannerPath ? $oldBanner : null,
            $oldPopup !== $popupPath ? $oldPopup : null,
        );

        session()->flash('success', "\"{$campaign->title}\" was saved.");

        return $this->redirectRoute('campaigns.index', navigate: true);
    }

    public function delete(CampaignImages $images)
    {
        $campaign = Campaign::findOrFail($this->campaignId);
        $campaign->delete();
        $images->delete($campaign->banner_path, $campaign->popup_path);
        session()->flash('success', "\"{$campaign->title}\" was deleted.");

        return $this->redirectRoute('campaigns.index', navigate: true);
    }

    public function render()
    {
        $preview = fn ($file, ?string $current) => $file && method_exists($file, 'isPreviewable') && $file->isPreviewable()
            ? $file->temporaryUrl()
            : $current;

        return view('livewire.campaigns.form', [
            ...$this->audienceOptions(),
            'dashboards' => Dashboard::where('active', true)->orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'category']),
            'targets' => Campaign::TARGETS,
            'bannerPreview' => $preview($this->banner, $this->currentBanner),
            'popupPreview' => $this->removePopup && ! $this->popup ? null : $preview($this->popup, $this->currentPopup),
            'reach' => $this->audience->query()->count(),
        ]);
    }
}
