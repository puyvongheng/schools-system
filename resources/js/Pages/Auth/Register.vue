<script setup lang="ts">
import { useForm, Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import Theme from '@/Layouts/Common/Theme.vue';
import { 
    UserOutlined, 
    MailOutlined,
    LockOutlined, 
    UserAddOutlined, 
    ArrowLeftOutlined,
    GlobalOutlined
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#0f172a]">
    <Head :title="t('register')" />

    <!-- Animated Background Blobs -->
    <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-[#2d9bd9]/10 rounded-full blur-[120px] animate-pulse"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-[#253982]/10 rounded-full blur-[120px] animate-pulse" style="animation-delay: 2s;"></div>

    <!-- Top Navigation -->
    <div class="absolute top-6 right-6 z-50 flex items-center gap-4">
      <Theme />
    </div>

    <div 
        class="w-full max-w-5xl h-full md:h-auto md:max-h-[90vh] z-10 flex flex-col md:flex-row bg-white md:bg-white/70 dark:bg-slate-900 dark:md:bg-slate-900/70 backdrop-blur-xl rounded-none md:shadow-2xl overflow-hidden md:border border-none border-white/20 dark:md:border-slate-700/50"
        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
    >
      
      <!-- Left Side: Brand & Visuals -->
      <div class="hidden md:flex md:w-[45%] bg-gradient-to-br from-[#253982] via-[#1e2e6b] to-[#2d9bd9] p-12 relative overflow-hidden flex-col justify-between text-white">
        <!-- Abstract Decoration -->
        <div class="absolute top-0 left-0 w-full h-full opacity-10">
          <div class="absolute -top-24 -left-24 w-64 h-64 border-[40px] border-white rounded-full"></div>
          <div class="absolute -bottom-24 -right-24 w-96 h-96 border-[60px] border-white rounded-full"></div>
        </div>

        <div class="relative z-10">
          <div class="flex items-center gap-3 mb-8">
            <div 
                class="bg-white p-1 shadow-lg"
                :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            >
                <img 
                    src="/img/logo/logo.png" 
                    alt="NMU Logo" 
                    class="w-16 h-16 object-cover"
                    :style="{ borderRadius: token.borderRadius + 'px' }"
                />
            </div>
            <div>
                <h2 class="text-xl font-bold leading-tight">NMU</h2>
                <p class="text-[10px] uppercase tracking-widest opacity-70">Portal System</p>
            </div>
          </div>

          <div class="space-y-6">
            <h1 class="text-4xl font-extrabold leading-tight">
              បង្កើតគណនី<br/><span class="text-[#facc15]">ថ្មីរបស់អ្នក</span>
            </h1>
            <p class="text-lg opacity-80 font-light leading-relaxed">
              ចូលរួមជាមួយពួកយើង ដើម្បីគ្រប់គ្រងការងាររបស់អ្នកបានយ៉ាងងាយស្រួល និងប្រសិទ្ធភាព។
            </p>
          </div>
        </div>

        <div class="relative z-10">
          <div 
            class="flex gap-4 items-center p-4 bg-white/10 backdrop-blur-md border border-white/10"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
          >
            <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
              <GlobalOutlined class="text-xl" />
            </div>
            <div>
              <p class="text-xs opacity-70">Official Website</p>
              <p class="text-sm font-medium">www.nmu.edu.kh</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Side: Register Form -->
      <div class="w-full md:w-[55%] p-8 md:p-12 flex flex-col justify-center overflow-y-auto">
        <div class="max-w-md mx-auto w-full">
          <!-- Mobile Logo -->
          <div class="flex md:hidden justify-center mb-6">
            <img 
                src="/img/logo/logo.png" 
                alt="Logo" 
                class="w-16 h-16 shadow-xl" 
                :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            />
          </div>

          <div class="mb-8 text-center md:text-left">
            <h2 class="text-3xl font-bold text-slate-800 dark:text-white mb-2">{{ t('register') }}</h2>
            <p class="text-slate-500 dark:text-slate-400">បំពេញព័ត៌មានខាងក្រោមដើម្បីចុះឈ្មោះ</p>
          </div>

          <a-form layout="vertical" @submit.prevent="submit" class="register-form">
            
            <a-form-item 
              :validate-status="form.errors.name ? 'error' : ''" 
              :help="form.errors.name"
              class="mb-4"
            >
              <template #label>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">ឈ្មោះពេញ (Full Name)</span>
              </template>
              <a-input v-model:value="form.name" size="large" placeholder="John Doe" class="custom-input">
                <template #prefix><UserOutlined class="text-slate-400" /></template>
              </a-input>
            </a-form-item>

            <a-form-item 
              :validate-status="form.errors.email ? 'error' : ''" 
              :help="form.errors.email"
              class="mb-4"
            >
              <template #label>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">អ៊ីមែល (Email Address)</span>
              </template>
              <a-input v-model:value="form.email" size="large" placeholder="example@nmu.edu.kh" class="custom-input">
                <template #prefix><MailOutlined class="text-slate-400" /></template>
              </a-input>
            </a-form-item>

            <a-row :gutter="16">
              <a-col :xs="24" :sm="12">
                <a-form-item 
                  :validate-status="form.errors.password ? 'error' : ''" 
                  :help="form.errors.password"
                  class="mb-4"
                >
                  <template #label>
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">លេខសម្ងាត់</span>
                  </template>
                  <a-input-password v-model:value="form.password" size="large" placeholder="••••••••" class="custom-input">
                    <template #prefix><LockOutlined class="text-slate-400" /></template>
                  </a-input-password>
                </a-form-item>
              </a-col>

              <a-col :xs="24" :sm="12">
                <a-form-item 
                  :validate-status="form.errors.password_confirmation ? 'error' : ''" 
                  :help="form.errors.password_confirmation"
                  class="mb-4"
                >
                  <template #label>
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">បញ្ជាក់លេខសម្ងាត់</span>
                  </template>
                  <a-input-password v-model:value="form.password_confirmation" size="large" placeholder="••••••••" class="custom-input">
                    <template #prefix><LockOutlined class="text-slate-400" /></template>
                  </a-input-password>
                </a-form-item>
              </a-col>
            </a-row>

            <a-button
              type="primary"
              block
              size="large"
              html-type="submit"
              :loading="form.processing"
              class="h-14 border-none shadow-lg shadow-[#2d9bd9]/20 hover:shadow-[#2d9bd9]/40 flex items-center justify-center gap-2 group transition-all mt-4"
              style="background: linear-gradient(135deg, #2d9bd9 0%, #253982 100%);"
              :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            >
              <span class="text-lg font-bold">{{ t('register') }}</span>
              <UserAddOutlined class="text-xl group-hover:scale-110 transition-transform" />
            </a-button>

            <div class="mt-8 flex flex-col items-center gap-4">
                <a-typography-text type="secondary" class="text-sm">
                  {{ t('already_registered') }}
                  <Link :href="route('login')" class="font-bold text-[#2d9bd9] hover:text-[#253982] transition-colors ml-1">
                    {{ t('login') }}
                  </Link>
                </a-typography-text>

                <Link href="/">
                  <a-button type="link" size="small" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 flex items-center gap-2">
                    <ArrowLeftOutlined />
                    {{ t('back') }}
                  </a-button>
                </Link>
            </div>
          </a-form>
        </div>
      </div>
    </div>

    <!-- Footer Credit -->
    <div class="absolute bottom-6 text-center text-slate-400 text-xs tracking-widest uppercase">
      © {{ new Date().getFullYear() }} National Meanchey University. All rights reserved.
    </div>
  </div>
</template>

<style scoped>
:deep(.custom-input) {
  @apply border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/50 transition-all duration-300;
  border-radius: v-bind('token.borderRadiusLG + "px"') !important;
}

:deep(.custom-input:hover) {
  @apply border-[#2d9bd9];
}

:deep(.custom-input:focus),
:deep(.custom-input-focused) {
  @apply border-[#2d9bd9] ring-4 ring-[#2d9bd9]/10 bg-white dark:bg-slate-900;
}

:deep(.ant-form-item-label) {
  @apply pb-1;
}

/* Custom Scrollbar for dark mode */
.dark ::-webkit-scrollbar {
  width: 8px;
}
.dark ::-webkit-scrollbar-track {
  background: #0f172a;
}
.dark ::-webkit-scrollbar-thumb {
  background: #334155;
  border-radius: 4px;
}
.dark ::-webkit-scrollbar-thumb:hover {
  background: #475569;
}
</style>






