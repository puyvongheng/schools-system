<script setup>
    import { Link } from '@inertiajs/vue3';

    import { computed } from 'vue'
    import {usePage } from '@inertiajs/vue3'

    const page = usePage()

    const activeRole = computed(() => {
        const roles = page.props.auth?.roles || []
        if (roles.length > 0) {
            return {
                name: roles[0].display_name || roles[0].name,
                color: roles[0].color || '#3b82f6'
            }
        }
        return null
    })

</script>

<template>
    <Link 
        :href="route('profile.edit')" 
        class="flex items-center p-0 m-2 group cursor-pointer transition-all duration-300  rounded-2xl p-1"
    >
    <div>

  
        <a-avatar 
            :size="64" 
            :src="$page.props.auth?.user?.avatar || 'https://ui-avatars.com/api/?name=' + ($page.props.auth?.user?.name || 'User')"
            alt="User Avatar" 
        />
        </div>

        <div class="flex flex-col ml-3  min-w-0 relative flex flex-col justify-center
                 whitespace-nowrap overflow-hidden" >

            <a-typography-text class="!text-[14px] !leading-tight !font-bold !block !truncate !max-w-[100px]" :title="$page.props.auth?.user?.name">
                {{ $page.props.auth?.user?.name }}
            </a-typography-text>
            <a-typography-text class="!text-[11px] !text-gray-500 dark:!text-gray-400 !block !truncate !max-w-[140px]" :title="$page.props.auth?.user?.email">
                {{ $page.props.auth?.user?.email }}
            </a-typography-text>

            <!-- ACTIVE ROLE BADGE -->
            <div v-if="activeRole" class="inline-flex items-center  py-0.5 !mt-1.5 self-start"
            >

                <div class="w-2 h-2 rounded-full mr-1.5 animate-pulse" :style="{ backgroundColor: activeRole.color }">
                </div>
                <span>
                    {{ activeRole.name }}
                </span>
            </div>

        </div>

 


    </Link>
</template>






