<?php

namespace App\Services\Workspace;

use App\Models\OrganizationMember;
use App\Models\WorksapceModels\Task;
use App\Models\WorksapceModels\Workspace;
use App\Models\WorksapceModels\WorkspaceMember;
use Illuminate\Support\Collection;

class WorkspaceMemberService
{
    public function getAllMembers(Workspace $workspace): Collection
    {
        // used pluck to get only the member models from the workspaceMembers relationship
        return $workspace->workspaceMembers()
            ->with('organizationMember.user')
            ->latest()
            ->get()
            ->map(fn (WorkspaceMember $workspaceMember) => $workspaceMember->organizationMember);
    }

    public function addMember(Workspace $workspace, int $userId): WorkspaceMember
    {
        $organizationMember = OrganizationMember::query()
            ->where('organization_id', $workspace->getAttribute('organization_id'))
            ->where('user_id', $userId)
            ->firstOrFail();

        return $workspace->workspaceMembers()->create([
            'organization_member_id' => $organizationMember->getKey(),
        ])->load('organizationMember.user');
        // after creating the workspace member, we load the member relationship to return the full member model
    }

    public function delete(Workspace $workspace, int $userId): void
    {
        $workspaceMember = WorkspaceMember::query()
            ->where('workspace_id', $workspace->getKey())
            ->whereHas('organizationMember', fn ($query) => $query->where('user_id', $userId))
            ->firstOrFail();

        Task::query()
            ->where('workspace_id', $workspace->getKey())
            ->where('organization_member_id', $workspaceMember->getAttribute('organization_member_id'))
            ->update(['organization_member_id' => null]);

        $workspaceMember->deleteOrFail();
    }
}
