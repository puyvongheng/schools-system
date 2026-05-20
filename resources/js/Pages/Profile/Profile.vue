<script setup>
import ProfileLayout from './ProfileLayout.vue';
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
        <!-- 🖼️ Avatar Section -->
        <ProfileAvatar :record="record" />

        <br>

        <!-- Tab Info Section -->
        <Profile_Tap_Info :record="record" :mustVerifyEmail="mustVerifyEmail" :status="status" />
    </ProfileLayout>
</template>
