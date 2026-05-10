<script setup>
    import { ref, nextTick } from 'vue';
    import { useI18n } from 'vue-i18n';
    const { t } = useI18n();
    import { useForm } from '@inertiajs/vue3';
    import { message } from 'ant-design-vue';

    const confirmingUserDeletion = ref(false);
    const passwordInput = ref(null);

    const form = useForm({
        password: '',
    });

    const confirmUserDeletion = () => {
        confirmingUserDeletion.value = true;
        nextTick(() => {
            setTimeout(() => passwordInput.value?.focus(), 100);
        });
    };

    const deleteUser = () => {
        form.delete(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                message.success(t('account_delete_success'));
            },
            onError: () => passwordInput.value?.focus(),
            onFinish: () => form.reset(),
        });
    };

    const closeModal = () => {
        confirmingUserDeletion.value = false;
        form.clearErrors();
        form.reset();
    };
</script>

<template>
    <div class="font-['Kantumruy_Pro']">
        <Btn type="button" 
            gradient="danger"
            class="!px-8 !py-6 !rounded-2xl !font-black !text-sm shadow-xl shadow-red-500/30"
            @click="confirmUserDeletion"
            :text="$t('delete_account')"
        />

        <!-- Modal -->
        <a-modal v-model:open="confirmingUserDeletion" 
            :title="$t('confirm_account_delete')"
            :ok-text="$t('yes_delete_account')" 
            ok-type="danger" 
            :confirm-loading="form.processing" 
            @ok="deleteUser"
            @cancel="closeModal" 
            centered
            class="rounded-3xl"
        >
            <div class="py-4 space-y-6">
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed m-0">
                    {{ $t('enter_password_to_delete') }}
                </p>

                <a-form layout="vertical">
                    <a-form-item :label="$t('password')" :validate-status="form.errors.password ? 'error' : ''"
                        :help="form.errors.password" class="mb-0">
                        <a-input-password ref="passwordInput" v-model:value="form.password" :placeholder="$t('password')"
                            size="large" class="!rounded-xl" @keyup.enter="deleteUser" />
                    </a-form-item>
                </a-form>
            </div>
        </a-modal>
    </div>
</template>

<style scoped>
:deep(.ant-modal-content) {
    @apply !rounded-3xl !overflow-hidden dark:!bg-antdark;
}
:deep(.ant-modal-header) {
    @apply dark:!bg-antdark dark:!border-slate-800;
}
:deep(.ant-modal-title) {
    @apply !font-black dark:!text-white;
}
:deep(.ant-modal-footer) {
    @apply dark:!border-slate-800;
}
</style>





