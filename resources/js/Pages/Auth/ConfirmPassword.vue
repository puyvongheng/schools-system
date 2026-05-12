<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import Theme from '@/Layouts/Common/Theme.vue'
import { 
    LockOutlined, 
    ShieldOutlined,
    CheckCircleOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const form = useForm({
    password: '',
})

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    })
}
</script>

<template>
  <div class="min-h-screen relative overflow-hidden flex items-center justify-center p-4 bg-slate-50 dark:bg-[#0f172a]">
    <Head title="Confirm Password" />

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
        <h1 class="text-3xl font-bold text-slate-800 dark:text-white mb-4">តំបន់សុវត្ថិភាព</h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">
          នេះគឺជាតំបន់សុវត្ថិភាពរបស់កម្មវិធី។ សូមបញ្ជាក់លេខសម្ងាត់របស់អ្នកមុននឹងបន្ត។
        </p>
      </div>

      <a-form layout="vertical" @submit.prevent="submit">
        <a-form-item 
          :validate-status="form.errors.password ? 'error' : ''" 
          :help="form.errors.password"
          class="mb-8"
        >
          <template #label>
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">លេខសម្ងាត់ (Password)</span>
          </template>
          <a-input-password 
            v-model:value="form.password" 
            size="large" 
            placeholder="••••••••" 
            class="custom-input"
            autofocus
          >
            <template #prefix>
              <LockOutlined class="text-slate-400" />
            </template>
          </a-input-password>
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
            <span class="text-lg font-bold">បញ្ជាក់ (Confirm)</span>
            <CheckCircleOutlined class="text-xl group-hover:scale-110 transition-transform" />
        </a-button>
      </a-form>
    </div>

    <!-- Footer Credit -->
    <div class="absolute bottom-6 text-center text-slate-400 text-xs tracking-widest uppercase">
      © {{ new Date().getFullYear() }} National Meanchey University.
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
</style>







