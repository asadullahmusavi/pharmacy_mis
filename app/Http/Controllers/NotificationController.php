<?php

namespace App\Http\Controllers;

use App\Services\Notices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController
{
    public function index(Request $request)
    {
        $request->validate(['filter'=>'nullable|in:all,unread']);
        Notices::sync($request->user());
        $query=Notices::visible($request->user());
        $unread=(clone $query)->whereNull('read_at')->count();
        $filter=$request->input('filter','all');
        if ($filter==='unread') $query->whereNull('read_at');
        if ($request->expectsJson()) {
            $items=$query->latest('created_at')->orderBy('id')->limit(20)->get()->map(fn($n)=>[
                'id'=>$n->id,'title'=>$n->title,'body'=>$n->body,'category'=>$n->category,'url'=>$n->url,
                'unread'=>$n->read_at===null,'time'=>\Carbon\Carbon::parse($n->created_at)->diffForHumans(),
            ]);
            return response()->json(['unread'=>$unread,'items'=>$items,'limit'=>20]);
        }
        return view('notifications',['notices'=>$query->latest('created_at')->orderBy('id')->paginate(30)->withQueryString(),'unread'=>$unread,'filter'=>$filter]);
    }
    public function read(Request $request, string $id)
    {
        $data=$request->validate(['read'=>'required|boolean']);
        $query=Notices::visible($request->user())->where('id',$id);
        abort_unless((clone $query)->exists(),404);
        $query->update(['read_at'=>$data['read'] ? now() : null,'updated_at'=>now()]);
        return $request->expectsJson() ? response()->json(['ok'=>true]) : back();
    }
    public function all(Request $request)
    {
        Notices::visible($request->user())->whereNull('read_at')->update(['read_at'=>now(),'updated_at'=>now()]);
        return $request->expectsJson() ? response()->json(['ok'=>true]) : back()->with('status','All currently visible notifications marked as read.');
    }
    public function open(Request $request, string $id)
    {
        $query=Notices::visible($request->user())->where('id',$id);
        $notice=$query->first(); abort_unless($notice,404);
        $query->update(['read_at'=>now(),'updated_at'=>now()]);
        // Destinations are generated on the server; this also prevents stored open redirects.
        abort_unless(str_starts_with($notice->url,'/') && ! str_starts_with($notice->url,'//'),400);
        return redirect($notice->url);
    }
}
