<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Deferred } from '@inertiajs/vue3';
import Profile_Tap_Info from './Profile_Tap_Info.vue';
import ProfileAvatar from './ProfileAvatar.vue';
defineProps({
    mustVerifyEmail: Boolean,
    status: String,
    record: Object
});
</script>

<template>
    <ProfileLayout>
        <Deferred data="record">
            <template #fallback>
                <div class="p-8 space-y-6">
                    <a-skeleton avatar active :paragraph="{ rows: 4 }" />
                    <a-skeleton active :paragraph="{ rows: 8 }" />
                </div>
            </template>
            <div>
        <!-- 🖼️ Avatar Section -->
        <ProfileAvatar :record="record" />
        <br>
          <br>  <br>
        <!-- Tab Info Section -->
        <Profile_Tap_Info :record="record" :mustVerifyEmail="mustVerifyEmail" :status="status" />
            </div>
        </Deferred>
    </ProfileLayout>
</template>
