@extends('layouts.workspace')
@section('title', 'Empresas — Logigate WhatsApp Enterprise')
@section('content')
<h1 class="text-3xl font-semibold">Escolher empresa</h1><p class="mt-3 text-slate-300">Cada empresa tem os seus canais e permissões.</p>
<div class="mt-8 grid gap-4 sm:grid-cols-2">
@forelse($tenants as $tenant)
    <form method="post" action="{{ route('tenants.select', $tenant->public_id) }}" class="rounded-xl border border-slate-700 bg-slate-900 p-6">@csrf
        <h2 class="text-xl font-semibold">{{ $tenant->name }}</h2><button type="submit" class="mt-5 rounded bg-emerald-400 px-4 py-2 font-semibold text-slate-950">Abrir empresa</button>
    </form>
@empty
    <p class="rounded border border-slate-700 p-6">A sua conta ainda não está associada a uma empresa. Solicite o acesso ao responsável da plataforma.</p>
@endforelse
</div>
@endsection
