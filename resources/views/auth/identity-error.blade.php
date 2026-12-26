@extends('layouts.workspace')
@section('content')
<section class="mx-auto max-w-lg rounded border border-slate-700 p-8"><h1 class="text-2xl font-semibold">Não foi possível continuar</h1><p role="alert" class="mt-4">{{ $message }}</p><a class="mt-6 inline-block text-emerald-300 underline" href="{{ route('login') }}">Voltar à entrada</a></section>
@endsection
