<?php

namespace App\Services\Procurement;

use App\Helpers\FirestoreHelper;
use App\Models\VendorUsers;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves the vendor store ("vendorId") the currently authenticated panel
 * user belongs to, and answers the employee permission question server-side.
 *
 * Identity chain (same as the panel's JS):
 *   Laravel Auth::id() -> vendor_users.uuid -> Firestore users/{uuid}
 *   owner:    users/{uuid}.vendorID  (fallback: vendors where author == uuid)
 *   employee: users/{uuid}.vendorID
 *
 * Everything is resolved once per request and cached in statics.
 */
class VendorScopeService
{
    /** Employee permission titles guarding panel modules. */
    public const PROCUREMENT_PERMISSION = 'Manage Procurement';
    public const STORE_INFORMATION_PERMISSION = "Restaurant Information's";

    protected static bool $resolved = false;
    protected static ?string $uuid = null;
    protected static ?string $vendorId = null;
    protected static array $userDoc = [];
    protected static ?array $employeeRole = null;
    protected static bool $employeeRoleResolved = false;

    public static function uuid(): ?string
    {
        static::resolve();

        return static::$uuid;
    }

    public static function vendorId(): ?string
    {
        static::resolve();

        return static::$vendorId;
    }

    /** Firestore users/{uuid} document (role, vendorID, employeePermissionId, ...). */
    public static function userDoc(): array
    {
        static::resolve();

        return static::$userDoc;
    }

    public static function isEmployee(): bool
    {
        return (static::userDoc()['role'] ?? null) === 'employee';
    }

    /**
     * Owners can manage procurement when they are linked to a store; employees
     * need the "Manage Procurement" permission on their assigned role — the
     * same Firestore vendor_employee_roles document the sidebar uses.
     */
    public static function canManageProcurement(): bool
    {
        return static::canManage(self::PROCUREMENT_PERMISSION);
    }

    /**
     * Shared module gate: any owner with a store may manage everything the
     * panel exposes; employees need the given permission title active on the
     * role assigned in the employee-roles collection.
     *
     * NOTE: store CREATION must work with zero stores, so callers that allow
     * the first store check `isEmployee()` themselves instead of requiring
     * canManage() up front (see StoreController).
     */
    public static function canManage(string $title): bool
    {
        if (! static::vendorId()) {
            return false;
        }

        if (! static::isEmployee()) {
            return true;
        }

        $permissionId = static::userDoc()['employeePermissionId'] ?? null;
        if (! $permissionId) {
            return false;
        }

        if (! static::$employeeRoleResolved) {
            static::$employeeRoleResolved = true;
            static::$employeeRole = FirestoreHelper::getDocument('vendor_employee_roles/' . $permissionId) ?: [];
        }

        $role = static::$employeeRole;
        if (empty($role) || empty($role['isEnable'])) {
            return false;
        }

        foreach (($role['permissions'] ?? []) as $permission) {
            if (($permission['title'] ?? null) === $title && ! empty($permission['isActive'])) {
                return true;
            }
        }

        return false;
    }

    /** Reset the per-request cache (used by tests). */
    public static function flush(): void
    {
        static::$resolved = false;
        static::$uuid = null;
        static::$vendorId = null;
        static::$userDoc = [];
        static::$employeeRole = null;
        static::$employeeRoleResolved = false;
    }

    protected static function resolve(): void
    {
        if (static::$resolved) {
            return;
        }
        static::$resolved = true;

        if (! Auth::check()) {
            return;
        }

        $uuid = VendorUsers::where('user_id', Auth::id())->value('uuid');
        if (! $uuid) {
            return;
        }
        static::$uuid = $uuid;

        $userDoc = FirestoreHelper::getDocument('users/' . $uuid);
        static::$userDoc = is_array($userDoc) ? $userDoc : [];

        $vendorId = static::$userDoc['vendorID'] ?? null;

        if (empty($vendorId) && (static::$userDoc['role'] ?? null) !== 'employee') {
            // Older owner accounts may not carry vendorID — fall back to the
            // vendors collection (author == uuid), same as the panel's JS.
            $vendors = FirestoreHelper::queryCollectionWithIds('vendors', 'author', '==', $uuid);
            $vendorId = $vendors[0]['id'] ?? null;
        }

        static::$vendorId = $vendorId ? (string) $vendorId : null;
    }
}
