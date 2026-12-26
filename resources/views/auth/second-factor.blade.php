@extends('layouts.workspace')
@section('title', 'Autenticador — Logigate WhatsApp Enterprise')
@section('content')
<section class="mx-auto max-w-lg rounded-2xl border border-slate-800 bg-slate-900 p-8">
    <h1 class="text-2xl font-semibold">{{ $secret ? 'Configurar o autenticador' : 'Confirmar o acesso' }}</h1>
    @if($secret)
        <p class="mt-4 text-slate-300">Adicione uma conta no seu autenticador, escolha a introdução manual de uma chave e use o tipo baseado no tempo. Guarde esta chave apenas no autenticador.</p>
        <p class="mt-5 break-all rounded bg-slate-950 p-4 font-mono" aria-label="Chave de configuração do autenticador">{{ $secret }}</p>
    @else
        <p class="mt-4 text-slate-300">Introduza o código actual do seu autenticador.</p>
    @endif
    <form method="post" action="{{ route('mfa.verify') }}" class="mt-6 space-y-4">@csrf
        <label class="block" for="code">Código de seis dígitos</label>
        <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required class="w-full rounded border border-slate-600 bg-slate-950 p-3">
        <button class="rounded bg-emerald-400 px-5 py-3 font-semibold text-slate-950" type="submit">Confirmar</button>
    </form>
    <p class="mt-6 text-sm text-slate-400">Se perdeu o autenticador, contacte o responsável da plataforma para recuperar o acesso após verificação da identidade.</p>
</section>
@endsection
