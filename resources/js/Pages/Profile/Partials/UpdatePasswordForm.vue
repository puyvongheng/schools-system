<script setup>
    import { ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    const { t } = useI18n();
    import { useForm } from '@inertiajs/vue3';
    import { message, theme } from 'ant-design-vue';
    const passwordInput = ref(null);
    const currentPasswordInput = ref(null);
    import Btn from '@/Pages/components/buttons/Btn.vue'

    const { useToken } = theme;
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword = () => {
        form.put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                message.success(t('password_update_success'));
            },
            onError: () => {
                if (form.errors.password) {
                    form.reset('password', 'password_confirmation');
                    passwordInput.value.focus();
                }
                if (form.errors.current_password) {
                    form.reset('current_password');
                    currentPasswordInput.value.focus();
                }
            },
        });
    };
</script>

<template>
    <a-form layout="vertical" @submit.prevent="updatePassword" >
        <!-- Current Password -->
        <a-form-item :label="$t('current_password')" :validate-status="form.errors.current_password ? 'error' : ''"
            :help="form.errors.current_password" >
            <a-input-password ref="currentPasswordInput" v-model:value="form.current_password"
                placeholder="••••••••" size="large"/>
        </a-form-item>

        <!-- New Password -->
        <a-form-item :label="$t('new_password')" :validate-status="form.errors.password ? 'error' : ''"
            :help="form.errors.password" >
            <a-input-password ref="passwordInput" v-model:value="form.password" placeholder="••••••••"
                size="large"  />
        </a-form-item>

        <!-- Confirm Password -->
        <a-form-item :label="$t('confirm_password')" :validate-status="form.errors.password_confirmation ? 'error' : ''"
            :help="form.errors.password_confirmation" >
            <a-input-password v-model:value="form.password_confirmation" placeholder="••••••••"
                size="large"  />
        </a-form-item>


        <!-- Submit Button -->
            <Btn html-type="submit"  :text="$t('update_password')" />
    
    </a-form>
</template>




