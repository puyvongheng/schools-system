<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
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

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#0f172a]">
    <Head title="Email Verification" />

    <!-- Animated Background Blobs -->
    <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-[#2d9bd9]/10 rounded-full blur-[120px] animate-pulse"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-[#253982]/10 rounded-full blur-[120px] animate-pulse" style="animation-delay: 2s;"></div>

    <!-- Top Navigation -->
    <div class="absolute top-6 right-6 z-50 flex items-center gap-4">
      <Theme />
    </div>

    <div 
        class="w-full max-w-md h-full md:h-auto z-10 bg-white md:bg-white/70 dark:bg-slate-900 dark:md:bg-slate-900/70 backdrop-blur-xl rounded-none shadow-2xl overflow-hidden md:border border-none border-white/20 dark:md:border-slate-700/50 p-8 md:p-12 text-center flex flex-col justify-center"
        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
    >
      
      <div class="mb-8 flex justify-center">
        <div 
            class="p-4 bg-white dark:bg-slate-800 shadow-xl border border-slate-100 dark:border-slate-700"
            :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }"
        >
          <img 
            src="/img/logo/logo.png" 
            alt="NMU Logo" 
            class="w-20 h-20 object-cover" 
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
          />
        </div>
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
            style="background: linear-gradient(135deg, #2d9bd9 0%, #253982 100%);"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            :loading="form.processing"
            @click="submit"
        >
            <span class="text-lg font-bold">ផ្ញើអ៊ីមែលផ្ទៀងផ្ទាត់ម្តងទៀត</span>
            <SendOutlined class="text-xl group-hover:translate-x-1 group-hover:-translate-y-1 transition-transform" />
        </a-button>

        <Link :href="route('logout')" method="post" as="button" class="w-full">
          <a-button type="link" class="text-slate-400 hover:text-red-500 transition-colors flex items-center justify-center gap-2 mx-auto">
            <LogoutOutlined />
            <span>ចាកចេញ (Log Out)</span>
          </a-button>
        </Link>
      </div>
    </div>

    <!-- Footer Credit -->
    <div class="absolute bottom-6 text-center text-slate-400 text-xs tracking-widest uppercase">
      © {{ new Date().getFullYear() }} National Meanchey University.
    </div>
  </div>
</template>

<style scoped>
:deep(.ant-alert-icon) {
  @apply text-green-500;
}
</style>






