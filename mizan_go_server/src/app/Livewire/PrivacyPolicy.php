<?php

namespace App\Livewire;

use App\Campaigns\RichText;
use App\Legal\PrivacyPolicy as Policy;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The privacy policy the app and /privacy show, in English and Indonesian. */
#[Title('Privacy Policy')]
class PrivacyPolicy extends Component
{
    public string $bodyEn = '';

    public string $bodyId = '';

    public function mount(): void
    {
        $policy = Policy::get();
        $this->bodyEn = $policy['en'];
        $this->bodyId = $policy['id'];
    }

    public function save(): void
    {
        $this->bodyEn = RichText::clean($this->bodyEn);
        $this->bodyId = RichText::clean($this->bodyId);
        $this->validate([
            'bodyEn' => ['nullable', 'string', 'max:100000', 'required_without:bodyId'],
            'bodyId' => ['nullable', 'string', 'max:100000'],
        ], [
            'bodyEn.required_without' => 'Write the policy in at least one language.',
        ]);

        Policy::save($this->bodyEn, $this->bodyId, auth()->user());
        session()->flash('success', 'Privacy policy saved. The app and the web page show it now.');
        $this->redirectRoute('privacy-policy', navigate: true);
    }

    public function render()
    {
        return view('livewire.privacy-policy', ['policy' => Policy::get()]);
    }
}
