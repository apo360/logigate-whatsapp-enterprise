<?php

namespace App\Http\Controllers\Messaging;

use App\Application\Inbox\ChannelAccess;
use App\Application\Messaging\SubmitMessage;
use App\Application\Messaging\Templates;
use App\Models\ChannelAccount;
use App\Models\MessageTemplate;
use App\Models\OutboundMessage;
use App\Models\TemplateVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class WorkspaceMessagingController
{
    public function index(): View
    {
        Gate::authorize('messages.view');
        Gate::authorize('templates.view');

        return view('messaging.index', ['messages' => OutboundMessage::whereIn('channel_account_id', app(ChannelAccess::class)->ids(auth()->user()))->latest('id')->limit(50)->get(), 'templates' => MessageTemplate::orderBy('name')->get(), 'versions' => TemplateVersion::get()->keyBy(fn (TemplateVersion $v): string => $v->message_template_id.':'.$v->revision), 'channels' => ChannelAccount::get()]);
    }

    public function submit(Request $request, SubmitMessage $submit): JsonResponse
    {
        Gate::authorize('messages.submit');
        $message = $submit->submit($request->user(), $request->all());

        return response()->json(['id' => $message->public_id, 'state' => $message->state, 'delivery_state' => $message->delivery_state], 202);
    }

    public function retry(Request $request, string $message, SubmitMessage $submit): JsonResponse
    {
        Gate::authorize('messages.submit');
        $record = $submit->retry($request->user(), OutboundMessage::where('public_id', $message)->firstOrFail());

        return response()->json(['id' => $record->public_id, 'state' => $record->state], 202);
    }

    public function sync(Request $request, string $channel, Templates $templates): JsonResponse
    {
        Gate::authorize('templates.manage');
        $data = $request->validate(['cursor' => ['nullable', 'string', 'max:1024']]);

        return response()->json($templates->sync(ChannelAccount::where('public_id', $channel)->firstOrFail(), $data['cursor'] ?? null));
    }

    public function create(Request $request, string $channel, Templates $templates): JsonResponse
    {
        Gate::authorize('templates.manage');
        $operation = $templates->create(ChannelAccount::where('public_id', $channel)->firstOrFail(), $request->all());

        return response()->json(['id' => $operation->id, 'state' => $operation->state], 202);
    }
}
