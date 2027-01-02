<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\{DB,Hash,Validator};
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProductOperations
{
    /** Metadata writers share the ERP lock so archiving cannot race checkout/receiving. */
    public static function locked(User $actor, callable $action): mixed
    {
        return DB::transaction(function() use($actor,$action) {
            DB::table('erp_settings')->where('id',1)->lockForUpdate()->first();
            $actor->refresh();
            abort_unless($actor->is_active,403);
            return $action();
        },3);
    }
    public static function metadata(User $actor,int $id,array $input): void
    {
        $actor->requirePermission('inventory.manage');
        $data=Validator::make($input,['generic_name'=>'nullable|string|max:150','shelf_id'=>'nullable|integer|exists:shelves,id'])->validate();
        self::locked($actor,function() use($actor,$id,$data) {
            $actor->requirePermission('inventory.manage');
            $p=DB::table('products')->lockForUpdate()->find($id); abort_unless($p,404);
            $shelf=$data['shelf_id']??null;
            if ((int)$p->shelf_id!==(int)$shelf) {
                $actor->requirePermission('stock.locations');
                if ($shelf && !DB::table('shelves')->where('id',$shelf)->where('is_active',true)->exists()) Erp::reject('Choose an active shelf.');
            }
            DB::table('products')->where('id',$id)->update(['generic_name'=>trim($data['generic_name']??'')?:null,'shelf_id'=>$shelf]);
            Access::audit($actor,null,'product.metadata',['product_id'=>$id,'shelf_before'=>$p->shelf_id,'shelf_after'=>$shelf]);
        });
    }
    public static function barcode(User $actor,int $id,array $input): void
    {
        $actor->requirePermission('inventory.barcodes');
        $data=Validator::make($input,['code'=>'required|string|max:60','kind'=>'required|in:gtin,internal','confirm_unit'=>'accepted'])->validate();
        $data['code']=trim($data['code']);
        try {$key=Barcode::key($data['kind'],$data['code']);} catch (InvalidArgumentException $e) {throw ValidationException::withMessages(['code'=>$e->getMessage()]);}
        self::locked($actor,function() use($actor,$id,$data,$key) {
            $actor->requirePermission('inventory.barcodes');
            $p=DB::table('products')->lockForUpdate()->find($id); abort_unless($p,404);
            if ($p->archived_at) Erp::reject('Restore the product before editing barcodes.');
            if (DB::table('product_barcodes')->where('lookup_key',$key)->exists()) Erp::reject('This barcode is already registered.');
            // Also guard legacy SKU cross-mappings, including zero-padded GTIN equivalents.
            foreach (DB::table('products')->where('id','<>',$id)->select('sku')->get() as $other) {
                if ($other->sku===$data['code']) Erp::reject('This barcode is another product’s SKU.');
                if ($data['kind']==='gtin') {try {if ('G:'.Barcode::gtin($other->sku)===$key) Erp::reject('This GTIN conflicts with an existing product SKU.');} catch (InvalidArgumentException) {}}
            }
            DB::table('product_barcodes')->insert(['product_id'=>$id,'kind'=>$data['kind'],'code'=>$data['code'],'lookup_key'=>$key,'created_at'=>now(),'updated_at'=>now()]);
            Access::audit($actor,null,'barcode.created',['product_id'=>$id,'code'=>$data['code'],'kind'=>$data['kind']]);
        });
    }
    public static function removeBarcode(User $actor,int $id,array $input): void
    {
        $actor->requirePermission('inventory.barcodes');
        $data=Validator::make($input,['reason'=>'required|string|min:3|max:150'])->validate();
        self::locked($actor,function() use($actor,$id,$data) {
            $actor->requirePermission('inventory.barcodes');
            $b=DB::table('product_barcodes')->lockForUpdate()->find($id); abort_unless($b,404);
            Access::audit($actor,null,'barcode.removed',['product_id'=>$b->product_id,'code'=>$b->code,'reason'=>$data['reason']]);
            DB::table('product_barcodes')->where('id',$id)->delete();
        });
    }
    public static function lifecycle(User $actor,int $id,array $input): void
    {
        if (isset($input['reason']) && is_string($input['reason'])) $input['reason']=trim($input['reason']);
        $data=Validator::make($input,['operation'=>'required|in:archive,restore,delete','confirm_sku'=>'required|string|max:60','reason'=>'required|string|min:3|max:150','actor_password'=>'required|string'])->validate();
        $permission=$data['operation']==='delete'?'inventory.delete':'inventory.archive';
        $actor->requirePermission($permission);
        self::locked($actor,function() use($actor,$id,$data,$permission) {
            $actor->requirePermission($permission);
            if (!Hash::check($data['actor_password'],$actor->password)) throw ValidationException::withMessages(['actor_password'=>'Your current password is incorrect.']);
            $p=DB::table('products')->lockForUpdate()->find($id); abort_unless($p,404);
            if ($p->sku!==$data['confirm_sku']) Erp::reject('Type the exact SKU to confirm this operation.');
            if ($data['operation']==='delete') {
                // Used products are never erased, even after stock reaches zero.
                foreach (['batches','stock_balances','stock_movements','prescription_items'] as $table) {
                    if (DB::table($table)->where('product_id',$id)->exists()) Erp::reject('This drug has stock or transaction history. Archive it instead; posted records cannot be deleted.');
                }
                DB::table('product_barcodes')->where('product_id',$id)->delete();
                DB::table('products')->where('id',$id)->delete();
            } else {
                if ($data['operation']==='archive' && (int)DB::table('batches')->where('product_id',$id)->sum('stock')>0) Erp::reject('Physical stock remains. Record the appropriate stock withdrawal before archiving.');
                DB::table('products')->where('id',$id)->update(['archived_at'=>$data['operation']==='archive'?now():null,'archive_reason'=>$data['operation']==='archive'?$data['reason']:null]);
            }
            Access::audit($actor,null,'product.'.$data['operation'],['product_id'=>$id,'sku'=>$p->sku,'name'=>$p->name,'reason'=>$data['reason']]);
        });
    }
    public static function shelf(User $actor,array $input,?int $id=null): void
    {
        $actor->requirePermission('stock.locations');
        $data=Validator::make($input,['code'=>'required|string|max:30|regex:/^[A-Za-z0-9_-]+$/','name'=>'required|string|max:100','is_active'=>'required|boolean'])->validate();
        $data['code']=strtoupper(trim($data['code']));
        self::locked($actor,function() use($actor,$data,$id) {
            $actor->requirePermission('stock.locations');
            if ($id) abort_unless(DB::table('shelves')->where('id',$id)->exists(),404);
            if (DB::table('shelves')->where('code',$data['code'])->when($id,fn($q)=>$q->where('id','<>',$id))->exists()) Erp::reject('A shelf with this code already exists.');
            $record=$data+['updated_at'=>now()];
            if ($id) DB::table('shelves')->where('id',$id)->update($record);
            else $id=DB::table('shelves')->insertGetId($record+['created_at'=>now()]);
            Access::audit($actor,null,'shelf.saved',['shelf_id'=>$id,'code'=>$data['code'],'active'=>(bool)$data['is_active']]);
        });
    }
    public static function locate(User $actor,array $input): void
    {
        $actor->requirePermission('stock.locations');
        $data=Validator::make($input,['batch_id'=>'required|integer|exists:batches,id','shelf_id'=>'nullable|integer|exists:shelves,id','reason'=>'required|string|min:3|max:150'])->validate();
        self::locked($actor,function() use($actor,$data) {
            $actor->requirePermission('stock.locations');
            $b=DB::table('batches')->lockForUpdate()->find($data['batch_id']);
            $shelf=$data['shelf_id']??null;
            if ($shelf && !DB::table('shelves')->where('id',$shelf)->where('is_active',true)->exists()) Erp::reject('Choose an active shelf.');
            DB::table('batches')->where('id',$b->id)->update(['shelf_id'=>$shelf]);
            Access::audit($actor,null,'batch.relocated',['batch_id'=>$b->id,'from'=>$b->shelf_id,'to'=>$shelf,'reason'=>$data['reason']]);
        });
    }
}
