<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <Link 
        :href="route('profile.edit')" 
        class="flex items-center p-0 m-2 group cursor-pointer transition-all duration-300  rounded-2xl p-1"
    >
        <a-avatar 
            :size="64" 
            :src="$page.props.auth?.user?.avatar || 'https://ui-avatars.com/api/?name=' + ($page.props.auth?.user?.name || 'User')"
            alt="User Avatar" 
            class="transition-transform group-hover:scale-105"
        />
        <div class="flex flex-col ml-3 min-w-0">
            <a-typography-text class="!text-[14px] !leading-tight !font-bold !block !truncate !max-w-[100px]" :title="$page.props.auth?.user?.name">
                {{ $page.props.auth?.user?.name }}
            </a-typography-text>
            <a-typography-text class="!text-[11px] !text-gray-500 dark:!text-gray-400 !block !truncate !max-w-[140px]" :title="$page.props.auth?.user?.email">
                {{ $page.props.auth?.user?.email }}
            </a-typography-text>
        </div>
    </Link>
</template>






