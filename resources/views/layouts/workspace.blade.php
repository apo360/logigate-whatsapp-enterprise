<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Logigate WhatsApp Enterprise')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="border-b border-slate-800 px-6 py-5"><div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="font-semibold text-emerald-300">Logigate WhatsApp Enterprise</a>
        @auth
            <nav aria-label="Navegação principal" class="flex flex-wrap items-center gap-4 text-sm">
                <a href="{{ route('tenants.index') }}">Empresas</a>
                @if(session('tenant_id'))<a href="{{ route('channels.index') }}">WhatsApp</a><a href="{{ route('communication.index') }}">Comunicação</a>@endif
                <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded border border-slate-600 px-3 py-2">Sair</button></form>
            </nav>
        @endauth
    </div></header>
    <div class="mx-auto max-w-screen-2xl md:flex">
    @if(session('tenant_id'))<aside class="border-b border-slate-800 bg-slate-900 p-6 md:min-h-screen md:w-56 md:shrink-0 md:border-r"><nav aria-label="Operações" class="flex flex-wrap gap-5 text-sm md:flex-col">@can('conversations.view')<a href="{{ route('ops.inbox') }}">Caixa de entrada</a><a href="{{ route('ops.support') }}">Atendimento</a>@endcan @can('crm.view')<a href="{{ route('ops.crm') }}">Contactos e CRM</a>@endcan @can('campaigns.view')<a href="{{ route('ops.campaigns') }}">Campanhas</a>@endcan @can('automations.manage')<a href="{{ route('ops.automations') }}">Automações</a>@endcan</nav></aside>@endif
    <main class="mx-auto w-full min-w-0 max-w-7xl px-6 py-10">
        @if(session('status'))<p role="status" class="mb-6 rounded border border-emerald-800 bg-emerald-950 p-4">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert" class="mb-6 rounded border border-red-800 bg-red-950 p-4"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
    </div>
@livewireScripts
</body>
</html>
