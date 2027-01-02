<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Staff
{
    public static function save(User $actor, array $input, ?int $id = null): User
    {
        $actor->requirePermission('users.manage');
        if ($id === (int) $actor->id) {
            throw ValidationException::withMessages(['user'=>'Use another manager to change your own role or access.']);
        }
        $data = Validator::make($input, [
            'name'=>'required|string|max:100', 'email'=>['required','email','max:150',Rule::unique('users')->ignore($id)],
            'profile'=>['required', Rule::in(array_keys(Access::ROLES))], 'is_active'=>'required|boolean',
            'denied_permissions'=>'array', 'denied_permissions.*'=>['string','distinct',Rule::in(array_keys(Access::LABELS))],
            'password'=>[$id ? 'nullable' : 'required','string','min:12','max:72','confirmed'],
            'actor_password'=>'required|string',
            'permission_role_id'=>'nullable|integer|exists:permission_roles,id',
            'employee_code'=>['nullable','string','max:30','regex:/^[A-Za-z0-9_-]+$/',Rule::unique('users')->ignore($id)],
            'department'=>'nullable|string|max:80','job_title'=>'nullable|string|max:80',
            'employment_started'=>'nullable|date_format:Y-m-d','employment_status'=>'sometimes|required|in:active,leave,terminated',
        ])->validate();
        if (! Hash::check($data['actor_password'], $actor->password)) {
            throw ValidationException::withMessages(['actor_password'=>'Your current password is incorrect.']);
        }
        return DB::transaction(function () use ($actor, $data, $id) {
            // Serialize administrative changes so two managers cannot remove each other concurrently.
            DB::table('document_settings')->where('id',1)->lockForUpdate()->first();
            $actor->refresh()->requirePermission('users.manage');
            if (! Hash::check($data['actor_password'], $actor->password)) abort(403);
            $user = $id ? User::lockForUpdate()->findOrFail($id) : new User();
            $old = $id ? ['profile'=>$user->profile(),'active'=>$user->is_active,'denied'=>$user->denied_permissions ?? []] : null;
            $denied = array_values(array_intersect($data['denied_permissions'] ?? [], Access::defaults($data['profile'])));
            if ($data['profile'] === 'manager' && $denied) {
                throw ValidationException::withMessages(['denied_permissions'=>'Managers keep the full recovery permission set. Use another profile to restrict access.']);
            }
            if ($user->manager() && (! $data['is_active'] || $data['profile'] !== 'manager')) {
                $managers = User::where('is_active',true)->get()->filter(fn ($u)=>$u->manager());
                if ($managers->count() <= 1) throw ValidationException::withMessages(['profile'=>'Keep at least one active manager.']);
            }
            $roleId=array_key_exists('permission_role_id',$data)?$data['permission_role_id']:($id?$user->permission_role_id:null);
            if ($roleId) {
                $template=\App\Models\PermissionRole::lockForUpdate()->findOrFail($roleId);
                if (!$template->is_active || $template->base_profile!==$data['profile'] || $data['profile']==='manager') Erp::reject('Choose an active permission template with the same base role. Managers cannot use restricted templates.');
            }
            if (($data['employment_status']??$user->employment_status??'active')==='terminated' && $data['is_active']) Erp::reject('A terminated employee must have an inactive account.');
            $user->permission_role_id=$roleId;
            foreach (['employee_code','department','job_title','employment_started'] as $field) {
                if (array_key_exists($field,$data)) $user->$field=$data[$field] ?: null;
            }
            if (isset($data['employment_status'])) $user->employment_status=$data['employment_status'];
            $user->name = $data['name'];
            $user->email = mb_strtolower(trim($data['email']));
            $user->role = $data['profile'] === 'manager' ? 'manager' : 'cashier';
            $user->access_profile = $data['profile'];
            $user->is_active = (bool) $data['is_active'];
            $user->denied_permissions = $denied;
            if (! empty($data['password'])) $user->password = $data['password'];
            $user->access_version = $id ? $user->access_version + 1 : 1;
            $user->remember_token = Str::random(60);
            $user->save();
            Access::audit($actor, $user->id, $id ? 'staff.updated' : 'staff.created', [
                'before'=>$old, 'after'=>['profile'=>$user->profile(),'active'=>$user->is_active,'denied'=>$denied],
                'permission_role_id'=>$roleId,'employee_code'=>$user->employee_code,'employment_status'=>$user->employment_status,
                'password_changed'=>! empty($data['password']),
            ]);
            Notices::put($user->id, 'access:'.$user->access_version, 'inventory.view', 'access',
                'Your account access was updated', 'A manager updated your account. Sign in again to use the current permissions.', '/');
            return $user;
        },3);
    }
}
