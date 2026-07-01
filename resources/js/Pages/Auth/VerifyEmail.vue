<script setup>
import { computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Alert, theme } from 'ant-design-vue';
import Theme from '@/Layouts/Common/Theme.vue';
import { 
    MailOutlined, 
    LogoutOutlined,
    SendOutlined
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const logout = () => {
    router.post(route('logout'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#0f172a]">
    <Head title="Email Verification" />


    <!-- Top Navigation -->
    <div class="absolute top-6 right-6 z-50 flex items-center gap-4">
      <Theme />
    </div>

    <div 
    >
      
      <div class="mb-8 flex justify-center">
        >
          <img 
            src="/img/logo/logo.png" 
            alt="NMU Logo" 
            class="w-20 h-20 object-cover" 
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
          />
      </div>

      <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800 dark:text-white mb-4">ផ្ទៀងផ្ទាត់អ៊ីមែល</h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">
          សូមអរគុណសម្រាប់ការចុះឈ្មោះ! មុននឹងចាប់ផ្តើម សូមផ្ទៀងផ្ទាត់អាសយដ្ឋានអ៊ីមែលរបស់អ្នកដោយចុចលើតំណភ្ជាប់ដែលយើងទើបតែបានផ្ញើទៅកាន់អ្នក។
        </p>
      </div>

      <a-alert 
        v-if="verificationLinkSent" 
        type="success" 
        show-icon 
        class="mb-8 text-left border-none bg-green-50 dark:bg-green-900/20"
        :style="{ borderRadius: token.borderRadiusLG + 'px' }"
      >
        <template #message>
          <span class="text-green-600 dark:text-green-400 font-medium">តំណភ្ជាប់ផ្ទៀងផ្ទាត់ថ្មីត្រូវបានផ្ញើទៅកាន់អ៊ីមែលរបស់អ្នកហើយ។</span>
        </template>
      </a-alert>

      <div class="space-y-4">
        <a-button 
            type="primary" 
            block 
            size="large" 
            class="h-14 border-none shadow-lg shadow-[#2d9bd9]/20 hover:shadow-[#2d9bd9]/40 flex items-center justify-center gap-2 group transition-all"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            :loading="form.processing"
            @click="submit"
        >
            <span class="text-lg font-bold">ផ្ញើអ៊ីមែលផ្ទៀងផ្ទាត់ម្តងទៀត</span>
            <SendOutlined class="text-xl group-hover:translate-x-1 group-hover:-translate-y-1 transition-transform" />
        </a-button>

        <a-button 
            type="default" 
            block 
            size="large" 
            class="h-14 flex items-center justify-center gap-2 border-slate-200 dark:border-slate-700 hover:text-red-500 dark:hover:text-red-400 group transition-all"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            @click="logout"
        >
            <span class="text-lg font-bold text-slate-700 dark:text-slate-200 group-hover:text-red-500 dark:group-hover:text-red-400">ចាកចេញ</span>
        </a-button>

      </div>
    </div>

 
  </div>
</template>




