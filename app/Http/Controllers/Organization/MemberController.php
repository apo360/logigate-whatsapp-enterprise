<?php

namespace App\Http\Controllers\Organization;

use App\Application\Organization\ManageMembers;
use App\Models\Membership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class MemberController
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('members.view');
        $members = Membership::where('tenant_id', app(TenantContext::class)->id())->get()->map(function (Membership $membership): array {
            $user = User::findOrFail($membership->user_id);
            $user->unsetRelation('roles');

            return ['id' => $membership->id, 'name' => $user->name, 'subject' => $user->subject, 'active' => $membership->is_active, 'owner' => $membership->is_owner, 'roles' => $user->getRoleNames()->all()];
        });

        return $request->expectsJson() ? response()->json(['data' => $members]) : view('workspace.members', compact('members'));
    }

    public function assign(Request $request, ManageMembers $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('members.manage');
        $data = $request->validate(['subject' => ['required', 'string', 'regex:/^[1-9][0-9]{0,19}$/D'], 'role' => ['required', Rule::in(['administrator', 'operator', 'viewer'])]]);
        $membership = $service->assign($request->user(), $data['subject'], $data['role']);

        return $request->expectsJson() ? response()->json(['id' => $membership->id], 201) : redirect()->route('members.index')->with('status', 'Acesso à empresa actualizado.');
    }

    public function revoke(Request $request, int $membership, ManageMembers $service): JsonResponse|RedirectResponse
    {
        $service->revoke($request->user(), $membership);

        return $request->expectsJson() ? response()->json(['status' => 'revoked']) : redirect()->route('members.index')->with('status', 'Acesso revogado nesta empresa.');
    }
}
