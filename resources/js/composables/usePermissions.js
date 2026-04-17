// =======================================
// اسم الملف: usePermissions.js
// الوصف: Composable مشترك
// =======================================

import { usePage } from '@inertiajs/vue3';

/**
 * Route resource name (e.g. Ziggy `drivers`) → permission table prefix in DB (e.g. `drivers`, `cargo_types`).
 * Backend slugs look like `drivers.create`, `drivers.update`, not `drivers_create`.
 */
const ROUTE_RESOURCE_TO_PERMISSION_TABLE = {
    'cargo-types': 'cargo_types',
};

/**
 * @param {string} resource
 * @returns {string}
 */
export function permissionTableForResource(resource) {
    return ROUTE_RESOURCE_TO_PERMISSION_TABLE[resource] ?? resource;
}

/**
 * @param {string|null|undefined} printRouteName
 * @param {string} resource
 * @param {(slug: string) => boolean} can
 */
export function canUsePrintLink(printRouteName, resource, can) {
    if (!printRouteName) {
        return false;
    }
    if (printRouteName === 'invoices.print' || printRouteName === 'invoice.print') {
        return can('invoices.view');
    }
    const table = permissionTableForResource(resource);
    return can(`${table}.view`);
}

export function usePermissions() {
    const page = usePage();

    /**
     * @param {string} slug  e.g. `drivers.create`, `dashboard.view`
     */
    function can(slug) {
        const list = page.props.auth?.permissions;
        return Array.isArray(list) && list.includes(slug);
    }

    /**
     * @param {string} resource  Ziggy resource segment, e.g. `drivers`, `cargo-types`
     * @param {'view_any'|'view'|'create'|'update'|'delete'|'restore'|'force_delete'} action
     */
    function canResource(resource, action) {
        const table = permissionTableForResource(resource);
        return can(`${table}.${action}`);
    }

    /**
     * @param {string|null|undefined} printRouteName
     * @param {string} resource
     */
    function canPrint(printRouteName, resource) {
        return canUsePrintLink(printRouteName, resource, can);
    }

    return { can, canResource, canPrint, permissionTableForResource };
}
