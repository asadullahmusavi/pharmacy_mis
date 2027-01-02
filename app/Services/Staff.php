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
                'password_changed'=>! empty($data['password']),
            ]);
            Notices::put($user->id, 'access:'.$user->access_version, 'inventory.view', 'access',
                'Your account access was updated', 'A manager updated your account. Sign in again to use the current permissions.', '/');
            return $user;
        },3);
    }
}
