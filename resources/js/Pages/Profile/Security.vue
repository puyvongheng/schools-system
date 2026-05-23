<template>
  <ProfileLayout :title="t('authentication')" :subTitle="t('manage_auth_desc') || 'Secure your account with a strong password and 2FA'">
    <!-- ប្រើ a-row ជំនួស a-space ដើម្បីចែក Layout ឆ្វេង-ស្តាំ -->
    <a-row :gutter="[24, 24]">
      
      <!-- 🔐 Change Password Section -->
      <a-col :xs="24" :lg="24">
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
} from '@ant-design/icons-vue';
import { router } from '@inertiajs/vue3';
import { message, theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();

const props = defineProps({
    record: Object,
});




</script>

