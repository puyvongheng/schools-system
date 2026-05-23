<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Empty } from 'ant-design-vue';

const { t } = useI18n();

const props = defineProps({
    record: Object
});
</script>

<template>
    <ProfileLayout :title="t('notification_settings')" :subTitle="t('manage_notification_desc') || 'Choose how you want to be notified about important events'">
        <Head :title="t('notification_settings')" />

        <div class="flex flex-col gap-6 w-full">
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 p-8 flex items-center justify-center min-h-[400px]">
                <Empty :description="t('no_notification_settings_available') || 'No notification settings available at this time.'" />
            </div>
        </div>
    </ProfileLayout>
</template>

<style scoped>
</style>
