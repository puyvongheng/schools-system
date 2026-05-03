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

        <a-space direction="vertical" :size="24" style="width: 100%;">
            <!-- 🔐 Change Password Section -->
            <a-card :bordered="false" :title="t('change_password') || 'ប្តូរពាក្យសម្ងាត់ (Change Password)'">
                <template #extra><LockOutlined /></template>
                <UpdatePasswordForm class="max-w-xl" />
            </a-card>

            <!-- 🛡️ 2FA Section -->
            <a-card :bordered="false" :title="t('two_factor_auth') || 'ផ្ទៀងផ្ទាត់ ២ ជាន់ (Two-Factor Authentication)'">
                <template #extra><SecurityScanOutlined /></template>
                <a-row justify="space-between" align="middle" 
                    :style="{ padding: '16px', borderRadius: '12px', background: token.colorFillQuaternary }">
                    <a-col>
                        <a-space direction="vertical" :size="2">
                            <a-typography-text strong>Email 2FA</a-typography-text>
                            <a-typography-text type="secondary" style="font-size: 13px;">
                                ទទួលបានលេខកូដ OTP តាមអ៊ីមែលរាល់ពេលចូលប្រើប្រាស់។
                            </a-typography-text>
                        </a-space>
                    </a-col>
                    <a-col>
                        <a-switch 
                            :checked="record.two_factor_enabled" 
                            :loading="isProcessing"
                            @change="toggleTwoFactor"
                            checked-children="បាទ" 
                            un-checked-children="ទេ" 
                        />
                    </a-col>
                </a-row>
            </a-card>
        </a-space>
    </ProfileLayout>
</template>
