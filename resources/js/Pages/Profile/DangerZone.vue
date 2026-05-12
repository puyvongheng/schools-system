<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import { WarningOutlined } from '@ant-design/icons-vue';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();

const props = defineProps({
    record: Object
});
</script>

<template>
    <ProfileLayout :title="t('danger_zone')" :subTitle="t('danger_zone_desc') || 'Manage high-risk account actions'">
        <Head :title="t('danger_zone')" />

        <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden border-t-4 border-red-500 transition-all duration-300">
            <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center justify-between">
                <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0">
                    {{ t('delete_account') || 'លុបគណនី (Delete Account)' }}
                </a-typography-title>
                <WarningOutlined class="text-xl text-red-500" />
            </div>
            
            <div class="p-8 space-y-8">
                <!-- Alert -->
                <div class="p-6 rounded-2xl bg-red-50 dark:bg-red-950/20 border border-red-100 dark:border-red-900/30 flex gap-4">
                    <WarningOutlined class="text-2xl text-red-500 shrink-0 mt-0.5" />
                    <div class="space-y-1">
                        <a-typography-text class="!text-red-900 dark:!text-red-400">{{ t('action_permanent') || 'Action is permanent' }}</a-typography-text>
                        <a-typography-paragraph class="text-sm text-red-800/70 dark:text-red-400/70 !m-0 leading-relaxed">
                            Once you delete your account, there is no going back. Please be certain.
                        </a-typography-paragraph>
                    </div>
                </div>

                <div class="max-w-xl">
                    <DeleteUserForm />
                </div>
            </div>
        </div>
    </ProfileLayout>
</template>

<style scoped>
</style>






