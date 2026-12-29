<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Store;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * STOR-1: the store (branch) the current request operates on, resolved and access-checked
 * once by ResolveActiveStore from the `X-Store-Id` header (never from the body/query).
 *
 * Scoped: one instance per request (Octane-safe), so nothing leaks into the next request.
 *
 * Access rules are the single source of truth for store access (they mirror StorePolicy::view):
 *  - a specific store: admin role / `stores.manage`, or the user's default store, or a store
 *    assigned through `store_user`;
 *  - every store (`X-Store-Id: all`): admin role / `stores.manage` / `stores.view_all`
 *    (`stores.view_all` is seeded by PermissionsSeeder; per CTO D5 only the admin role holds it by default).
 */
#[Scoped]
final class ActiveStore
{
    public const ALL = 'all';

    /** ROLE-01: error_code of the store 403 of a user assigned to no branch at all. */
    public const NO_STORE_ASSIGNED_CODE = 'no_store_assigned';

    /** error_code of the 403 a single-store operation returns for `X-Store-Id: all` (STOR-2). */
    public const CONCRETE_REQUIRED_CODE = 'concrete_store_required';

    private ?Store $store = null;

    private bool $allStores = false;

    private bool $resolved = false;

    public function set(Store $store): void
    {
        $this->store = $store;
        $this->allStores = false;
        $this->resolved = true;
    }

    public function setAll(): void
    {
        $this->store = null;
        $this->allStores = true;
        $this->resolved = true;
    }

    /** True once ResolveActiveStore ran for this request. */
    public function isResolved(): bool
    {
        return $this->resolved;
    }

    /** True when the request explicitly targets every store (`X-Store-Id: all`). */
    public function isAll(): bool
    {
        return $this->allStores;
    }

    public function store(): ?Store
    {
        return $this->store;
    }

    /** The active store id, or null when unresolved or in all-stores mode. */
    public function id(): ?int
    {
        return $this->store?->id;
    }

    /**
     * STOR-2: the concrete store of a single-store operation (checkout, invoice, shift, transfer).
     * Translated 403 when the request runs on every store (`all`) or was never resolved, so a
     * write can never fall back to some other branch.
     */
    public function requireStore(): Store
    {
        if ($this->store instanceof Store) {
            return $this->store;
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __($this->allStores ? 'store_scope.concrete_store_required' : 'store_scope.store_not_resolved'),
            'error_code' => self::CONCRETE_REQUIRED_CODE,
        ], 403));
    }

    /**
     * STOR-2: store filter of a list/report read. A client `store_id` (query/body) is an explicit
     * branch filter, access-checked by ClientStoreGuard (403); `all` there needs canViewAll. Without
     * it the active store applies. Null means every store, only reachable through a verified `all`.
     */
    public function readFilter(Request $request): ?int
    {
        $client = ClientStoreGuard::verified($request);

        if (is_int($client)) {
            return $client;
        }

        if ($client === self::ALL || $this->allStores) {
            return null;
        }

        return (int) $this->requireStore()->id;
    }

    /**
     * STOR-2: the one store of a single-store read (current shift, daily journal, treasury). The
     * active store wins; a client `store_id` is still access-checked (403). In `all` mode an
     * accessible client store id is used, else 422 on store_id: `all` never becomes "store 0".
     */
    public function singleStoreId(Request $request): int
    {
        $client = ClientStoreGuard::verified($request);

        if ($this->store instanceof Store) {
            return (int) $this->store->id;
        }

        if (is_int($client)) {
            return $client;
        }

        if ($this->allStores) {
            throw ValidationException::withMessages([
                'store_id' => __('validation.integer', ['attribute' => 'store_id']),
            ]);
        }

        return (int) $this->requireStore()->id;
    }

    /**
     * STOR-2 (CTO Q13): may $user READ a record of store $storeId? Users who may see every store,
     * or who may access that store. Callers answer a record outside this rule as "not found" (404).
     */
    public static function canRead(User $user, ?int $storeId): bool
    {
        if (self::canViewAll($user)) {
            return true;
        }

        return $storeId !== null && self::canAccess($user, $storeId);
    }

    /**
     * SEC-1 (M3): the ids of the stores $user may READ, or null when the user may read every
     * store (canViewAll). Same rule as canRead(): the default store plus the assigned stores.
     *
     * @return list<int>|null
     */
    public static function readableStoreIds(User $user): ?array
    {
        if (self::canViewAll($user)) {
            return null;
        }

        $ids = $user->stores()->pluck('stores.id')->map(fn ($id): int => (int) $id)->all();

        if ($user->default_store_id !== null) {
            $ids[] = (int) $user->default_store_id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * ROLE-01: a user who may not see every store and has neither a default store nor an
     * assigned one. Every store-scoped request of theirs is refused; the SPA needs to say why.
     */
    public static function hasNoStoreAssigned(User $user): bool
    {
        return $user->default_store_id === null
            && ! self::canViewAll($user)
            && ! $user->stores()->exists();
    }

    /**
     * ROLE-01: `{error_code, message}` of a user assigned to no branch (login / `me` payloads),
     * else null.
     *
     * @return array{error_code: string, message: string}|null
     */
    public static function noStoreAssignedNotice(User $user): ?array
    {
        if (! self::hasNoStoreAssigned($user)) {
            return null;
        }

        return [
            'error_code' => self::NO_STORE_ASSIGNED_CODE,
            'message' => (string) __('store_scope.no_store_assigned'),
        ];
    }

    /**
     * The store-access 403 of ApiTokenAuth / ResolveActiveStore. A user assigned to no branch
     * gets `no_store_assigned` with a message telling them to ask the manager (ROLE-01) instead
     * of the generic `store_access_denied`.
     */
    public static function accessDeniedResponse(User $user): JsonResponse
    {
        $notice = self::noStoreAssignedNotice($user);

        return response()->json([
            'success' => false,
            'message' => $notice['message'] ?? __('common.store_access_denied'),
            'error_code' => $notice['error_code'] ?? ClientStoreGuard::ERROR_CODE,
        ], 403);
    }

    public static function canViewAll(User $user): bool
    {
        return $user->hasRole('admin')
            || $user->can('stores.manage')
            || $user->can('stores.view_all');
    }

    public static function canAccess(User $user, int $storeId): bool
    {
        if ($user->hasRole('admin') || $user->can('stores.manage')) {
            return true;
        }

        return (int) $user->default_store_id === $storeId
            || $user->stores()->where('stores.id', $storeId)->exists();
    }

    /**
     * The only stores the user may read, or null when they may read every store.
     *
     * @return list<int>|null
     */
    public static function readableIds(User $user): ?array
    {
        if (self::canViewAll($user)) {
            return null;
        }

        $ids = $user->stores()->pluck('stores.id')->push($user->default_store_id)->filter();

        return array_values($ids->map(static fn (mixed $id): int => (int) $id)->unique()->all());
    }

    /**
     * The store a request without `X-Store-Id` falls back to: the user's default store, then the
     * first assigned store, then (only for users allowed to see every store) the main store.
     * Inactive stores are skipped. Null when the user has no usable store at all.
     */
    public static function defaultFor(User $user): ?Store
    {
        if ($user->default_store_id !== null) {
            $default = Store::query()->whereKey($user->default_store_id)->where('is_active', true)->first();
            if ($default instanceof Store) {
                return $default;
            }
        }

        $assigned = $user->stores()->where('stores.is_active', true)->orderBy('stores.id')->first();
        if ($assigned instanceof Store) {
            return $assigned;
        }

        if (self::canViewAll($user)) {
            $main = Store::getMainStore();

            return $main instanceof Store ? $main : null;
        }

        return null;
    }

    /**
     * Parses a raw `X-Store-Id` value: a positive integer id, the literal `all`, or null for
     * anything else (empty, "0", "abc", "1.5", "2abc", arrays…).
     */
    public static function parseHeader(mixed $raw): int|string|null
    {
        if (! is_string($raw)) {
            return null;
        }

        $raw = trim($raw);

        if ($raw === self::ALL) {
            return self::ALL;
        }

        if ($raw === '' || ! ctype_digit($raw)) {
            return null;
        }

        $id = (int) $raw;

        return $id > 0 ? $id : null;
    }
}
