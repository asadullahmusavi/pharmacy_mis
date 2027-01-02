<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Explicit allow-list. User restrictions may remove rights, never add rights. */
class Access
{
    public const LABELS = [
        'sales.create'=>'Create cash sales', 'sales.view'=>'View own sales and receipts',
        'sales.all'=>'View all staff sales', 'sales.profit'=>'View cost and gross profit',
        'inventory.barcodes'=>'Manage registered drug barcodes', 'inventory.archive'=>'Archive and restore drugs', 'inventory.delete'=>'Permanently delete unused drugs',
        'stock.locations'=>'Manage shelves and batch locations', 'roles.manage'=>'Manage permission role templates',
        'attendance.self'=>'Clock in and view own attendance', 'attendance.all'=>'View all employee attendance',
        'inventory.view'=>'View products and usable stock', 'inventory.manage'=>'Create products and edit prices/policy',
        'stock.view'=>'View batches and stock valuation', 'stock.withdraw'=>'Withdraw stock with a reason',
        'stock.write_down'=>'Reduce inventory carrying value',
        'purchases.view'=>'View supplier invoices', 'purchases.create'=>'Receive supplier invoices',
        'purchases.pay'=>'Pay supplier invoices', 'suppliers.view'=>'View suppliers', 'suppliers.manage'=>'Create suppliers',
        'finance.view'=>'View financial reports', 'finance.cash'=>'Record cash movements', 'finance.close'=>'Close reviewed periods',
        'prescriptions.manage'=>'Prepare, verify and view own-sale dispensing copies',
        'prescriptions.all'=>'View and verify dispensing copies from all staff sales',
        'prescriptions.dispense'=>'Authorize restricted-medicine sales',
        'documents.print'=>'Open formatted print documents',
        'users.manage'=>'Manage staff and permissions', 'settings.manage'=>'Manage pharmacy print identity', 'audit.view'=>'View access audit log',
    ];
    public const ROLES = ['manager'=>'Manager', 'pharmacist'=>'Pharmacist', 'accountant'=>'Accountant', 'cashier'=>'Cashier'];

    public static function defaults(string $role): array
    {
        return match ($role) {
            'manager' => array_keys(self::LABELS),
            // Copying an existing prescription is not an administrative operation.
            // Record-level scoping limits cashiers to prescriptions attached to their own sales.
            'cashier' => ['attendance.self','sales.create','sales.view','inventory.view','prescriptions.manage','documents.print'],
            'pharmacist' => ['attendance.self','inventory.barcodes','stock.locations','sales.create','sales.view','inventory.view','inventory.manage','stock.view','stock.withdraw',
                'purchases.view','purchases.create','suppliers.view','suppliers.manage','prescriptions.manage',
                'prescriptions.all','prescriptions.dispense','documents.print'],
            'accountant' => ['attendance.self','sales.view','sales.all','sales.profit','inventory.view','stock.view','stock.write_down',
                'purchases.view','purchases.pay','suppliers.view','finance.view','finance.cash','documents.print'],
            default => [],
        };
    }

    public const DEPENDENCIES = [
            'sales.create'=>['sales.view','inventory.view'], 'sales.all'=>['sales.view'], 'sales.profit'=>['sales.view','sales.all'],
            'inventory.barcodes'=>['inventory.manage'], 'inventory.archive'=>['inventory.manage'], 'inventory.delete'=>['inventory.archive'], 'stock.locations'=>['stock.view'], 'roles.manage'=>['users.manage'],
            'inventory.manage'=>['inventory.view'], 'stock.view'=>['inventory.view'], 'stock.withdraw'=>['stock.view'],
            'stock.write_down'=>['stock.view'], 'purchases.create'=>['purchases.view','inventory.view','suppliers.view'],
            'purchases.pay'=>['purchases.view'], 'suppliers.manage'=>['suppliers.view'],
            'finance.cash'=>['finance.view'], 'finance.close'=>['finance.view'], 'prescriptions.manage'=>['sales.view'],
            'prescriptions.all'=>['prescriptions.manage'], 'prescriptions.dispense'=>['prescriptions.manage','sales.create'],
    ];

    public static function permits(User $user, string $permission): bool
    {
        if (! $user->is_active || ! array_key_exists($permission, self::LABELS)) return false;
        $granted = array_diff(self::defaults($user->profile()), $user->denied_permissions ?? []);
        if ($user->permission_role_id) {
            $role=$user->permissionRole;
            if (!$role || !$role->is_active || $role->base_profile!==$user->profile() || $user->profile()==='manager') return false;
            $granted=array_intersect($granted,$role->permissions ?? []);
        }

        if (! in_array($permission, $granted, true)) return false;
        foreach (self::DEPENDENCIES[$permission] ?? [] as $dependency) {
            if (! self::permits($user, $dependency)) return false;
        }
        return true;
    }

    public static function audit(?User $actor, ?int $subject, string $action, array $details): void
    {
        // Callers pass only an explicit safe metadata allow-list, never request bodies/passwords.
        DB::table('access_audits')->insert(['actor_id'=>$actor?->id, 'subject_id'=>$subject,
            'action'=>$action, 'details'=>json_encode($details, JSON_THROW_ON_ERROR), 'created_at'=>now()]);
    }
}
