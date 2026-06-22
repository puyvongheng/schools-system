<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm, usePage } from '@inertiajs/vue3'
import { message, theme } from 'ant-design-vue'
import { MailOutlined, LockOutlined, CloseOutlined, SaveOutlined } from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()
const user = usePage().props.auth.user

// 💡 Form សម្រាប់សុំដូរអ៊ីមែល (ផ្ញើលីងទៅអ៊ីមែលចាស់)
const form = useForm({
    email: '', // ទុកទទេ ដើម្បីឱ្យគាត់វាយអ៊ីមែលថ្មីដែលគាត់ចង់បាន
    password: '',
})

const currentPasswordInput = ref(null)

const submitEmailUpdate = () => {
    form.clearErrors()

    if (!form.email) {
        form.errors.email = 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែលថ្មីដែលអ្នកចង់ប្រើ។'
        return
    }
    if (!form.password) {
        form.errors.password = 'សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្នដើម្បីបញ្ជាក់។'
        currentPasswordInput.value?.$el?.focus()
        return
    }

    // 💡 ប្ដូរទៅ Route សំណើថ្មី (profile.email.request)
    form.patch(route('profile.email.request'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('password', 'email')
            message.info('សេចក្ដីស្នើសុំត្រូវបានផ្ញើ! សូមចូលទៅពិនិត្យប្រអប់សារក្នុង "អ៊ីមែលចាស់" របស់អ្នកដើម្បីចុចយល់ព្រមតាមលីងដែលយើងបានផ្ញើជូន។')
        },
        onError: () => {
            form.reset('password')
        }
    })
}
</script>

<template>
  <div>
    <div class="mb-6 text-left">
        <a-typography-text type="secondary">
            {{ 'ដើម្បីផ្លាស់ប្ដូរអ៊ីមែល ប្រព័ន្ធនឹងផ្ញើតំណភ្ជាប់បញ្ជាក់មួយទៅកាន់ "អ៊ីមែលចាស់" របស់អ្នក។ ការធ្វើបែបនេះគឺដើម្បីធានាសុវត្ថិភាពគណនីរបស់អ្នក។' }}
        </a-typography-text>
    </div>

    <a-form layout="vertical">
        <a-form-item 
            label="អាសយដ្ឋានអ៊ីមែលថ្មី (New Email)" 
            :validate-status="form.errors.email ? 'error' : ''" 
            :help="form.errors.email"
            class="mb-5"
        >
            <a-input v-model:value="form.email" type="email" size="large" placeholder="new-email@example.com">
                <template #prefix><MailOutlined class="text-slate-400" /></template>
            </a-input>
        </a-form-item>

        <a-form-item 
            label="បញ្ជាក់ជាមួយពាក្យសម្ងាត់បច្ចុប្បន្ន" 
            :validate-status="form.errors.password ? 'error' : ''" 
            :help="form.errors.password"
            class="mb-6"
        >
            <a-input-password 
                ref="currentPasswordInput"
                v-model:value="form.password" 
                size="large"
                placeholder="••••••••"
            >
                <template #prefix><LockOutlined class="text-slate-400" /></template>
            </a-input-password>
        </a-form-item>

        <div class="flex items-center gap-3 mt-6">
            <a-button type="primary" :loading="form.processing" size="large" @click="submitEmailUpdate">
                <SaveOutlined /> ផ្ញើសំណើសុំផ្លាស់ប្ដូរ
            </a-button>

            <Btn type="default" @click="form.reset()">
                <div class="flex items-center gap-2 text-slate-500">
                    <CloseOutlined /> បោះបង់
                </div>
            </Btn>
        </div>
    </a-form>
  </div>
</template>