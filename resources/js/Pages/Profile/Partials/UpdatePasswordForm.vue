<script setup>
    import { ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    const { t } = useI18n();
    import { useForm } from '@inertiajs/vue3';
    import { message, theme } from 'ant-design-vue';

    const passwordInput = ref(null);
    const currentPasswordInput = ref(null);

    const { useToken } = theme;
    const { token } = useToken();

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
    <a-form layout="vertical" @submit.prevent="updatePassword" class="space-y-6 font-['Kantumruy_Pro']">
        <!-- Current Password -->
        <a-form-item :label="$t('current_password')" :validate-status="form.errors.current_password ? 'error' : ''"
            :help="form.errors.current_password" class="mb-0">
            <a-input-password ref="currentPasswordInput" v-model:value="form.current_password"
                placeholder="••••••••" size="large" class="!rounded-xl" />
        </a-form-item>

        <!-- New Password -->
        <a-form-item :label="$t('new_password')" :validate-status="form.errors.password ? 'error' : ''"
            :help="form.errors.password" class="mb-0">
            <a-input-password ref="passwordInput" v-model:value="form.password" placeholder="••••••••"
                size="large" class="!rounded-xl" />
        </a-form-item>

        <!-- Confirm Password -->
        <a-form-item :label="$t('confirm_password')" :validate-status="form.errors.password_confirmation ? 'error' : ''"
            :help="form.errors.password_confirmation" class="mb-0">
            <a-input-password v-model:value="form.password_confirmation" placeholder="••••••••"
                size="large" class="!rounded-xl" />
        </a-form-item>

        <!-- Submit Button -->
        <div class="flex items-center gap-4 pt-2">
            <Btn html-type="submit" 
                gradient="primary"
                class="!px-10 !py-6 !rounded-2xl !font-black !text-sm shadow-xl shadow-primary/30"
                :loading="form.processing"
                :text="$t('update_password')"
            />

            <transition name="fade">
                <span v-if="form.recentlySuccessful" class="text-sm font-bold text-emerald-500 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    {{ $t('saved') }}
                </span>
            </transition>
        </div>
    </a-form>
</template>

<style scoped>
    .fade-enter-active,
    .fade-leave-active {
        transition: all 0.5s ease;
    }
    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
        transform: translateY(10px);
    }
</style>





