<template>
  <ProfileLayout :title="t('authentication')" :subTitle="t('manage_auth_desc') || 'Secure your account with a strong password and 2FA'">
    <!-- ប្រើ a-row ជំនួស a-space ដើម្បីចែក Layout ឆ្វេង-ស្តាំ -->
    <a-row :gutter="[24, 24]">
      
      <!-- 🔐 Change Password Section (ខាងឆ្វេង - ទំហំ 12/24 នៅលើ screen ធំ) -->
      <a-col :xs="24" :lg="12">
        <a-card style="height: 100%;">
          <template #title>
            <a-typography-title :level="4" style="margin: 0;">
              {{ t('change_password') || 'ប្តូរពាក្យសម្ងាត់ (Change Password)' }}
            </a-typography-title>
          </template>
          <template #extra>
            <LockOutlined style="font-size: 20px; opacity: 0.45;" />
          </template>
          
          <UpdatePasswordForm style="width: 100%;" />
        </a-card>
      </a-col>

      <!-- 🛡️ 2FA Section (ខាងស្តាំ - ទំហំ 12/24 នៅលើ screen ធំ) -->
      <a-col :xs="24" :lg="12">
        <a-card style="height: 100%;">
          <template #title>
            <a-typography-title :level="4" style="margin: 0;">
              {{ t('two_factor_auth') || 'ផ្ទៀងផ្ទាត់ ២ ជាន់ (Two-Factor Authentication)' }}
            </a-typography-title>
          </template>
          <template #extra>
            <SecurityScanOutlined style="font-size: 20px; opacity: 0.45;" />
          </template>

          <div :style="statusBoxStyle">
            <a-row type="flex" justify="space-between" align="middle" :gutter="[16, 16]" style="width: 100%;">
              <a-col :xs="24" :sm="16">
                <a-space direction="vertical" size="small">
                  <a-typography-title :level="5" style="margin: 0;">Email 2FA</a-typography-title>
                  <a-typography-paragraph type="secondary" style="margin: 0;">
                    ទទួលបានលេខកូដ OTP តាមអ៊ីមែលរាល់ពេលចូលប្រើប្រាស់។
                  </a-typography-paragraph>
                </a-space>
              </a-col>
              
              <a-col :xs="24" :sm="8" style="display: flex; justify-content: flex-end; align-items: center;">
                <a-space size="middle">
                  <a-typography-text :type="record.two_factor_enabled ? 'success' : 'secondary'" style="font-size: 12px; font-weight: bold;">
                    {{ record.two_factor_enabled ? 'Enabled' : 'Disabled' }}
                  </a-typography-text>
                  <a-switch 
                    :checked="record.two_factor_enabled" 
                    :loading="isProcessing"
                    @change="toggleTwoFactor"
                    checked-children="បាទ" 
                    un-checked-children="ទេ" 
                  />
                </a-space>
              </a-col>
            </a-row>
          </div>
        </a-card>
      </a-col>

    </a-row>
  </ProfileLayout>
</template>

<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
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

