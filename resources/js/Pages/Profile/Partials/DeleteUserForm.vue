<script setup>
    import { ref, nextTick } from 'vue';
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
            // Ant Design wraps input, might need setTimeout or checking specific ref implementation
            setTimeout(() => passwordInput.value?.focus(), 100);
        });
    };

    const deleteUser = () => {
        form.delete(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                message.success('Account deleted successfully');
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
    <!-- Use a specific 'danger-card' class -->
    <div class="glass-card danger-card">
        <div class="card-header">
            <h2 class="card-title text-red-600">Delete Account</h2>
            <p class="card-subtitle">
                Once your account is deleted, all of its resources and data will be permanently deleted.
                Before deleting your account, please download any data or information that you wish to retain.
            </p>
        </div>

        <a-button type="primary" danger size="large" @click="confirmUserDeletion" class="delete-btn">
            Delete Account
        </a-button>

        <!-- Modal -->
        <a-modal v-model:open="confirmingUserDeletion" title="Are you sure you want to delete your account?"
            ok-text="Yes, Delete Account" ok-type="danger" :confirm-loading="form.processing" @ok="deleteUser"
            @cancel="closeModal" centered>

            <p class="text-gray-600 mb-4">
                Please enter your password to confirm you would like to permanently delete your account.
            </p>

            <a-form layout="vertical">
                <a-form-item label="Password" :validate-status="form.errors.password ? 'error' : ''"
                    :help="form.errors.password">
                    <a-input-password ref="passwordInput" v-model:value="form.password" placeholder="Password"
                        size="large" @keyup.enter="deleteUser" />
                </a-form-item>
            </a-form>
        </a-modal>
    </div>
</template>

<style scoped>
    .glass-card {
        backdrop-filter: blur(12px);
        border-radius: 16px;
        padding: 32px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.4);
    }

    /* Danger Zone Specifics */
    .danger-card {
        border-left: 4px solid #ff4d4f;
        /* Red accent on left */
    }

    .card-title {
        font-size: 20px;
        font-weight: 700;
        color: #1f1f1f;
        margin-bottom: 4px;
    }

    .card-subtitle {
        font-size: 14px;
        color: #666;
        margin-bottom: 20px;
    }

    .delete-btn {
        border-radius: 8px;
        font-weight: 600;
    }

    .text-red-600 {
        color: #cf1322;
    }
</style>