@extends('layouts.workspace')
@section('title', 'Utilizadores — Logigate WhatsApp Enterprise')
@section('content')
<h1 class="text-3xl font-semibold">Utilizadores e permissões</h1><a class="mt-3 inline-block text-emerald-300 underline" href="{{ route('channels.index') }}">Voltar aos canais</a>
@can('members.manage')
<form method="post" action="{{ route('members.assign') }}" class="mt-8 grid gap-4 rounded-xl border border-slate-700 bg-slate-900 p-6 sm:grid-cols-3">@csrf
<label>Identificador da conta Honga Yetu<input name="subject" inputmode="numeric" required class="mt-2 w-full rounded bg-slate-950 p-3"></label>
<label>Perfil<select name="role" class="mt-2 w-full rounded bg-slate-950 p-3"><option value="viewer">Consulta</option><option value="operator">Operador</option><option value="administrator">Administrador</option></select></label>
<button class="self-end rounded bg-emerald-400 p-3 font-semibold text-slate-950">Conceder acesso</button>
<p class="text-sm text-slate-300 sm:col-span-3">A conta tem de ter entrado nesta plataforma. O email não é usado para conceder acesso.</p></form>
@endcan
<div class="mt-8 space-y-4">@foreach($members as $member)
<article class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-700 p-6"><div><h2 class="font-semibold">{{ $member['name'] }}</h2><p class="mt-2 text-sm text-slate-300">Conta {{ $member['subject'] }} · {{ implode(', ', $member['roles']) }} · {{ $member['active'] ? 'Activo' : 'Revogado' }}</p></div>
@can('members.manage')@if(!$member['owner'] && $member['active'])<form method="post" action="{{ route('members.revoke', $member['id']) }}">@csrf<button class="text-amber-300 underline">Revogar acesso</button></form>@endif@endcan
</article>@endforeach</div>
@endsection
