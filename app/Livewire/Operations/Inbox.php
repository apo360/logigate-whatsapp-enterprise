<?php

namespace App\Livewire\Operations;

use App\Application\Inbox\ChannelAccess;
use App\Application\Inbox\Replies;
use App\Models\Contact;
use App\Models\ConversationMessage;
use App\Models\ConversationReply;
use App\Models\MessageAttachment;
use App\Models\QuickReply;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Inbox extends Component
{
    #[Locked]
    public ?string $selected = null;

    public string $search = '';

    public string $draft = '';

    public string $note = '';

    #[Locked]
    public string $requestKey = '';

    #[Locked]
    public int $historyLimit = 50;

    public function mount(): void
    {
        $this->requestKey = (string) Str::uuid();
    }

    public function select(string $id): void
    {
        $actor = $this->actor();
        app(ChannelAccess::class)->conversation($actor, $id);
        $this->selected = $id;
        $this->draft = '';
        $this->note = '';
        $this->historyLimit = 50;
        $this->requestKey = (string) Str::uuid();
    }

    public function older(): void
    {
        $this->historyLimit = min(200, $this->historyLimit + 50);
    }

    public function reply(): void
    {
        $actor = $this->actor();
        abort_unless($this->selected !== null, 422);
        $this->validate(['draft' => 'required|string|max:4096']);
        app(Replies::class)->queue($actor, $this->selected, $this->draft, $this->requestKey);
        $this->draft = '';
        $this->requestKey = (string) Str::uuid();
        session()->flash('status', 'Resposta preparada para simulação.');
    }

    public function addNote(): void
    {
        $actor = $this->actor();
        abort_unless($this->selected !== null, 422);
        $this->validate(['note' => 'required|string|max:4096']);
        app(Replies::class)->note($actor, $this->selected, $this->note);
        $this->note = '';
    }

    public function useQuickReply(string $id): void
    {
        abort_unless(app(TenantContext::class)->permits($this->actor(), 'conversations.reply'), 403);
        $this->draft = QuickReply::where('public_id', $id)->firstOrFail()->body;
    }

    public function render(): View
    {
        $actor = $this->actor();
        abort_if(mb_strlen($this->search) > 80, 422);
        $access = app(ChannelAccess::class);
        $all = $access->query($actor)->orderByDesc('updated_at')->limit(200)->get();
        $contacts = Contact::whereIn('id', $all->pluck('contact_id'))->get()->keyBy('id');
        $conversations = $all->filter(fn ($c) => $this->search === '' || mb_stripos($contacts->get($c->contact_id)->name, $this->search) !== false || str_contains($contacts->get($c->contact_id)->phone, $this->search));
        $selected = $this->selected ? $access->conversation($actor, $this->selected) : null;
        $messages = $selected ? ConversationMessage::where('conversation_id', $selected->id)->latest('id')->limit($this->historyLimit)->get()->reverse() : collect();
        $attachments = MessageAttachment::whereIn('conversation_message_id', $messages->pluck('id'))->get()->groupBy('conversation_message_id');

        return view('livewire.operations.inbox', ['conversations' => $conversations, 'contacts' => $contacts, 'conversation' => $selected, 'selectedContact' => $selected ? Contact::findOrFail($selected->contact_id) : null, 'messages' => $messages, 'attachments' => $attachments, 'replies' => $selected ? ConversationReply::where('conversation_id', $selected->id)->latest('id')->limit(10)->get() : collect(), 'quickReplies' => QuickReply::orderBy('name')->get()]);
    }

    private function actor(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User && session('tenant_id') === app(TenantContext::class)->id() && app(TenantContext::class)->permits($u, 'conversations.view'), 403);

        return $u;
    }
}
