@extends('layouts.workspace')
@section('title', 'WhatsApp — Logigate WhatsApp Enterprise')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-4"><div><p class="text-sm text-emerald-300">{{ $tenant->name }}</p><h1 class="mt-2 text-3xl font-semibold">Contas e números WhatsApp</h1></div>@can('members.view')<a class="rounded border border-slate-600 px-4 py-2" href="{{ route('members.index') }}">Utilizadores e permissões</a>@endcan</div>
<p class="mt-5 rounded border border-amber-800 bg-amber-950 p-4">O registo local não confirma uma ligação à Meta. Não há envios ou alterações de números na Meta neste passo.</p>
<div class="mt-8 grid gap-6 lg:grid-cols-2">
@can('channels.manage')
<section class="rounded-xl border border-slate-700 bg-slate-900 p-6"><h2 class="text-xl font-semibold">Registar conta WhatsApp Business</h2>
<form method="post" action="{{ route('accounts.store') }}" class="mt-5 space-y-4">@csrf
<label class="block">Nome<input name="name" maxlength="255" required class="mt-2 w-full rounded bg-slate-950 p-3"></label>
<label class="block">WABA ID<input name="external_id" inputmode="numeric" pattern="[0-9]{1,64}" required class="mt-2 w-full rounded bg-slate-950 p-3"></label>
<label class="block">Ambiente<select name="environment" class="mt-2 w-full rounded bg-slate-950 p-3"><option value="test">Teste</option><option value="production">Produção</option></select></label>
<button class="rounded bg-emerald-400 px-4 py-2 font-semibold text-slate-950">Guardar conta</button></form></section>
<section class="rounded-xl border border-slate-700 bg-slate-900 p-6"><h2 class="text-xl font-semibold">Registar número</h2>
<form method="post" action="{{ route('channels.store') }}" class="mt-5 space-y-4">@csrf
<label class="block">Conta<select name="account_id" required class="mt-2 w-full rounded bg-slate-950 p-3">@foreach($accounts as $account)<option value="{{ $account->public_id }}">{{ $account->name }} — {{ $account->environment === 'test' ? 'Teste' : 'Produção' }}</option>@endforeach</select></label>
<label class="block">Nome<input name="name" maxlength="255" required class="mt-2 w-full rounded bg-slate-950 p-3"></label>
<label class="block">Phone Number ID<input name="external_phone_id" inputmode="numeric" pattern="[0-9]{1,64}" required class="mt-2 w-full rounded bg-slate-950 p-3"></label>
<label class="block">Telefone internacional (opcional)<input name="phone_e164" type="tel" placeholder="+244…" class="mt-2 w-full rounded bg-slate-950 p-3"></label>
<button class="rounded bg-emerald-400 px-4 py-2 font-semibold text-slate-950">Guardar número</button></form></section>
@endcan
</div>
<h2 class="mt-10 text-2xl font-semibold">Números da empresa</h2>
<div class="mt-5 grid gap-5 lg:grid-cols-2">
@forelse($channels as $channel)
<article class="rounded-xl border border-slate-700 bg-slate-900 p-6"><h3 class="text-xl font-semibold">{{ $channel['name'] }}</h3><p class="mt-2 text-slate-300">{{ $channel['environment'] === 'test' ? 'Teste' : 'Produção' }} · {{ $channel['phone'] ?: 'Telefone não indicado' }} · ID {{ $channel['phone_number_id'] }}</p>
<p class="mt-3">{{ $channel['state'] === 'disabled' ? 'Desactivado localmente' : 'Configuração registada' }} · Credencial {{ ['missing'=>'não configurada', 'expired'=>'expirada', 'stored'=>'guardada (sem validação Meta)'][$channel['credential_status']] }}</p>
@can('credentials.manage')
<details class="mt-5"><summary class="cursor-pointer text-emerald-300">Guardar ou substituir credencial</summary><form method="post" action="{{ route('channels.credentials', $channel['id']) }}" class="mt-4 space-y-4">@csrf
<label class="block">Access token<input name="access_token" type="password" autocomplete="new-password" required class="mt-2 w-full rounded bg-slate-950 p-3"></label>
<label class="block">Expira em (UTC, opcional)<input name="expires_at" type="datetime-local" class="mt-2 w-full rounded bg-slate-950 p-3"></label><button class="rounded border border-emerald-700 px-4 py-2">Guardar cifrado</button></form></details>
@endcan
@can('channels.manage')@if($channel['state'] !== 'disabled')<form method="post" action="{{ route('channels.disable', $channel['id']) }}" class="mt-5">@csrf<button class="text-sm text-amber-300 underline">Desactivar localmente</button></form>@endif@endcan
</article>
@empty<p class="rounded border border-slate-700 p-6">Ainda não existem números nesta empresa.</p>@endforelse
</div>
@endsection
