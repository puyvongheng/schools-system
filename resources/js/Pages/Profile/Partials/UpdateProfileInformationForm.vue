<script setup>
    import { ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    const { t } = useI18n();
    import { useForm, usePage, Link } from '@inertiajs/vue3';
    import { message } from 'ant-design-vue';

    defineProps({
        mustVerifyEmail: Boolean,
        status: String,
    });

    const user = usePage().props.auth.user;

    const form = useForm({
        name: user.name,
        email: user.email,
    });

    const submit = () => {
        form.post(route('profile.update'), {
            onSuccess: () => {
                message.success(t('profile_update_success'));
            }
        });
    };
</script>

<template>
        <div class="card-header">
       <a-typography-title :level="3">
            {{ $t('profile_information') }}
        </a-typography-title>

        <a-typography-text type="secondary">
            {{ $t('profile_info_desc') }}
        </a-typography-text>
        </div>

        <a-form layout="vertical" @submit.prevent="submit" class="mt-4">

            <!-- Name -->
            <a-form-item :label="$t('name')" :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                <a-input v-model:value="form.name" class="custom-input" size="large" />
            </a-form-item>

            <!-- Email -->
            <a-form-item :label="$t('email')" :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                <a-input v-model:value="form.email" type="email" class="custom-input" size="large" />
            </a-form-item>

            <!-- Verification Alert -->
            <div v-if="mustVerifyEmail && !user.email_verified_at"
                class="mb-6 p-4 bg-orange-50 rounded-lg border border-orange-100">
                <a-typography-paragraph class="!text-orange-700 !text-sm !mb-2">
                    {{ $t('email_unverified') }}
                </a-typography-paragraph>
                <Link :href="route('verification.send')" method="post" as="button"
                    class="text-sm text-orange-600 hover:text-orange-800 underline">
                    {{ $t('resend_verification') }}
                </Link>
                <a-typography-text v-if="status === 'verification-link-sent'" class="!mt-2 !text-green-600 !text-sm !block">
                    {{ $t('verification_link_sent') }}
                </a-typography-text>
            </div>

            <!-- Action -->
            <div class="flex items-center gap-4">
           <a-button type="primary" html-type="submit" :loading="form.processing" size="large">
                    {{ $t('save_changes') }}
                </a-button>

                <transition name="fade">
                    <a-typography-text v-if="form.recentlySuccessful" class="!text-sm !text-gray-500">{{ $t('saved') }}</a-typography-text>
                </transition>
            </div>
   </a-form>
</template>

<style scoped>


    /* Custom Input */
    :deep(.ant-input) {
       /* border-radius: 8px; */
    }



    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.5s ease;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }
</style>





