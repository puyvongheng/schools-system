<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import { WarningOutlined } from '@ant-design/icons-vue';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();

const props = defineProps({
    record: Object
});
</script>

<template>
    <ProfileLayout :title="t('danger_zone')" :subTitle="t('danger_zone_desc') || 'Manage high-risk account actions'">
        <Head :title="t('danger_zone')" />

        <a-card 
            :bordered="false" 
            :title="t('delete_account') || 'លុបគណនី (Delete Account)'"
            :style="{ borderTop: `4px solid ${token.colorError}` }"
        >
            <template #extra>
                <WarningOutlined :style="{ color: token.colorError }" />
            </template>
            <a-space direction="vertical" :size="16" style="width: 100%;">
                <a-alert
                    message="Action is permanent"
                    description="Once you delete your account, there is no going back. Please be certain."
                    type="error"
                    show-icon
                />
                <DeleteUserForm class="max-w-xl" />
            </a-space>
        </a-card>
    </ProfileLayout>
</template>
