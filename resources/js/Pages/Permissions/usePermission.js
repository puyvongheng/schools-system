import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

export function usePermission() {
    const page = usePage()

    // បង្កើត Helper function សម្រាប់សម្អាតអក្សរ
    const normalize = (value) => {
        if (typeof value !== 'string') return ''
        return value.replace(/[\s_]+/g, '-').toLowerCase()
    }

    // 🚀 Optimize: ប្រើ Computed ដើម្បី Normalize ទុកតែម្ដងគត់ (Cache)
    // វានឹងរត់តែពេល page.props.auth ប្រែប្រួលប៉ុណ្ណោះ
    const userPermissions = computed(() => {
        const perms = page.props.auth?.permissions || []
        return perms.map(p => normalize(p))
    })

    const userRoles = computed(() => {
        const roles = page.props.auth?.roles || []
        return roles.map(r => {
            // ឆែកមើលថា r ជា Object {name: '...'} ឬជា String '...'
            const roleName = typeof r === 'object' ? r.name : r
            return normalize(roleName)
        })
    })
    

    /**
     * Check if user has permission
     */
    function hasPermission(required) {
        if (!required) return false
        const requirements = Array.isArray(required) ? required : [required]
        return requirements.some(rp => userPermissions.value.includes(normalize(rp)))
    }

    /**
     * Check if user has role
     */
    function hasRole(required) {
        if (!required) return false
        const requirements = Array.isArray(required) ? required : [required]
        return requirements.some(rr => userRoles.value.includes(normalize(rr)))
    }

    return { 
        hasPermission, 
        hasRole,
        // បើបងចង់ប្រើ Array ពេញក្នុង Component ក៏បាន
        permissions: userPermissions,
        roles: userRoles
    }
}
