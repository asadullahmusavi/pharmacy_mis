@extends('layout',['title'=>'Staff & permissions'])
@section('content')
<div class="quick-links">@if(auth()->user()->allows('roles.manage'))<a href="/roles">Role templates & permission matrix</a>@endif @if(auth()->user()->allows('attendance.self'))<a href="/attendance">Employee attendance</a>@endif <a href="/access-audit">Access audit log</a><a href="#new-staff">Create staff account</a><a href="#role-rules">Role rules</a></div>
<section><div class="section-heading"><div><h2>Employee directory & access</h2><p class="helper">Access changes require your password and invalidate that staff member's existing sessions. Accounts are deactivated, not deleted.</p></div><span class="tag neutral">{{ $users->total() }} accounts</span></div>
<form method="get" class="toolbar"><input class="search" name="q" value="{{ request('q') }}" placeholder="Search name or email" aria-label="Search staff"><button>Search</button></form>
<div class="table"><table><thead><tr><th>Name / email</th><th>Role</th><th>Status</th><th>Restrictions</th><th>Action</th></tr></thead><tbody>
@foreach($users as $staff)
<tr><td><b>{{ $staff->name }}</b><small>{{ $staff->email }}</small><small>{{ $staff->employee_code }}{{ $staff->job_title?' · '.$staff->job_title:'' }}{{ $staff->department?' · '.$staff->department:'' }}</small></td><td>{{ $roles[$staff->profile()] ?? 'Unknown — denied' }}@if($staff->permissionRole)<small>{{ $staff->permissionRole->name }}</small>@endif</td><td><span class="tag {{ $staff->is_active?'':'bad' }}">{{ $staff->is_active?'Active':'Inactive' }}</span></td><td>{{ count($staff->denied_permissions ?? []) }} restricted rights</td><td>@if($staff->id===auth()->id())<small>Your account</small>@else<a class="btn secondary" href="/staff/{{ $staff->id }}">Edit access</a>@endif</td></tr>
@endforeach
</tbody></table></div>@include('pages',['list'=>$users])</section>
<section id="new-staff"><h2>Create staff account</h2><p class="helper">Choose a role, then optionally remove specific permissions. Never share passwords in public messages.</p>@include('staff.form',['staff'=>null])</section>
<details class="panel" id="role-rules"><summary>Role rules and effective permissions</summary><p>Restrictions only remove rights from the chosen role. Dependent actions are also denied when their prerequisite is removed. Managers retain recovery access.</p><div class="table"><table><thead><tr><th>Permission</th>@foreach($roles as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
@foreach($permissions as $permission=>$label)<tr><td>{{ $label }}</td>@foreach($roles as $role=>$label)<td>{{ in_array($permission,App\Services\Access::defaults($role),true)?'Allowed':'—' }}</td>@endforeach</tr>@endforeach
</tbody></table></div></details>
@endsection
