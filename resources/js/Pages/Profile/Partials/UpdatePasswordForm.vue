<script setup>
    import { ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    const { t } = useI18n();
    import { useForm } from '@inertiajs/vue3';
    import { message } from 'ant-design-vue';

    const passwordInput = ref(null);
    const currentPasswordInput = ref(null);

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
        <div class="card-header">
       <a-typography-title :level="3">
            {{ $t('update_password') }}
        </a-typography-title>

        <a-typography-text type="secondary">
            {{ $t('password_info_desc') }}
        </a-typography-text>
        </div>


        <a-form layout="vertical" @submit.prevent="updatePassword" class="mt-4">

            <!-- Current Password -->
            <a-form-item :label="$t('current_password')" :validate-status="form.errors.current_password ? 'error' : ''"
                :help="form.errors.current_password">
                <a-input-password ref="currentPasswordInput" v-model:value="form.current_password"
placeholder="••••••••"
                size="large" />
            </a-form-item>

            <!-- New Password -->
            <a-form-item :label="$t('new_password')" :validate-status="form.errors.password ? 'error' : ''"
                :help="form.errors.password">
                <a-input-password ref="passwordInput" v-model:value="form.password" placeholder="••••••••"
size="large" />
            </a-form-item>

            <!-- Confirm Password -->
            <a-form-item :label="$t('confirm_password')" :validate-status="form.errors.password_confirmation ? 'error' : ''"
                :help="form.errors.password_confirmation">
           <a-input-password v-model:value="form.password_confirmation" placeholder="••••••••"
                    size="large" />
            </a-form-item>

            <!-- Submit Button -->
            <div class="flex items-center gap-4">
           <a-button type="primary" html-type="submit" :loading="form.processing" size="large">
                    {{ $t('update_password') }}
                </a-button>

                <transition name="fade">
                    <span v-if="form.recentlySuccessful" class="text-sm text-gray-500">{{ $t('saved') }}</span>
                </transition>
            </div>

  </a-form>
</template>

<style scoped>

  /* Reuse the same glass-card styles for consistency */




    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.5s ease;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }
</style>