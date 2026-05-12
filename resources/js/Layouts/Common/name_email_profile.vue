<script setup>
</script>

<template>
    <div class="flex items-center p-0 m-2">
        <a-avatar 
            :size="64" 
            @click="$inertia.get(route('profile.edit'))"
            class="cursor-pointer bg-red-900"
            :src="$page.props.auth?.user?.avatar || 'https://ui-avatars.com/api/?name=' + ($page.props.auth?.user?.name || 'User')"
            alt="User Avatar" 
        />
        <div class="flex flex-col ml-3">
            <a-typography-text class="!text-[14px] !leading-tight">
                {{ $page.props.auth?.user?.name }}
            </a-typography-text>
            <a-typography-text class="!text-[12px] !text-gray-500 dark:!text-gray-400">
                {{ $page.props.auth?.user?.email }}
            </a-typography-text>
        </div>
    </div>
</template>






