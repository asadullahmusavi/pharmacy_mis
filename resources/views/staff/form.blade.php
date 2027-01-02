@php
    $activeValue = (string) old('is_active', $staff ? (int) $staff->is_active : 1);
    $restrictions = old('denied_permissions', $staff?->denied_permissions ?? []);
    $restrictions = is_array($restrictions) ? $restrictions : [];
    $permissionProfiles = [];
    foreach ($permissions as $permissionKey => $permissionLabel) {
        $permissionProfiles[$permissionKey] = [];
        foreach (array_keys($roles) as $candidate) {
            if (in_array($permissionKey, App\Services\Access::defaults($candidate), true)) {
                $permissionProfiles[$permissionKey][] = $candidate;
            }
        }
    }
@endphp
<form action="{{ $staff ? '/staff/'.$staff->id : '/staff' }}" method="post" data-staff-form>
@csrf
<div class="fields form-grid-2">
    <label>Full name<input name="name" maxlength="100" value="{{ old('name', $staff?->name) }}" required></label>
    <label>Login email<input name="email" type="email" maxlength="150" value="{{ old('email', $staff?->email) }}" required autocomplete="off"></label>
    <label>Role<select name="profile" data-profile-select>
    @foreach($roles as $value => $label)
        <option value="{{ $value }}" @selected(old('profile', $staff?->profile() ?? 'cashier') === $value)>{{ $label }}</option>
    @endforeach
    </select></label>
    <label>Account status<select name="is_active">
        <option value="1" @selected($activeValue === '1')>Active</option>
        <option value="0" @selected($activeValue === '0')>Inactive</option>
    </select></label>
    <label>{{ $staff ? 'New password (optional)' : 'Initial password' }}<input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" @required(!$staff)></label>
    <label>Confirm new password<input name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" @required(!$staff)></label>
</div>
<div class="form-block ops-employee-fields"><h3>Employee record</h3><p class="helper">Administrative employment details; no payroll or personal medical data is collected here.</p><div class="fields form-grid-3">
<label>Employee code<input name="employee_code" maxlength="30" pattern="[A-Za-z0-9_-]+" value="{{ old('employee_code',$staff?->employee_code) }}" placeholder="EMP-001"></label>
<label>Department<input name="department" maxlength="80" value="{{ old('department',$staff?->department) }}"></label><label>Job title<input name="job_title" maxlength="80" value="{{ old('job_title',$staff?->job_title) }}"></label>
<label>Start date<input name="employment_started" type="date" value="{{ old('employment_started',$staff?->employment_started) }}"></label><label>Employment status<select name="employment_status">@foreach(['active'=>'Active employee','leave'=>'On leave','terminated'=>'Terminated — account must be inactive'] as $key=>$label)<option value="{{ $key }}" @selected(old('employment_status',$staff?->employment_status??'active')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Permission role template<select name="permission_role_id" data-role-template><option value="">Use built-in role permissions</option>@foreach(App\Models\PermissionRole::orderBy('name')->get() as $template)<option value="{{ $template->id }}" data-base="{{ $template->base_profile }}" @selected((string)old('permission_role_id',$staff?->permission_role_id)===(string)$template->id)>{{ $template->name }} · {{ $template->base_profile }}{{ $template->is_active?'':' · disabled' }}</option>@endforeach</select></label></div><p class="helper">The template must match the base role. Individual denied permissions take precedence.</p></div>
<details class="panel permissions-panel">
    <summary>Restrict individual permissions</summary>
    <p class="helper">Check a right to DENY it. Restrictions never grant rights outside the selected role. Managers retain recovery access.</p>
    <div class="permission-grid">
    @foreach($permissions as $key => $label)
        <label class="check" data-permission-row data-roles="{{ implode(',', $permissionProfiles[$key]) }}">
            <input type="checkbox" name="denied_permissions[]" value="{{ $key }}" @checked(in_array($key, $restrictions, true))>Deny: {{ $label }}
        </label>
    @endforeach
    </div>
</details>
<div class="form-block">
    <label>Your current manager password<input type="password" name="actor_password" required autocomplete="current-password"></label>
    <p class="helper">Required to authorize this change. Passwords are not retained in failed-form input.</p>
</div>
<div class="form-actions"><p>Recorded in the access audit log.</p><button>{{ $staff ? 'Save access changes' : 'Create staff account' }}</button></div>
</form>
