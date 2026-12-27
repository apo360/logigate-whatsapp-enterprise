@extends('layouts.workspace')
@section('title', 'Comunicação')
@section('content')
    <h1 class="text-2xl font-semibold">Comunicação</h1>
    <p class="mt-3 text-slate-300">O envio está desactivado. Apenas estão disponíveis registos de simulação.</p>
    <h2 class="mt-8 text-xl font-semibold">Templates</h2>
    <table class="mt-3 w-full text-left"><thead><tr><th>Nome</th><th>Idioma</th><th>Revisão</th><th>Estado</th></tr></thead><tbody>
    @forelse($templates as $template)
        <tr><td>{{ $template->name }}</td><td>{{ $template->language }}</td><td>{{ $template->revision }}</td><td>{{ $versions->get($template->id.':'.$template->revision)?->status }}</td></tr>
    @empty <tr><td colspan="4">Sem templates sincronizados.</td></tr> @endforelse
    </tbody></table>
    <h2 class="mt-8 text-xl font-semibold">Últimas 50 submissões</h2>
    <table class="mt-3 w-full text-left"><thead><tr><th>Referência</th><th>Tentativa</th><th>Submissão</th><th>Entrega</th></tr></thead><tbody>
    @forelse($messages as $message)
        <tr><td>{{ $message->public_id }}</td><td>{{ $message->attempt_number }}</td><td>{{ $message->state }}</td><td>{{ $message->delivery_state ?? 'Sem recibo' }}</td></tr>
    @empty <tr><td colspan="4">Sem submissões.</td></tr> @endforelse
    </tbody></table>
@endsection
