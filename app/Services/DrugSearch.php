<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class DrugSearch
{
    public static function query()
    {
        $stock=DB::table('batches')->where('expiry','>=',today()->addDay()->toDateString())
            ->selectRaw('product_id,SUM(stock) AS stock')->groupBy('product_id');
        return DB::table('products as p')->join('units as u','u.id','=','p.unit_id')
            ->leftJoin('shelves as sh','sh.id','=','p.shelf_id')->leftJoinSub($stock,'available','available.product_id','=','p.id')
            ->whereNull('p.archived_at')->selectRaw('p.id,p.sku,p.name,p.generic_name,p.price,p.minimum,p.restricted,u.label AS unit,sh.code AS shelf,COALESCE(available.stock,0) AS stock');
    }
    public static function find(User $user,string $term)
    {
        $user->requirePermission('inventory.view');
        $term=trim($term);
        if ($term==='') return collect();
        $query=self::query();
        foreach (array_slice(preg_split('/\s+/u',$term),0,8) as $part) {
            $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$part).'%';
            $query->where(function($q) use($like) {
                foreach (['p.name','p.generic_name','p.sku','u.label','sh.code'] as $field) $q->orWhereRaw("$field LIKE ? ESCAPE '!'",[$like]);
                $q->orWhereExists(fn($b)=>$b->selectRaw('1')->from('product_barcodes as bc')->whereColumn('bc.product_id','p.id')->whereRaw("bc.code LIKE ? ESCAPE '!'",[$like]));
            });
        }
        return $query->orderByRaw('CASE WHEN p.sku = ? THEN 0 WHEN p.name = ? THEN 1 ELSE 2 END',[$term,$term])->orderBy('p.name')->orderBy('p.id')->limit(15)->get();
    }
    public static function resolve(User $user,string $raw): array
    {
        $user->requirePermission('sales.create');
        $raw=trim($raw," \t\r\n");
        // Exact registered internal codes may legitimately be numeric without a GTIN check digit.
        $direct=self::query()->where(function($q) use($raw) {
            $q->where('p.sku',$raw)->orWhereExists(fn($b)=>$b->selectRaw('1')->from('product_barcodes as bc')->whereColumn('bc.product_id','p.id')->where('bc.kind','internal')->where('bc.code',$raw));
        })->get()->filter(function($p) use($raw) {
            return $p->sku===$raw || DB::table('product_barcodes')->where('product_id',$p->id)->where('kind','internal')->pluck('code')->containsStrict($raw);
        });
        try {
            $decoded=$direct->isNotEmpty() ? ['code'=>$raw,'gtin'=>null,'lot'=>null,'expiry'=>null] : Barcode::decode($raw);
        } catch (InvalidArgumentException $e) { throw ValidationException::withMessages(['scan'=>$e->getMessage()]); }
        // Include GTIN matches even when a legacy SKU matches: ambiguity is never auto-selected.
        $gtin=$decoded['gtin'];
        if (!$gtin && preg_match('/^[0-9]+$/D',$raw)) { try {$gtin=Barcode::gtin($raw);} catch (InvalidArgumentException) {} }
        $ids=$direct->pluck('id');
        if ($gtin) $ids=$ids->merge(DB::table('product_barcodes')->where('lookup_key','G:'.$gtin)->pluck('product_id'));
        $products=self::query()->whereIn('p.id',$ids->unique())->get();
        if ($products->count()!==1) Erp::reject($products->isEmpty()?'No exact SKU or registered barcode found. Select a drug or register its barcode.':'Ambiguous barcode mapping. Ask a manager to correct the catalog.');
        $p=$products->first();
        if ($p->restricted && !$user->allows('prescriptions.dispense')) Erp::reject('This medicine requires an authorized pharmacist or manager.');
        if ($decoded['expiry'] && $decoded['expiry']<=today()->toDateString()) Erp::reject('The scanned package is expired or expires today. Do not sell it.');
        $batches=self::batches((int)$p->id,$decoded);
        $p->stock=(int)$batches->sum('stock');
        if ($p->stock<1) Erp::reject('No usable stock matches this product, lot and expiry. Verify the physical package.');
        $first=$batches->first();
        $shelf=$first->shelf_id ? DB::table('shelves')->where('id',$first->shelf_id)->value('code') : $p->shelf;
        return ['product'=>$p,'scan'=>$raw,'lot'=>$decoded['lot'],'expiry'=>$decoded['expiry'],'pick'=>['lot'=>$first->lot,'expiry'=>substr($first->expiry,0,10),'shelf'=>$shelf]];
    }
    public static function batches(int $product,array $decoded,bool $lock=false)
    {
        $q=DB::table('batches')->where('product_id',$product)->where('stock','>',0)->where('expiry','>=',today()->addDay()->toDateString());
        if ($decoded['lot']) $q->where('lot',$decoded['lot']);
        if ($decoded['expiry']) $q->where('expiry','>=',$decoded['expiry'])->where('expiry','<',(new \DateTimeImmutable($decoded['expiry']))->modify('+1 day')->format('Y-m-d'));
        $q->orderBy('expiry')->orderBy('id'); if ($lock) $q->lockForUpdate();
        // Strict lot comparison also on case-insensitive MySQL collations.
        return $q->get()->filter(fn($b)=>!$decoded['lot'] || $b->lot===$decoded['lot'])->values();
    }
}
