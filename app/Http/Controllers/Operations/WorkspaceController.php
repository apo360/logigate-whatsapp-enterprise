<?php

namespace App\Http\Controllers\Operations;

use App\Application\Automation\Flows;
use App\Application\Campaigns\Campaigns;
use App\Application\Crm\Consents;
use App\Application\Crm\ContactAccess;
use App\Application\Crm\Crm;
use App\Application\Inbox\ChannelAccess;
use App\Application\Inbox\Media;
use App\Application\Support\ServiceDesk;
use App\Models\AutomationFlow;
use App\Models\AutomationRun;
use App\Models\Campaign;
use App\Models\ChannelAccount;
use App\Models\ContactSegment;
use App\Models\Conversation;
use App\Models\CrmActivity;
use App\Models\CrmCompany;
use App\Models\CrmLead;
use App\Models\CrmOpportunity;
use App\Models\CrmPipeline;
use App\Models\CrmStage;
use App\Models\Department;
use App\Models\DepartmentMember;
use App\Models\Membership;
use App\Models\MessageTemplate;
use App\Models\QuickReply;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class WorkspaceController
{
    public function inbox(): View
    {
        Gate::authorize('conversations.view');

        return view('operations.inbox');
    }

    public function support(Request $r): View
    {
        Gate::authorize('conversations.view');
        $ids = app(ChannelAccess::class)->query($r->user())->select('id');

        return view('operations.support', ['conversations' => Conversation::whereIn('id', $ids)->where('state', '!=', 'closed')->orderByDesc('priority')->orderBy('created_at')->limit(100)->get(), 'departments' => Department::get(), 'members' => DepartmentMember::where('user_id', $r->user()->id)->get(), 'channels' => ChannelAccount::whereIn('id', app(ChannelAccess::class)->ids($r->user()))->get(), 'users' => User::whereIn('id', Membership::where('tenant_id', app(TenantContext::class)->id())->where('is_active', true)->select('user_id'))->get()]);
    }

    public function department(Request $r, ServiceDesk $s): JsonResponse|RedirectResponse
    {
        $d = $s->department($r->user(), $r->all());

        return $this->done($r, ['id' => $d->public_id]);
    }

    public function operator(Request $r, ServiceDesk $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['department_id' => 'required|integer', 'user_id' => 'required|integer', 'channels' => 'required|array', 'channels.*' => 'integer', 'capacity' => 'required|integer|min:1|max:100']);
        $m = $s->operator($r->user(), Department::findOrFail($d['department_id']), User::findOrFail($d['user_id']), array_map('intval', $d['channels']), (int) $d['capacity']);

        return $this->done($r, ['id' => $m->id]);
    }

    public function availability(Request $r, int $member, ServiceDesk $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['available' => 'required|boolean']);
        $s->availability($r->user(), $member, (bool) $d['available']);

        return $this->done($r);
    }

    public function move(Request $r, string $conversation, ServiceDesk $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['version' => 'required|integer|min:1', 'action' => 'required|in:assign,transfer,queue,close,wait,reopen,priority', 'department_id' => 'nullable|integer', 'user_id' => 'nullable|integer', 'priority' => 'nullable|integer|min:0|max:3']);
        $c = $s->move($r->user(), $conversation, (int) $d['version'], $d['action'], isset($d['department_id']) ? (int) $d['department_id'] : null, isset($d['user_id']) ? (int) $d['user_id'] : null, (int) ($d['priority'] ?? 0));

        return $this->done($r, ['id' => $c->public_id, 'version' => $c->version]);
    }

    public function distribute(Request $r, int $department, ServiceDesk $s): JsonResponse|RedirectResponse
    {
        return $this->done($r, ['assigned' => $s->distribute($r->user(), Department::findOrFail($department))]);
    }

    public function escalate(Request $r, ServiceDesk $s): JsonResponse|RedirectResponse
    {
        return $this->done($r, ['escalated' => $s->escalate($r->user())]);
    }

    public function crm(Request $r): View
    {
        Gate::authorize('crm.view');
        $q = app(ContactAccess::class)->query($r->user());
        $contacts = $q->orderByDesc('id')->limit(100)->get();
        $ids = app(ContactAccess::class)->query($r->user())->select('id');

        return view('operations.crm', ['contacts' => $contacts, 'pipelines' => CrmPipeline::get(), 'stages' => CrmStage::orderBy('position')->get(), 'opportunities' => CrmOpportunity::whereIn('contact_id', $ids)->latest('id')->limit(100)->get(), 'leads' => CrmLead::whereIn('contact_id', $ids)->latest('id')->limit(100)->get(), 'activities' => CrmActivity::whereIn('contact_id', $ids)->orderBy('due_at')->limit(100)->get(), 'companies' => CrmCompany::get(), 'segments' => ContactSegment::get()]);
    }

    public function contact(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        $data = ['tags' => [], ...$r->all()];
        if ($r->has('tag_list')) {
            $r->validate(['tag_list' => 'nullable|string|max:659']);
            $data['tags'] = array_values(array_filter(array_map('trim', explode(',', $r->input('tag_list') ?? '')), fn ($tag) => $tag !== ''));
        }
        $c = $s->contact($r->user(), $data, $r->input('id'));

        return $this->done($r, ['id' => $c->public_id]);
    }

    public function lead(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['contact' => 'required|ulid', 'title' => 'required|string|max:150']);

        return $this->done($r, ['id' => $s->lead($r->user(), $d['contact'], $d['title'])->public_id]);
    }

    public function leadState(Request $r, string $lead, Crm $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['state' => 'required|in:open,qualified,lost']);
        $s->leadState($r->user(), $lead, $d['state']);

        return $this->done($r);
    }

    public function company(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'reference' => 'nullable|string|max:100']);

        return $this->done($r, ['id' => $s->company($r->user(), $d['name'], $d['reference'] ?? null)->public_id]);
    }

    public function linkCompany(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['contact' => 'required|ulid', 'company' => 'required|ulid']);
        $s->linkCompany($r->user(), $d['contact'], $d['company']);

        return $this->done($r);
    }

    public function pipeline(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['name' => 'required|string|max:100']);
        $stages = $r->input('stages', [['name' => 'Qualificação', 'probability' => 20], ['name' => 'Proposta', 'probability' => 60], ['name' => 'Decisão', 'probability' => 90]]);

        return $this->done($r, ['id' => $s->pipeline($r->user(), $d['name'], $stages)->public_id]);
    }

    public function opportunity(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        return $this->done($r, ['id' => $s->opportunity($r->user(), $r->all())->public_id]);
    }

    public function stage(Request $r, string $opportunity, Crm $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['stage' => 'required|ulid', 'version' => 'required|integer', 'state' => 'nullable|in:open,won,lost']);
        $o = $s->move($r->user(), $opportunity, $d['stage'], (int) $d['version'], $d['state'] ?? 'open');

        return $this->done($r, ['version' => $o->version]);
    }

    public function activity(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        return $this->done($r, ['id' => $s->activity($r->user(), ['assigned_user_id' => $r->user()->id, ...$r->all()])->public_id]);
    }

    public function complete(Request $r, string $activity, Crm $s): JsonResponse|RedirectResponse
    {
        $s->complete($r->user(), $activity);

        return $this->done($r);
    }

    public function consent(Request $r): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['contact' => 'required|ulid', 'channel_id' => 'required|integer', 'purpose' => 'required|in:marketing,utility', 'state' => 'required|in:granted,revoked', 'evidence' => 'required|string|max:120']);
        $c = app(Consents::class)->record($r->user(), $d['contact'], (int) $d['channel_id'], $d['purpose'], $d['state'], $d['evidence']);

        return $this->done($r, ['version' => $c->version]);
    }

    public function campaigns(Request $r): View
    {
        Gate::authorize('campaigns.view');

        return view('operations.campaigns', ['campaigns' => Campaign::whereIn('channel_account_id', app(ChannelAccess::class)->ids($r->user()))->latest('id')->get(), 'segments' => ContactSegment::get(), 'channels' => ChannelAccount::whereIn('id', app(ChannelAccess::class)->ids($r->user()))->get(), 'templates' => MessageTemplate::get()]);
    }

    public function segment(Request $r, Crm $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'tag' => 'nullable|string|max:32']);

        return $this->done($r, ['id' => $s->segment($r->user(), $d['name'], array_filter(['tag' => $d['tag'] ?? null, 'suppressed' => false], fn ($v) => $v !== null))->public_id]);
    }

    public function campaign(Request $r, Campaigns $s): JsonResponse|RedirectResponse
    {
        $data = ['parameters' => [], 'excluded_contacts' => [], ...$r->all()];

        return $this->done($r, ['id' => $s->create($r->user(), $data)->public_id]);
    }

    public function campaignReview(Request $r, string $campaign, Campaigns $s): View
    {
        $c = Campaign::where('public_id', $campaign)->firstOrFail();

        return view('operations.campaign-review', ['campaign' => $c, 'preview' => $s->preview($r->user(), $c)]);
    }

    public function approve(Request $r, string $campaign, Campaigns $s): JsonResponse|RedirectResponse
    {
        return $this->done($r, ['id' => $s->approve($r->user(), $campaign, $r->input('preview_hash'))->public_id]);
    }

    public function campaignState(Request $r, string $campaign, Campaigns $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['state' => 'required|in:paused,approved,cancelled']);
        $s->state($r->user(), $campaign, $d['state']);

        return $this->done($r);
    }

    public function automations(): View
    {
        Gate::authorize('automations.manage');

        return view('operations.automations', ['flows' => AutomationFlow::latest('id')->get(), 'runs' => AutomationRun::latest('id')->limit(50)->get(), 'contacts' => app(ContactAccess::class)->query(auth()->user())->limit(100)->get(), 'conversations' => app(ChannelAccess::class)->query(auth()->user())->limit(100)->get()]);
    }

    public function flow(Request $r, Flows $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'trigger' => 'required|string']);
        $definition = $r->input('definition');
        if (! is_array($definition)) {
            $step = $r->validate(['action' => 'required|in:tag,note,reply,activity,wait', 'value' => 'required|string|max:4096']);
            $definition = ['conditions' => [], 'steps' => [['type' => $step['action'], match ($step['action']) {
                'tag' => 'value','wait' => 'seconds',default => 'text'
            } => $step['action'] === 'wait' ? (int) $step['value'] : $step['value']]]];
        }

        return $this->done($r, ['id' => $s->create($r->user(), $d['name'], $d['trigger'], $definition)->public_id]);
    }

    public function flowState(Request $r, string $flow, Flows $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['state' => 'required|in:active,paused']);
        $s->state($r->user(), $flow, $d['state']);

        return $this->done($r);
    }

    public function startFlow(Request $r, string $flow, Flows $s): JsonResponse|RedirectResponse
    {
        $d = $r->validate(['contact' => 'required|ulid', 'conversation' => 'nullable|ulid', 'scheduled_at' => 'nullable|date']);

        return $this->done($r, ['id' => $s->start($r->user(), $flow, $d['contact'], $d['conversation'] ?? null, (string) Str::uuid(), $d['scheduled_at'] ?? null)->public_id]);
    }

    public function quickReply(Request $r): JsonResponse|RedirectResponse
    {
        Gate::authorize('conversations.manage');
        $d = $r->validate(['name' => 'required|string|max:100', 'body' => 'required|string|max:4096']);

        return $this->done($r, ['id' => QuickReply::create($d)->public_id]);
    }

    public function attachment(Request $r, string $attachment): Response
    {
        $a = app(Media::class)->load($r->user(), $attachment);
        $bytes = base64_decode($a->content, true);
        abort_unless(is_string($bytes), 422);

        return response($bytes)->header('Content-Type', $a->mime)->header('Content-Disposition', 'attachment; filename="ficheiro.bin"')->header('X-Content-Type-Options', 'nosniff')->header('Content-Security-Policy', 'sandbox')->header('Cache-Control', 'no-store, private');
    }

    /** @param array<string,mixed> $data */
    private function done(Request $r, array $data = []): JsonResponse|RedirectResponse
    {
        return $r->expectsJson() ? response()->json(['status' => 'ok', ...$data]) : back()->with('status', 'Alteração gravada.');
    }
}
