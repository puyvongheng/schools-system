<script setup>
import { useI18n } from 'vue-i18n'
import { Head, useForm, Link } from '@inertiajs/vue3'
import { Alert, theme, message } from 'ant-design-vue'
import { ref } from 'vue'
import { 
    LockOutlined, 
    MailOutlined,
    SaveOutlined,
    ArrowLeftOutlined,
    KeyOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    email: String,
    token: String,
    status: String,
})

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
})

// 💡 Ref សម្រាប់ទុកចាប់សារ Error បង្ហាញលើ UI ដោយផ្ទាល់
const clientErrors = ref({
    password: '',
    password_confirmation: ''
})

// 💡 មុខងារបង្កើតពាក្យសម្ងាត់ដោយស្វ័យប្រវត្តិតាមលក្ខខណ្ឌ
const generatePassword = () => {
    const length = 12
    const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'
    const lowercase = 'abcdefghijklmnopqrstuvwxyz'
    const numbers = '0123456789'
    const symbols = '!@#$%^&*()'
    
    // ធានាថាមានយ៉ាងហោចណាស់មួយតួអក្សរពីក្រុមនីមួយៗ
    let password = ''
    password += uppercase[Math.floor(Math.random() * uppercase.length)]
    password += lowercase[Math.floor(Math.random() * lowercase.length)]
    password += numbers[Math.floor(Math.random() * numbers.length)]
    password += symbols[Math.floor(Math.random() * symbols.length)]
    
    const allChars = uppercase + lowercase + numbers + symbols
    for (let i = password.length; i < length; i++) {
        password += allChars[Math.floor(Math.random() * allChars.length)]
    }
    
    // ច្របល់ពាក្យសម្ងាត់ឱ្យរញ៉េរញ៉ៃ
    password = password.split('').sort(() => 0.5 - Math.random()).join('')
    
    form.password = password
    form.password_confirmation = password
    
    // សម្អាត Error
    clientErrors.value.password = ''
    clientErrors.value.password_confirmation = ''
    
    message.success('ពាក្យសម្ងាត់ត្រូវបានបង្កើត និងបំពេញដោយជោគជ័យ!')
}

const submit = () => {
    // 1. សម្អាត Error ចាស់ៗចោលមុន
    clientErrors.value.password = ''
    clientErrors.value.password_confirmation = ''
    form.clearErrors()

    // 2. 💡 ដំណើរការការឆែកលក្ខខណ្ឌ (Validation) ផ្ទាល់ខ្លួន
    if (!form.password) {
        clientErrors.value.password = 'សូមបញ្ចូលពាក្យសម្ងាត់ថ្មីរបស់អ្នក'
        message.error(clientErrors.value.password)
        return
    }
    if (form.password.length < 8) {
        clientErrors.value.password = 'ពាក្យសម្ងាត់ត្រូវតែមានយ៉ាងហោចណាស់ 8 តួអក្សរ'
        message.error(clientErrors.value.password)
        return
    }
    
    // 💡 ដំណោះស្រាយ៖ ប្តូរពី value មកជា form.password និងប្តូរពី Promise.reject មកដាក់ចូល clientErrors វិញ
    if (form.password.toLowerCase() === form.email.toLowerCase()) {
        clientErrors.value.password = 'ពាក្យសម្ងាត់មិនអាចដូចគ្នាទៅនឹងអ៊ីមែលបានទេ!'
        message.error(clientErrors.value.password)
        return
    }
    
    // ឆែករកនិមិត្តសញ្ញាពិសេស
    const symbolRegex = /[!@#$%^&*(),.?":{}|<>]/
    if (!symbolRegex.test(form.password)) {
        clientErrors.value.password = 'ពាក្យសម្ងាត់ត្រូវតែមាននិមិត្តសញ្ញាពិសេសយ៉ាងហោចណាស់ 1 (ឧទាហរណ៍៖ @, #, $, %)'
        message.error(clientErrors.value.password)
        return
    }

    if (!form.password_confirmation) {
        clientErrors.value.password_confirmation = 'សូមបញ្ចូលការបញ្ជាក់ពាក្យសម្ងាត់'
        message.error(clientErrors.value.password_confirmation)
        return
    }
    if (form.password !== form.password_confirmation) {
        clientErrors.value.password_confirmation = 'ពាក្យសម្ងាត់បញ្ជាក់មិនត្រូវគ្នាជាមួយពាក្យសម្ងាត់ថ្មីទេ'
        message.error(clientErrors.value.password_confirmation)
        return
    }

    // 3. បើត្រឹមត្រូវគ្រប់លក្ខខណ្ឌ ទើបផ្ញើទៅ Laravel Backend
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
        onError: (backendErrors) => {
            console.log('Backend Rejection:', backendErrors)
        }
    })
}
</script>

<template>
  <div class="h-screen w-full relative overflow-hidden flex items-center justify-center p-0 md:p-8 bg-slate-50 dark:bg-[#141414]">
    <Head :title="t('reset_password')" />

    <div class="w-full max-w-md h-full md:h-auto z-10      overflow-hidden md:border border-none border-white/20 dark:md:border-slate-700/50 p-8 md:p-12 text-center flex flex-col justify-center">
      
      <div class="mb-8 flex justify-center">
          <img src="/img/logo/logo.png" alt="NMU Logo" class="w-20 h-20 object-cover" :style="{ borderRadius: token.borderRadiusLG + 'px' }" />
      </div>

      <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800 dark:text-white mb-2">{{ t('បង្កើតពាក្យសម្ងាត់ថ្មី') }}</h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">សូមបង្កើតពាក្យសម្ងាត់ថ្មីសម្រាប់គណនីរបស់អ្នក</p>
      </div>

      <a-form :model="form" layout="vertical" @submit.prevent="submit">
        <a-alert v-if="status" type="success" :message="status" show-icon class="mb-6 text-left" :style="{ borderRadius: token.borderRadiusLG + 'px' }" />

        <a-form-item :validate-status="form.errors.email ? 'error' : undefined" :help="form.errors.email" class="mb-4">
          <template #label><span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">អ៊ីមែល</span></template>
          <a-input v-model:value="form.email" size="large" readonly disabled class="custom-input">
            <template #prefix><MailOutlined class="text-slate-300" /></template>
          </a-input>
        </a-form-item>

        <a-form-item 
          :validate-status="clientErrors.password || form.errors.password ? 'error' : undefined" 
          :help="clientErrors.password || form.errors.password" 
          class="mb-4"
        >
          <template #label>
            <div class="flex justify-between items-center w-full">
              <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">ពាក្យសម្ងាត់ថ្មី</span>
              <a-button type="link" size="small" class="p-0 h-auto text-xs text-[#2d9bd9] hover:text-[#253982] flex items-center gap-1 font-medium transition-colors" @click="generatePassword">
                <KeyOutlined /> បង្កើតពាក្យសម្ងាត់
              </a-button>
            </div>
          </template>
          <a-input-password v-model:value="form.password" size="large" placeholder="••••••••" class="custom-input">
            <template #prefix><LockOutlined class="text-slate-400" /></template>
          </a-input-password>
        </a-form-item>

        <a-form-item 
          :validate-status="clientErrors.password_confirmation || form.errors.password_confirmation ? 'error' : undefined" 
          :help="clientErrors.password_confirmation || form.errors.password_confirmation" 
          class="mb-8"
        >
          <template #label><span class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">បញ្ជាក់ពាក្យសម្ងាត់</span></template>
          <a-input-password v-model:value="form.password_confirmation" size="large" placeholder="••••••••" class="custom-input">
            <template #prefix><LockOutlined class="text-slate-400" /></template>
          </a-input-password>
        </a-form-item>

        <a-button type="primary" block size="large" html-type="submit" class="h-14 border-none shadow-lg shadow-[#2d9bd9]/20 hover:shadow-[#2d9bd9]/40 active:scale-[0.98] flex items-center justify-center gap-2 group transition-all" :style="{ borderRadius: token.borderRadiusLG + 'px' }" :loading="form.processing">
            <span class="text-lg font-bold">ផ្លាស់ប្ដូរពាក្យសម្ងាត់</span>
        </a-button>

        <div class="mt-8">
            <Link :href="route('login')">
              <a-button type="link" size="small" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 flex items-center gap-2">
                <ArrowLeftOutlined /> {{ t('back_to_login') }}
              </a-button>
            </Link>
        </div>
      </a-form>
    </div>
  </div>
</template>

