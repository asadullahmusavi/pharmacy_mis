<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Private in-app inbox; no patient data or external notification service. */
class Notices
{
    public static function put(int $user,string $key,string $permission,string $category,string $title,string $body,string $url): void
    {
        if(!str_starts_with($url,'/') || str_starts_with($url,'//')) throw new \InvalidArgumentException('Local notification destination required.');
        $existing=DB::table('workspace_notices')->where('user_id',$user)->where('event_key',$key)->first();
        $data=['permission'=>$permission,'category'=>$category,'title'=>Str::limit($title,145),'body'=>Str::limit($body,490),
            'url'=>$url,'resolved_at'=>null,'updated_at'=>now()];
        if($existing) {
            if($existing->resolved_at) $data+=['read_at'=>null,'created_at'=>now()];
            DB::table('workspace_notices')->where('id',$existing->id)->update($data);
        } else DB::table('workspace_notices')->insertOrIgnore($data+['id'=>(string)Str::uuid(),'user_id'=>$user,'event_key'=>$key,'created_at'=>now(),'read_at'=>null]);
    }
    public static function visible(User $user)
    {
        $permissions=array_values(array_filter(array_keys(Access::LABELS),fn($p)=>$user->allows($p)));
        return DB::table('workspace_notices')->where('user_id',$user->id)->whereIn('permission',$permissions)->whereNull('resolved_at');
    }
    public static function sync(User $user,bool $force=false): void
    {
        abort_unless($user->is_active,403);
        DB::transaction(function() use($user,$force) {
            $member=User::whereKey($user->id)->lockForUpdate()->firstOrFail(); abort_unless($member->is_active,403);
            if(!$force && $member->notifications_checked_at && $member->notifications_checked_at->gt(now()->subSeconds(25))) return;
            $cursor=$member->notification_cursor ?? max(0,(int)DB::table('journals')->max('id')-20);
            foreach(DB::table('journals')->where('id','>',$cursor)->orderBy('id')->limit(100)->get() as $j) {
                $cursor=(int)$j->id;
                [$permission,$category,$title,$url]=match($j->source) {
                    'sale'=>[(int)$j->user_id===(int)$member->id?'sales.view':'sales.all','sales','Cash sale recorded','/sales/'.(int)$j->reference],
                    'purchase'=>['purchases.view','purchase','Supplier invoice received','/purchases'],
                    'supplier-payment'=>['purchases.view','payment','Supplier payment recorded','/purchases'],
                    'withdrawal'=>['stock.view','stock','Stock withdrawal recorded','/stock'],
                    'write-down'=>['stock.view','stock','Inventory value reduced','/stock-ledger'],
                    'opening','opening-cash','capital','drawings','expense'=>['finance.view','finance','Finance entry posted','/finance'],
                    default=>[null,null,null,null],
                };
                if(!$permission || !$member->allows($permission)) continue;
                self::put($member->id,'journal:'.$j->id,$permission,$category,$title,'Journal #'.$j->id.' · '.$j->posted_at.' (Kabul). Open the record to review details.',$url);
            }
            $active=[];
            if($member->allows('inventory.view')) {
                $stock=DB::table('batches')->where('expiry','>',today()->toDateString())->groupBy('product_id')->selectRaw('product_id,SUM(stock) AS qty');
                $low=DB::table('products as p')->leftJoinSub($stock,'b','p.id','=','b.product_id')->whereRaw('COALESCE(b.qty,0) <= p.minimum')
                    ->selectRaw('p.id,p.name,p.minimum,COALESCE(b.qty,0) AS qty')->orderBy('p.id')->limit(500)->get();
                foreach($low as $p) {
                    $key='alert:low:'.$p->id; $active[]=$key;
                    self::put($member->id,$key,'inventory.view','stock',$p->qty?'Low stock: '.$p->name:'Out of stock: '.$p->name,
                        $p->qty.' usable units; reorder threshold '.$p->minimum.'.','/inventory?filter=low');
                }
            }
            if($member->allows('stock.view')) {
                $batches=DB::table('batches as b')->join('products as p','p.id','=','b.product_id')->where('b.stock','>',0)
                    ->where('b.expiry','<=',today()->addDays(60)->toDateString())->orderBy('b.expiry')->limit(500)->select('b.*','p.name')->get();
                foreach($batches as $b) {
                    $expired=$b->expiry<=today()->toDateString(); $key='alert:expiry:'.$b->id.($expired?':expired':':soon'); $active[]=$key;
                    self::put($member->id,$key,'stock.view','expiry',($expired?'Expired batch: ':'Expiry approaching: ').$b->name,
                        'Lot '.$b->lot.' · expiry '.$b->expiry.' · '.$b->stock.' units. '.($expired?'Blocked from sale; review withdrawal.':'Review before expiry.'),'/stock');
                }
            }
            if($member->allows('purchases.view')) {
                foreach(DB::table('purchases')->whereColumn('total','>','paid')->where('due_date','<',today()->toDateString())->orderBy('due_date')->limit(500)->get() as $p) {
                    $key='alert:payable:'.$p->id; $active[]=$key;
                    self::put($member->id,$key,'purchases.view','payment','Overdue supplier invoice #'.$p->id,'Invoice '.$p->invoice.' was due '.$p->due_date.'. Review the balance.','/purchases');
                }
            }
            DB::table('workspace_notices')->where('user_id',$member->id)->where('event_key','like','alert:%')->whereNotIn('event_key',$active)
                ->whereNull('resolved_at')->update(['resolved_at'=>now(),'updated_at'=>now()]);
            $member->notification_cursor=$cursor; $member->notifications_checked_at=now(); $member->save();
        },3);
    }
}
