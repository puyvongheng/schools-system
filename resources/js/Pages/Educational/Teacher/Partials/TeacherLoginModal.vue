<template>
    <a-modal :open="open" title="Create User Login" ok-text="Create Account" :confirmLoading="form.processing"
        @ok="submit" @cancel="close">
        <a-alert message="Creates system access for this teacher." type="info" show-icon class="mb-4" />

        <a-form layout="vertical">
            <a-form-item label="Username" required v-bind="validate('name')">
                <a-input v-model:value="form.name" />
            </a-form-item>

            <a-form-item label="Email" required v-bind="validate('email')">
                <a-input v-model:value="form.email" />
            </a-form-item>

            <a-form-item label="Password" required v-bind="validate('password')">
                <a-input-password v-model:value="form.password" />
            </a-form-item>
        </a-form>
    </a-modal>
</template>

<script setup>
    import { useForm } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'
    import { watch } from 'vue'

    const props = defineProps({
        open: Boolean,
        teacher: Object
    })

    const emit = defineEmits(['close', 'success'])

    const form = useForm({
        name: '',
        email: '',
        password: '',
        role_id:'7'
    })

    watch(() => props.teacher, (t) => {
        if (t) {
            form.reset()
            form.name = `${t.user_information?.last_name} ${t.user_information?.first_name}`
            form.email = t.user_information?.email || ''
        }
    })

    const validate = (field) =>
        form.errors[field] ? { validateStatus: 'error', help: form.errors[field] }: {}

    const submit = () => {
        form.post(`/teachers/${props.teacher.id}/create-user`, {
            onSuccess: () => {
                message.success('Login account created')
                emit('success')
                emit('close')
            }
        })
    }

    const close = () => emit('close')
</script>






