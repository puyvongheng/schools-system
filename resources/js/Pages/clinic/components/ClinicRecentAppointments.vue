<script setup>
import { Link } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const props = defineProps({
    appointments: { type: Array, required: true }
})

const fmtDate = (d) => dayjs(d).format('DD MMM YYYY HH:mm')
</script>

<template>
    <a-table :data-source="appointments" row-key="id" :pagination="false" size="small">
        <a-table-column :title="t('clinic.patients')">
            <template #default="{ record }">{{ record.patient?.full_name }}</template>
        </a-table-column>
        <a-table-column :title="t('clinic.doctors')">
            <template #default="{ record }">{{ record.doctor?.user?.name }}</template>
        </a-table-column>
        <a-table-column :title="t('clinic.appointments')">
            <template #default="{ record }">{{ fmtDate(record.appointment_date) }}</template>
        </a-table-column>
        <a-table-column title="">
            <template #default="{ record }">
                <Link :href="route('clinic.consultations.show', record.id)">
                    <a-button size="small" type="link">{{ t('clinic.consultations') }} →</a-button>
                </Link>
            </template>
        </a-table-column>
    </a-table>
</template>






