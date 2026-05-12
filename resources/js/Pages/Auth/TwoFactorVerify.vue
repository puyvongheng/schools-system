<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { message, theme } from 'ant-design-vue'
import { SafetyCertificateTwoTone, ArrowLeftOutlined, SendOutlined } from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import Theme from '@/Layouts/Common/Theme.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    email: String,
    remember: Boolean,
})

const form = useForm({
    email: props.email,
    code: '',
    remember: props.remember,
})

const submit = () => {
    form.post(route('two-factor.verify'), {
        onFinish: () => form.reset('code'),
        onError: () => {
            if (form.errors.code) {
                message.error(form.errors.code)
            }
        }
    })
}
</script>

<template>
  <div class="min-h-screen relative overflow-hidden flex items-center justify-center p-4 bg-slate-50 dark:bg-[#0f172a]">
    <Head title="2FA Verification" />

    <!-- Animated Background Blobs -->
    <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-[#2d9bd9]/10 rounded-full blur-[120px] animate-pulse"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-[#253982]/10 rounded-full blur-[120px] animate-pulse" style="animation-delay: 2s;"></div>

    <!-- Top Navigation -->
    <div class="absolute top-6 right-6 z-50 flex items-center gap-4">
      <Theme />
    </div>

    <div 
        class="w-full max-w-md z-10 bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl shadow-2xl overflow-hidden border border-white/20 dark:border-slate-700/50 p-8 md:p-12 text-center"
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
        <h1 class="text-3xl font-bold text-slate-800 dark:text-white mb-4">ផ្ទៀងផ្ទាត់សុវត្ថិភាព</h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">
          យើងបានផ្ញើលេខកូដ ៦ ខ្ទង់ទៅកាន់អ៊ីមែលរបស់អ្នក៖ <br><strong class="text-slate-800 dark:text-slate-200">{{ email }}</strong>
        </p>
      </div>

      <a-form layout="vertical" @submit.prevent="submit">
        <a-form-item 
          :validate-status="form.errors.code ? 'error' : ''" 
          :help="form.errors.code"
          class="mb-8"
        >
          <template #label>
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">លេខកូដផ្ទៀងផ្ទាត់ (Verification Code)</span>
          </template>
          <a-input 
            v-model:value="form.code" 
            size="large" 
            class="otp-input custom-input" 
            placeholder="000000"
            maxlength="6"
            autofocus
          />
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
            <span class="text-lg font-bold">បញ្ជាក់ (Verify)</span>
            <SafetyCertificateTwoTone two-tone-color="#fff" class="text-xl" />
        </a-button>

        <div class="mt-10 flex flex-col items-center gap-4">
            <p class="text-sm text-slate-500">មិនបានទទួលលេខកូដ? 
                <a href="#" @click.prevent="submit" class="font-bold text-[#2d9bd9] hover:text-[#253982] transition-colors flex items-center justify-center gap-1 mt-2">
                    <SendOutlined /> ផ្ញើម្តងទៀត
                </a>
            </p>
        </div>
      </a-form>
    </div>

    <!-- Footer Credit -->
    <div class="absolute bottom-6 text-center text-slate-400 text-xs tracking-widest uppercase">
      © {{ new Date().getFullYear() }} National Meanchey University.
    </div>
  </div>
</template>

<style scoped>
.otp-input {
    text-align: center;
    font-size: 28px;
    letter-spacing: 12px;
    font-weight: 800;
    height: 70px !important;
}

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
</style>







