<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import SessionManagement from './Partials/SessionManagement.vue';
import { HistoryOutlined } from '@ant-design/icons-vue';

const { t } = useI18n();

const props = defineProps({
    record: Object,
    sessions: Array
});
</script>

<template>
    <ProfileLayout :title="t('active_sessions')" :subTitle="t('manage_sessions_desc')">

  
            <SessionManagement :initial-sessions="sessions" />
    </ProfileLayout>
</template>






