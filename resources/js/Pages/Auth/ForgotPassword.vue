<script setup>
import { useI18n } from 'vue-i18n'
import { Head, useForm, Link } from '@inertiajs/vue3'
import { Alert, theme, message } from 'ant-design-vue' // 💡 ថែម message
import Theme from '@/Layouts/Common/Theme.vue'
import { watch } from 'vue' // 💡 ថែម watch
import { 
    MailOutlined, 
    ArrowLeftOutlined,
    KeyOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    status: String,
})

const form = useForm({
    email: '',
})

// 💡 តាមដានបើ Laravel ផ្ញើ Status ជោគជ័យមក ឱ្យលោតផ្ទាំងបៃតងភ្លាម
watch(() => props.status, (newStatus) => {
    if (newStatus) {
        message.success(newStatus)
    }
})

const submit = () => {
    form.clearErrors()
    
    // 💡 ប្រើ route('password.email') ដើម្បីរុញទៅកាន់ store() របស់ PasswordResetLinkController
    form.post(route('password.request'), {
        onSuccess: () => {
            form.reset('email') // ផ្ញើជោគជ័យ សម្អាតប្រអប់ Input
        },
        onError: (errors) => {
            // បើមាន Error ពី Backend ឱ្យលោត Toast ក្រហមប្រាប់ភ្លាម
            if (errors.email) {
                message.error(errors.email)
            }
        }
    })
}
</script>

<template>
  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#141414]">
    <Head :title="t('forgot_password')" />

    <div class="w-full max-w-md h-full md:h-auto z-10 bg-white bg-slate-50 dark:bg-[#141414] md:border p-8 md:p-12 text-center flex flex-col justify-center">
      
      <div class="mb-8 flex justify-center">
        <div>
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
        class="mb-8 text-left border-none bg-green-50 dark:bg-green-900/20 text-green-600 dark:text-green-400" 
        :style="{ borderRadius: token.borderRadiusLG + 'px' }"
      />

      <a-form layout="vertical" @submit.prevent="submit">
        <a-form-item 
          :validate-status="form.errors.email ? 'error' : undefined" 
          :help="form.errors.email"
          class="mb-8"
        >
          <template #label>
      អ៊ីមែល (Email Address)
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
            :loading="form.processing"
        >
           {{ t('send_request') }}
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
