<?php

namespace App\Livewire\Messaging;

use App\Application\Inbox\ChannelAccess;
use App\Application\Messaging\Templates;
use App\Models\ChannelAccount;
use App\Models\MessageTemplate;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class TemplateLibrary extends Component
{
    public string $search = '';

    public string $category = '';

    public string $language = '';

    public string $status = '';

    public string $channel = '';

    public string $name = '';

    public string $draftLanguage = 'pt_PT';

    public string $draftCategory = 'UTILITY';

    public string $body = '';

    public string $exampleText = '';

    public bool $creating = false;

    #[Locked]
    public ?string $selected = null;

    #[Locked]
    public ?string $cursor = null;

    public string $feedback = '';

    public function begin(): void
    {
        $this->manager();
        $this->creating = true;
        $this->selected = null;
        $this->feedback = '';
    }

    public function select(string $id): void
    {
        $this->visible()->where('public_id', $id)->firstOrFail();
        $this->selected = $id;
        $this->creating = false;
    }

    public function sync(): void
    {
        $this->manager();
        $channel = $this->authorizedChannel();
        $result = app(Templates::class)->sync($channel, $this->cursor);
        $this->cursor = $result['next_cursor'];
        $this->feedback = $result['templates'].' templates sincronizados em simulação.';
    }

    public function updatedChannel(): void
    {
        $this->cursor = null;
    }

    public function save(): void
    {
        $this->manager();
        $this->validate(['name' => 'required|string|max:128', 'body' => 'required|string|max:1024', 'exampleText' => 'string|max:5140']);
        $examples = $this->exampleText === '' ? [] : array_map('trim', explode('|', $this->exampleText));
        $operation = app(Templates::class)->create($this->authorizedChannel(), ['name' => $this->name, 'language' => $this->draftLanguage, 'category' => $this->draftCategory, 'body' => $this->body, 'examples' => $examples]);
        $this->feedback = match ($operation->state) {
            'accepted' => 'Submissão simulada registada. Sincronize para acompanhar o estado do template.', 'unknown' => 'Resultado incerto. A submissão não será repetida.', default => 'Submissão simulada rejeitada. Reveja os dados.'
        };
        $this->creating = false;
    }

    /** @return Builder<MessageTemplate> */
    private function visible(): Builder
    {
        $actor = $this->actor();
        $accounts = ChannelAccount::whereIn('id', app(ChannelAccess::class)->ids($actor))->select('business_account_id');

        return MessageTemplate::whereIn('business_account_id', $accounts);
    }

    private function authorizedChannel(): ChannelAccount
    {
        $c = ChannelAccount::where('public_id', $this->channel)->firstOrFail();
        app(ChannelAccess::class)->assert($this->actor(), $c->id);

        return $c;
    }

    private function actor(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User && session('tenant_id') === app(TenantContext::class)->id() && app(TenantContext::class)->permits($u, 'templates.view'), 403);

        return $u;
    }

    private function manager(): void
    {
        abort_unless(app(TenantContext::class)->permits($this->actor(), 'templates.manage'), 403);
    }

    public function render(): View
    {
        $this->validate(['search' => 'string|max:80', 'category' => 'in:,UTILITY,MARKETING,AUTHENTICATION', 'status' => 'in:,APPROVED,PENDING,REJECTED,PAUSED,DISABLED', 'language' => 'string|max:10']);
        $all = $this->visible()->orderBy('name')->limit(200)->get();
        $versions = TemplateVersion::whereIn('message_template_id', $all->pluck('id'))->get()->keyBy(fn ($v) => $v->message_template_id.':'.$v->revision);
        $filtered = $all->filter(function ($t) use ($versions): bool {
            $v = $versions->get($t->id.':'.$t->revision);

            return $v && ($this->search === '' || str_contains($t->name, $this->search)) && ($this->category === '' || $v->category === $this->category) && ($this->language === '' || $t->language === $this->language) && ($this->status === '' || $v->status === $this->status);
        });
        $selected = $this->selected ? $this->visible()->where('public_id', $this->selected)->firstOrFail() : null;
        $version = $selected ? $versions->get($selected->id.':'.$selected->revision) : null;

        return view('livewire.messaging.template-library', ['templates' => $filtered, 'versions' => $versions, 'total' => $all->count(), 'approved' => $all->filter(fn ($t) => $versions->get($t->id.':'.$t->revision)?->status === 'APPROVED')->count(), 'pending' => $all->filter(fn ($t) => $versions->get($t->id.':'.$t->revision)?->status === 'PENDING')->count(), 'rejected' => $all->filter(fn ($t) => $versions->get($t->id.':'.$t->revision)?->status === 'REJECTED')->count(), 'channels' => ChannelAccount::whereIn('id', app(ChannelAccess::class)->ids($this->actor()))->get(), 'selectedTemplate' => $selected, 'selectedVersion' => $version]);
    }
}
