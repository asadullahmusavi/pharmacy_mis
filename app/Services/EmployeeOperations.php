<?php
namespace App\Services;

use App\Models\{PermissionRole,User};
use Illuminate\Support\Facades\{DB,Hash,Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule,ValidationException};

class EmployeeOperations
{
    public static function role(User $actor,array $input,?int $id=null): void
    {
        $actor->requirePermission('roles.manage');
        if (isset($input['name']) && is_string($input['name'])) $input['name']=trim($input['name']);
        $data=Validator::make($input,[
            'name'=>['required','string','max:80',Rule::unique('permission_roles')->ignore($id)],
            'base_profile'=>'required|in:cashier,pharmacist,accountant', 'is_active'=>'required|boolean',
            'permissions'=>'sometimes|array','permissions.*'=>['string','distinct',Rule::in(array_keys(Access::LABELS))],
            'actor_password'=>'required|string',
        ])->validate();
        DB::transaction(function() use($actor,$data,$id) {
            DB::table('document_settings')->where('id',1)->lockForUpdate()->first();
            $actor->refresh()->requirePermission('roles.manage');
            if (!Hash::check($data['actor_password'],$actor->password)) throw ValidationException::withMessages(['actor_password'=>'Your current password is incorrect.']);
            $role=$id?PermissionRole::lockForUpdate()->findOrFail($id):new PermissionRole();
            if ($id && $role->base_profile!==$data['base_profile'] && User::where('permission_role_id',$id)->exists()) Erp::reject('An assigned role cannot change its base profile. Create a separate role instead.');
            $permissions=array_values($data['permissions']??[]);
            if (array_diff($permissions,Access::defaults($data['base_profile']))) Erp::reject('Selected permissions exceed the base role. Administrative and clinical rights cannot be escalated.');
            // Do not silently advertise permissions whose dependencies are missing.
            foreach ($permissions as $p) foreach (Access::DEPENDENCIES[$p]??[] as $dependency) {
                if (!in_array($dependency,$permissions,true)) Erp::reject("$p requires $dependency. Include the prerequisite or remove the dependent permission.");
            }
            $role->name=trim($data['name']); $role->base_profile=$data['base_profile'];
            $role->permissions=$permissions; $role->is_active=(bool)$data['is_active']; $role->save();
            User::where('permission_role_id',$role->id)->update(['access_version'=>DB::raw('access_version + 1'),'remember_token'=>Str::random(60)]);
            Access::audit($actor,null,'role.saved',['role_id'=>$role->id,'name'=>$role->name,'base_profile'=>$role->base_profile,'permissions'=>$permissions,'active'=>$role->is_active]);
        },3);
    }
    public static function attendance(User $user,string $action): void
    {
        $user->requirePermission('attendance.self');
        if (!in_array($action,['in','out'],true)) Erp::reject('Choose clock in or clock out.');
        DB::transaction(function() use($user,$action) {
            $user=User::lockForUpdate()->findOrFail($user->id); $user->requirePermission('attendance.self');
            $open=DB::table('employee_attendance')->where('user_id',$user->id)->whereNull('clocked_out_at')->first();
            if ($action==='in') {
                if ($open || DB::table('employee_attendance')->where('user_id',$user->id)->where('work_date',today()->toDateString())->exists()) Erp::reject('A shift already exists for this day. Duplicate clock-ins are not allowed.');
                $id=DB::table('employee_attendance')->insertGetId(['user_id'=>$user->id,'work_date'=>today()->toDateString(),'clocked_in_at'=>now()]);
            } else {
                if (!$open) Erp::reject('There is no open shift to clock out.');
                if (now()->lt($open->clocked_in_at)) Erp::reject('The server clock is earlier than clock-in. Ask a manager to review it.');
                $id=$open->id; DB::table('employee_attendance')->where('id',$id)->update(['clocked_out_at'=>now()]);
            }
            Access::audit($user,$user->id,'attendance.'.$action,['attendance_id'=>$id]);
        },3);
    }
}
