<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import { 
    LockOutlined, 
    SecurityScanOutlined,
} from '@ant-design/icons-vue';
import { router } from '@inertiajs/vue3';
import { message, theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();

const props = defineProps({
    record: Object,
});

const isProcessing = ref(false);

const toggleTwoFactor = () => {
    isProcessing.value = true;
    router.post(route('profile.2fa.toggle'), {}, {
        preserveScroll: true,
        onError: (errors) => {
            message.error('Operation failed');
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};
</script>

<template>
    <ProfileLayout :title="t('authentication')" :subTitle="t('manage_auth_desc') || 'Secure your account with a strong password and 2FA'">
        <div class="flex flex-col gap-6 w-full font-['Kantumruy_Pro']">
            
            <!-- 🔐 Change Password Section -->
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">
                        {{ t('change_password') || 'ប្តូរពាក្យសម្ងាត់ (Change Password)' }}
                    </h3>
                    <LockOutlined class="text-xl text-slate-400" />
                </div>
                <div class="p-8">
                    <UpdatePasswordForm class="max-w-xl" />
                </div>
            </div>

            <!-- 🛡️ 2FA Section -->
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">
                        {{ t('two_factor_auth') || 'ផ្ទៀងផ្ទាត់ ២ ជាន់ (Two-Factor Authentication)' }}
                    </h3>
                    <SecurityScanOutlined class="text-xl text-slate-400" />
                </div>
                <div class="p-8">
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-6 p-6 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                        <div class="space-y-1 text-center sm:text-left">
                            <h4 class="text-base font-black text-slate-900 dark:text-white m-0">Email 2FA</h4>
                            <p class="text-sm text-slate-500 dark:text-slate-400 m-0">
                                ទទួលបានលេខកូដ OTP តាមអ៊ីមែលរាល់ពេលចូលប្រើប្រាស់។
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-xs font-bold uppercase tracking-widest text-slate-400" :class="{ 'text-emerald-500': record.two_factor_enabled }">
                                {{ record.two_factor_enabled ? 'Enabled' : 'Disabled' }}
                            </span>
                            <a-switch 
                                :checked="record.two_factor_enabled" 
                                :loading="isProcessing"
                                @change="toggleTwoFactor"
                                checked-children="បាទ" 
                                un-checked-children="ទេ" 
                            />
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </ProfileLayout>
</template>

<style scoped>
</style>






