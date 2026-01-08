<template>
    <a-card title="Step 1: Account">
        <a-form @finish="submit">
            <a-form-item name="email" label="Email">
                <a-input v-model:value="form.email" />
            </a-form-item>

            <a-form-item name="password" label="Password">
                <a-input-password v-model:value="form.password" />
            </a-form-item>

            <a-button type="primary" html-type="submit">Next</a-button>
        </a-form>
    </a-card>
</template>

<script setup>
    import { useForm } from '@inertiajs/vue3'

    const form = useForm({
        email: '',
        password: '',
    })

    const submit = () => {
        form.post('/public-register/step-1')
    }
</script>
