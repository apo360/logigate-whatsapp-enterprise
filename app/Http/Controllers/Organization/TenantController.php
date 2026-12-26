<?php

namespace App\Http\Controllers\Organization;

use App\Application\Identity\BrowserIdentity;
use App\Models\Membership;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TenantController
{
    public function index(Request $request): View
    {
        $ids = Membership::where('user_id', $request->user()->getAuthIdentifier())->where('is_active', true)->pluck('tenant_id');

        return view('workspace.tenants', ['tenants' => Tenant::whereIn('id', $ids)->where('is_active', true)->orderBy('name')->get()]);
    }

    public function select(Request $request, string $tenant, BrowserIdentity $identity): RedirectResponse
    {
        $organization = Tenant::where('public_id', $tenant)->where('is_active', true)->firstOrFail();
        abort_unless(Membership::where('tenant_id', $organization->id)->where('user_id', $request->user()->getAuthIdentifier())->where('is_active', true)->exists(), 403);
        $identity->rotate($request);
        $request->session()->put('tenant_id', $organization->id);

        return redirect()->route('channels.index');
    }
}
