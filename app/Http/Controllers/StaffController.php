<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Access;
use App\Services\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffController
{
    public function index(Request $request)
    {
        $request->user()->requirePermission('users.manage');
        $request->validate(['q'=>'nullable|string|max:100']);
        $users = User::with('permissionRole')->when($request->filled('q'), fn($q)=>$q->where(function($q) use($request) {
            $q->where('name','like','%'.$request->q.'%')->orWhere('email','like','%'.$request->q.'%');
        }))->orderBy('name')->paginate(25)->withQueryString();
        return view('staff.index', ['users'=>$users, 'roles'=>Access::ROLES, 'permissions'=>Access::LABELS]);
    }
    public function edit(Request $request, int $id)
    {
        $request->user()->requirePermission('users.manage');
        abort_if($id === (int) $request->user()->id, 403, 'Another manager must change your access.');
        return view('staff.edit', ['staff'=>User::findOrFail($id),'roles'=>Access::ROLES,'permissions'=>Access::LABELS]);
    }
    public function create(Request $request)
    {
        Staff::save($request->user(), $request->all());
        return redirect('/staff')->with('status','Staff account created. Share credentials privately; they are never stored in the audit log.');
    }
    public function update(Request $request, int $id)
    {
        Staff::save($request->user(), $request->all(), $id);
        return redirect('/staff')->with('status','Staff access updated. Previous sessions for that account must sign in again.');
    }
    public function audit(Request $request)
    {
        $request->user()->requirePermission('audit.view');
        $entries=DB::table('access_audits as a')->leftJoin('users as u','u.id','=','a.actor_id')
            ->leftJoin('users as s','s.id','=','a.subject_id')->select('a.*','u.name as actor','s.name as subject')->latest('a.id')->paginate(50);
        return view('staff.audit',compact('entries'));
    }
}
