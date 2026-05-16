<script setup>
import { useI18n } from 'vue-i18n'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Alert, theme } from 'ant-design-vue'
import Theme from '@/Layouts/Common/Theme.vue'
import { 
    UserOutlined, 
    LockOutlined, 
    LoginOutlined, 
    ArrowLeftOutlined,
    UserAddOutlined,
    GlobalOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

defineProps({
    canResetPassword: Boolean,
    status: String,
})

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    })
}

// Dynamic brand colors
const brandPrimary = '#2d9bd9'
const brandSecondary = '#253982'
</script>

<template>
  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#0f172a]">
    <Head :title="t('login')" />

    
    <!-- Animated Background Blobs -->
    <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-[#2d9bd9]/10 rounded-full blur-[120px] animate-pulse"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-[#253982]/10 rounded-full blur-[120px] animate-pulse" style="animation-delay: 2s;"></div>


    

    <div 
        class="w-full max-w-5xl h-full md:max-h-[720px] z-10 flex flex-col md:flex-row md:border md:bg-white/80 dark:bg-slate-900 dark:md:bg-slate-900/80 backdrop-blur-2xl rounded-none md:border border-white/20 dark:md:border-slate-700/50 border-none overflow-hidden"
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
                <a-typography-title :level="2" class="!text-xl !font-bold !leading-tight !m-0 !text-white">NMU</a-typography-title>
                <a-typography-paragraph class="!text-[10px] !uppercase !tracking-widest !opacity-70 !m-0 !text-white/70">Portal System</a-typography-paragraph>
            </div>
          </div>

          <div class="space-y-6">
            <a-typography-title :level="1" class="!text-white">
              សាកលវិទ្យាល័យ
                           <a-typography-title  :level="1"class="!text-[#facc15]">ជាតិមានជ័យ</a-typography-title>

            </a-typography-title>

            <a-typography-paragraph class="!text-lg !opacity-80 !font-light !leading-relaxed !m-0 !text-white/80">
              National Meanchey University — ឆ្ពោះទៅរកឧត្តមភាពក្នុងការអប់រំ និងការស្រាវជ្រាវ។
            </a-typography-paragraph>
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
              <a-typography-paragraph class="!text-xs !opacity-70 !m-0 !text-white/70">Official Website</a-typography-paragraph>
              <a-typography-paragraph class="!text-sm !font-medium !m-0 !text-white">www.nmu.edu.kh</a-typography-paragraph>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Side: Login Form -->
      <div class="w-full md:w-[55%] p-8 md:p-12 lg:p-16 flex flex-col justify-center overflow-y-auto">
        <div class="max-w-md mx-auto w-full">
          <!-- Mobile Logo -->
          <div class="flex md:hidden justify-center mb-8">
            <img 
                src="/img/logo/logo.png" 
                alt="Logo" 
                class="w-20 h-20 shadow-xl" 
                :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            />
          </div>

          <div class="mb-8">
            <a-typography-title :level="2" class="!text-3xl !font-extrabold !text-slate-800 dark:!text-white !mb-2 !tracking-tight">{{ t('login') }}</a-typography-title>
            <a-typography-paragraph class="!text-slate-500 dark:!text-slate-400 !text-sm !m-0">សូមបញ្ចូលគណនីរបស់អ្នកដើម្បីបន្ត</a-typography-paragraph>
          </div>

          <a-form layout="vertical" @submit.prevent="submit" class="login-form">
            <a-alert 
                v-if="status" 
                type="success" 
                :message="status" 
                show-icon 
                class="mb-6" 
                :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            />

            <a-form-item 
              :validate-status="form.errors.email ? 'error' : ''" 
              :help="form.errors.email"
              class="mb-4"
            >
              <template #label>
            អ៊ីមែល (Email)
              </template>
              <a-input 
                v-model:value="form.email" 
                size="large" 
                placeholder="example@nmu.edu.kh" 
                class="custom-input"
              >
                <template #prefix>
                  <UserOutlined class="text-slate-400" />
                </template>
              </a-input>
            </a-form-item>

            <a-form-item 
              :validate-status="form.errors.password ? 'error' : ''" 
              :help="form.errors.password"
              class="mb-6"
            >
              <template #label>
      លេខសម្ងាត់ (Password)
              </template>
              <a-input-password 
                v-model:value="form.password" 
                size="large" 
                placeholder="••••••••" 
                class="custom-input"
              >
                <template #prefix>
                  <LockOutlined class="text-slate-400" />
                </template>
              </a-input-password>
            </a-form-item>

            <div class="flex items-center justify-between mb-6">
              <a-checkbox v-model:checked="form.remember" class="dark:text-slate-400">
                {{ t('remember_me') }}
              </a-checkbox>
              <Link v-if="canResetPassword" :href="route('password.request')" class="text-sm text-[#2d9bd9] hover:text-[#253982] transition-colors">
                {{ t('forgot_password') }}?
              </Link>
            </div>

            <a-button
              type="primary"
              block
              size="large"
              html-type="submit"
              :loading="form.processing"
              class="h-14 border-none shadow-lg shadow-[#2d9bd9]/20 hover:shadow-[#2d9bd9]/40 flex items-center justify-center gap-2 group transition-all"
              style="background: linear-gradient(135deg, #2d9bd9 0%, #253982 100%);"
              :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            >
              <a-typography-text class="!text-lg !font-bold !text-white">{{ t('login') }}</a-typography-text>
            </a-button>

         
          </a-form>
        </div>
      </div>
    </div>

  
  </div>
  
</template>

<style scoped>
:deep(.custom-input) {
  border-radius: v-bind('token.borderRadiusLG + "px"') !important;
}
</style>
