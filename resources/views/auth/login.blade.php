@extends('layouts.workspace')
@section('title', 'Entrar — Logigate WhatsApp Enterprise')
@section('content')
<section class="mx-auto max-w-lg rounded-2xl border border-slate-800 bg-slate-900 p-8">
    <h1 class="text-2xl font-semibold">Entrar pela conta Honga Yetu</h1>
    <p class="mt-4 leading-relaxed text-slate-300">Use a sua conta para aceder às empresas em que está autorizado. O acesso requer também o seu autenticador.</p>
    @if(config('central.enabled'))
        <a class="mt-6 inline-block rounded bg-emerald-400 px-5 py-3 font-semibold text-slate-950" href="{{ route('central.redirect') }}">Continuar com a Honga Yetu</a>
    @else
        <p role="status" class="mt-6 rounded border border-amber-800 bg-amber-950 p-4">A entrada pela conta aguarda a configuração desta aplicação.</p>
    @endif
</section>
@endsection
