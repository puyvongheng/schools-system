<template>
    <div class="captcha-card">
        <h2 class="captcha-title">🧮 CAPTCHA</h2>

        <img :src="captchaImg" class="captcha-image" alt="CAPTCHA" />

        <div class="button-group">
            <button @click="renderCaptcha" class="btn-refresh">↻ Refresh</button>
        </div>

        <input v-model="userInput" placeholder="ចម្លើយ..." class="captcha-input" @keyup.enter="verifyCaptcha" />

        <button @click="verifyCaptcha" class="btn-verify">Verify</button>

        <p class="captcha-status" :class="status.includes('✅') ? 'success' : 'error'">
            {{ status }}
        </p>
    </div>
</template>

<script setup>
    import { CAPTCHA } from './captcha.js'
    import { ref, onMounted, defineEmits } from 'vue'

    // 🎯 emit events to parent
    const emit = defineEmits(['verified', 'failed'])

    const captcha = ref(null)
    const captchaImg = ref('')
    const userInput = ref('')
    const status = ref('')

    const renderCaptcha = () => {
        captchaImg.value = captcha.value.generate()
        status.value = ''
        userInput.value = ''
    }

    const verifyCaptcha = () => {
        if (captcha.value.verify(userInput.value)) {
            status.value = '✅ Verified! You are human.'
            emit('verified', true) // ✅ notify parent
        } else {
            status.value = '❌ Incorrect! Try again.'
            emit('failed', false) // ❌ notify parent
            renderCaptcha()
        }
    }

    onMounted(() => {
        captcha.value = new CAPTCHA({
            quality: 'medium',
        })
        renderCaptcha()
    })
</script>

<style scoped>
    .captcha-card {
        max-width: 400px;
        margin: 20px auto;
        text-align: center;
        padding: 24px;
        border-radius: 16px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
        background: white;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .captcha-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }

    .captcha-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 10px;
    }

    .captcha-image {
        width: 100%;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .button-group {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin: 14px 0;
    }

    .btn-refresh {
        background: linear-gradient(135deg, #4f46e5, #3b82f6);
        border: none;
        padding: 8px 16px;
        border-radius: 8px;
        color: #fff;
        font-weight: 500;
        cursor: pointer;
        transition: background 0.3s ease, transform 0.15s ease;
    }

    .btn-refresh:hover {
        background: linear-gradient(135deg, #6366f1, #2563eb);
        transform: scale(1.05);
    }

    .captcha-input {
        width: 100%;
        padding: 10px;
        text-align: center;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        outline: none;
        transition: border-color 0.25s ease, box-shadow 0.25s ease;
    }

    .captcha-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    }

    .btn-verify {
        width: 100%;
        padding: 10px;
        background: linear-gradient(135deg, #4f46e5, #3b82f6);
        font-weight: 600;
        border: none;
        color: #fff;
        border-radius: 10px;
        margin-top: 10px;
        cursor: pointer;
        transition: background 0.3s ease, transform 0.2s ease;
    }

    .btn-verify:hover {
        background: linear-gradient(135deg, #6366f1, #2563eb);
        transform: translateY(-2px);
    }

    .captcha-status {
        margin-top: 12px;
        font-weight: 500;
        font-size: 1rem;
    }

    .success {
        color: #16a34a;
    }

    .error {
        color: #dc2626;
    }
</style>
