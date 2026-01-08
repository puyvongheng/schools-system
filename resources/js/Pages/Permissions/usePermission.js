// src/Permissions/usePermission.js
import { usePage } from '@inertiajs/vue3'
export function usePermission() {
    const page = usePage()
    const userPermissions = page.props.auth?.permissions || []
    /**
     * Check if user has at least one of the required permissions
     * @param {string|string[]} requiredPermissions
     * @returns {boolean}
     */
    function hasPermission(requiredPermissions) {
        const required = Array.isArray(requiredPermissions) ? requiredPermissions : [requiredPermissions]
        const normalizedUserPermissions = userPermissions.map(p =>
            p.replace(/[\s_]+/g, '-').toLowerCase()
        )
        return required.some(rp =>
            normalizedUserPermissions.includes(rp.replace(/[\s_]+/g, '-').toLowerCase())
        )
    }
    return { hasPermission }
}
