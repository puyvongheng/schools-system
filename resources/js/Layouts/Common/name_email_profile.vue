<script setup>


</script>


<template>
                <div class="d-flex align-items-center p-0 m-2 ">
                    <a-avatar :size="64" @click="$inertia.get(route('profile.edit'))"
                        style="cursor: pointer;    background-color: brown;"
                        :src="$page.props.auth?.user?.avatar || 'https://ui-avatars.com/api/?name=' + ($page.props.auth?.user?.name || 'User')"
                        alt="User Avatar" />
                    <span style="display: flex; flex-direction: column; margin-left: 10px;">
                        <span style="font-weight: bold; font-size: 14px;">
                            {{ $page.props.auth?.user?.name }}
                        </span>
                        <span style="font-size: 12px; color: gray;">
                            {{ $page.props.auth?.user?.email }}
                        </span>
                    </span>
                </div>

</template>
