<template>
    <a-row :gutter="16">
        <a-col :span="24">
            <a-form-item label="Email Address" required name="email"
                :rules="[{ required: true, type: 'email' }]">
                <a-input v-model:value="form.email" size="large" />
            </a-form-item>
        </a-col>
        <a-col :span="24">
            <a-form-item label="Password" name="password"
                :rules="[{ required: !form.user_id, min: 6 }]">
                <a-input-password v-model:value="form.password" size="large" placeholder="******" />
                <span v-if="form.user_id" class="text-xs text-gray-400">Leave blank to keep current
                    password</span>
            </a-form-item>
        </a-col>
        <Captcha @verified="$emit('captcha-verified')" @failed="$emit('captcha-failed')" />
    </a-row>
</template>

<script setup>
import Captcha from '@/Pages/components/captcha/captcha.vue'

defineProps({
    form: {
        type: Object,
        required: true
    }
})

defineEmits(['captcha-verified', 'captcha-failed'])
</script>
