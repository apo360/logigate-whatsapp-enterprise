<?php

namespace App\Application\Crm;

use App\Application\Inbox\ChannelAccess;
use App\Models\Contact;
use App\Models\ContactConsent;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

final class Consents
{
    public function record(User $actor, string $contact, int $channel, string $purpose, string $state, string $evidence): ContactConsent
    {
        abort_unless(app(TenantContext::class)->permits($actor, 'campaigns.manage'), 403);
        $c = app(ContactAccess::class)->get($actor, $contact);
        app(ChannelAccess::class)->assert($actor, $channel);
        abort_unless(in_array($purpose, ['marketing', 'utility'], true) && in_array($state, ['granted', 'revoked'], true) && preg_match('/^[A-Za-z0-9._:\-]{4,120}$/D', $evidence), 422);

        return DB::transaction(fn () => $this->append($c, $channel, $purpose, $state, $evidence, $actor->id));
    }

    public function append(Contact $contact, int $channel, string $purpose, string $state, string $evidence, ?int $actor = null): ContactConsent
    {
        Contact::whereKey($contact->id)->lockForUpdate()->firstOrFail();
        $version = (int) ContactConsent::where('contact_id', $contact->id)->where('channel_account_id', $channel)->where('purpose', $purpose)->max('version');

        return ContactConsent::create(['phone_hash' => $contact->phone_hash, 'contact_id' => $contact->id, 'channel_account_id' => $channel, 'purpose' => $purpose, 'state' => $state, 'version' => $version + 1, 'actor_id' => $actor, 'evidence_hash' => hash_hmac('sha256', $evidence, (string) config('app.key'))]);
    }

    public function latest(int $contact, int $channel, string $purpose): ?ContactConsent
    {
        return ContactConsent::where('contact_id', $contact)->where('channel_account_id', $channel)->where('purpose', $purpose)->orderByDesc('version')->first();
    }
}
