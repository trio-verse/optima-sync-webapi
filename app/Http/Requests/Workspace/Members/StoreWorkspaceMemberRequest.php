<?php

namespace App\Http\Requests\Workspace\Members;

use App\Models\OrganizationMember;
use App\Models\WorksapceModels\Workspace;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkspaceMemberRequest extends FormRequest
{
    private ?Workspace $workspace = null;

    protected function prepareForValidation(): void
    {
        $this->workspace = $this->route('workspace') instanceof (Workspace::class)
            ? $this->route('workspace')
            : Workspace::find($this->route('workspace'));
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('organization_members', 'user_id')
                    ->where('organization_id', $this->workspace?->getAttribute('organization_id')),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $organizationMemberId = OrganizationMember::query()
                        ->where('organization_id', $this->workspace?->getAttribute('organization_id'))
                        ->where('user_id', $value)
                        ->value('id');

                    if ($organizationMemberId !== null && $this->workspace?->workspaceMembers()
                        ->where('organization_member_id', $organizationMemberId)
                        ->exists()) {
                        $fail("The {$attribute} has already been added to this workspace.");
                    }
                },
            ],
        ];
    }
}
