<script setup>
import { useI18n } from 'vue-i18n'
import { Head, useForm, Link } from '@inertiajs/vue3'
import { Alert, theme } from 'ant-design-vue'
import Theme from '@/Layouts/Common/Theme.vue'
import { 
    MailOutlined, 
    ArrowLeftOutlined,
    KeyOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

defineProps({
    status: String,
})

const form = useForm({
    email: '',
})

const submit = () => {
    form.post('/forgot-password')
}
</script>

<template>
  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#0f172a]">
    <Head :title="t('forgot_password')" />

    <!-- Animated Background Blobs -->
    <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-[#2d9bd9]/10 rounded-full blur-[120px] animate-pulse"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-[#253982]/10 rounded-full blur-[120px] animate-pulse" style="animation-delay: 2s;"></div>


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
        <h1 class="text-3xl font-bold text-slate-800 dark:text-white mb-4">{{ t('forgot_password') }}</h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">
          {{ t('forgot_password_desc') }}
        </p>
      </div>

      <a-alert 
        v-if="status" 
        type="success" 
        :message="status" 
        show-icon 
        class="mb-8 text-left border-none bg-green-50 dark:bg-green-900/20" 
        :style="{ borderRadius: token.borderRadiusLG + 'px' }"
      />

      <a-form layout="vertical" @submit.prevent="submit">
        <a-form-item 
          :validate-status="form.errors.email ? 'error' : ''" 
          :help="form.errors.email"
          class="mb-8"
        >
          <template #label>
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">អ៊ីមែល (Email Address)</span>
          </template>
          <a-input 
            v-model:value="form.email" 
            size="large" 
            placeholder="example@nmu.edu.kh" 
            class="custom-input"
          >
            <template #prefix>
              <MailOutlined class="text-slate-400" />
            </template>
          </a-input>
        </a-form-item>

        <a-button 
            type="primary" 
            block 
            size="large" 
            html-type="submit"
            class="h-14 border-none shadow-lg shadow-[#2d9bd9]/20 hover:shadow-[#2d9bd9]/40 flex items-center justify-center gap-2 group transition-all"
            style="background: linear-gradient(135deg, #2d9bd9 0%, #253982 100%);"
            :style="{ borderRadius: token.borderRadiusLG + 'px' }"
            :loading="form.processing"
        >
            <span class="text-lg font-bold">{{ t('send_request') }}</span>
            <KeyOutlined class="text-xl group-hover:rotate-12 transition-transform" />
        </a-button>

        <div class="mt-10 flex flex-col items-center gap-4">
            <Link :href="route('login')">
              <a-button type="link" size="small" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 flex items-center gap-2">
                <ArrowLeftOutlined />
                {{ t('back_to_login') }}
              </a-button>
            </Link>
        </div>
      </a-form>
    </div>


  </div>
</template>

<style scoped>
:deep(.custom-input) {
  border-radius: v-bind('token.borderRadiusLG + "px"') !important;
}
</style>




