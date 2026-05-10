<script setup>
import { ref, computed, reactive, watch } from "vue";
import { router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PageHeader from "@/Pages/components/PageHeader.vue";
import { useI18n } from 'vue-i18n';
import { ControlOutlined, PrinterOutlined } from '@ant-design/icons-vue';

const { t } = useI18n();

const props = defineProps({
    grouped: Object,
    rooms: Array,
    options: Object,
    filters: Object,
});

const filter = reactive({
    academic_year_id: props.filters.academic_year_id,
    semester_id: props.filters.semester_id,
    shift_id: props.filters.shift_id,
});

const translateDay = (day) => {
    const map = {
        'Monday': 'ច័ន្ទ',
        'Tuesday': 'អង្គារ',
        'Wednesday': 'ពុធ',
        'Thursday': 'ព្រហស្បតិ៍',
        'Friday': 'សុក្រ',
        'Saturday': 'សៅរ៍',
        'Sunday': 'អាទិត្យ',
        'Mon': 'ច័ន្ទ',
        'Tue': 'អង្គារ',
        'Wed': 'ពុធ',
        'Thu': 'ព្រហស្បតិ៍',
        'Fri': 'សុក្រ',
        'Sat': 'សៅរ៍',
        'Sun': 'អាទិត្យ'
    };
    return map[day] || day;
};

const applyFilter = () => {
    router.get(route('timetables.room-usage'), filter, {
        preserveState: true,
        preserveScroll: true,
    });
};

watch(() => filter.academic_year_id, () => {
    filter.semester_id = null;
    applyFilter();
});
watch(() => filter.semester_id, applyFilter);
watch(() => filter.shift_id, applyFilter);

const printPage = () => {
    window.print();
};

const exportPdf = () => {
    const params = new URLSearchParams(filter).toString();
    window.open(`/timetables/room-usage/pdf?${params}`, '_blank');
};
</script>

<template>
    <AuthenticatedLayout :header-title="t('room_usage_timetable')">
        <PageHeader>
            <template #title>
                {{ t('room_usage_timetable') }} (តារាងប្រើប្រាស់បន្ទប់)
            </template>
            <template #subTitle>
                {{ t('timetable') }}
            </template>
            <template #extra>
                <a-button @click="printPage">
                    <template #icon><PrinterOutlined /></template>
                    {{ t('print') }}
                </a-button>
                <a-button type="primary" @click="exportPdf">
                    <template #icon><ControlOutlined /></template>
                    {{ t('export_pdf') }}
                </a-button>
            </template>
        </PageHeader>

        <div class="p-4 bg-white rounded-lg shadow-sm mb-4 no-print">
            <a-form layout="vertical">
                <a-row :gutter="16">
                    <a-col :xs="24" :sm="8">
                        <a-form-item :label="t('academic_year')">
                            <a-select v-model:value="filter.academic_year_id" show-search option-filter-prop="label">
                                <a-select-option v-for="item in options.academic_years" :key="item.id" :value="item.id" :label="item.name">
                                    {{ item.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="8">
                        <a-form-item :label="t('semester')">
                            <a-select v-model:value="filter.semester_id" show-search option-filter-prop="label" :disabled="!filter.academic_year_id">
                                <a-select-option v-for="item in options.semesters" :key="item.id" :value="item.id" :label="item.name">
                                    {{ item.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="8">
                        <a-form-item :label="t('shift')">
                            <a-select v-model:value="filter.shift_id" show-search option-filter-prop="label">
                                <a-select-option v-for="item in options.shifts" :key="item.id" :value="item.id" :label="item.name">
                                    {{ item.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </div>

        <div class="overflow-x-auto bg-white p-4 rounded-lg shadow-sm printable-area">
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold text-blue-900 mb-1">តារាងប្រើប្រាស់បន្ទប់ (Room Usage Table)</h2>
                <p class="text-gray-600">
                    {{ options.academic_years.find(y => y.id === filter.academic_year_id)?.name }} - 
                    {{ options.semesters.find(s => s.id === filter.semester_id)?.name }} | 
                    វេន៖ {{ options.shifts.find(s => s.id === filter.shift_id)?.name }}
                </p>
            </div>

            <template v-for="(dayData, dayName) in grouped" :key="dayName">
                <div class="mb-10">
                    <div class="bg-blue-600 text-white py-2 px-4 font-bold text-lg rounded-t-md">
                        {{ translateDay(dayName) }}
                    </div>
                    <table class="w-full border-collapse border border-gray-300 text-xs">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border border-gray-300 p-2 w-24">ម៉ោង (Time)</th>
                                <th v-for="room in rooms" :key="room.id" class="border border-gray-300 p-2 min-w-[120px]">
                                    {{ room.name }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(timeData, timeRange) in dayData" :key="timeRange">
                                <td class="border border-gray-300 p-2 font-semibold bg-gray-50 text-center">
                                    <div class="text-blue-700">{{ timeData.label }}</div>
                                    <div class="text-[10px] text-gray-500">{{ timeRange }}</div>
                                </td>
                                <td v-for="room in rooms" :key="room.id" class="border border-gray-300 p-2 align-top h-24">
                                    <div v-if="timeData.rooms[room.id]" class="h-full flex flex-col justify-between">
                                        <div class="font-bold text-indigo-900 leading-tight mb-1">
                                            {{ timeData.rooms[room.id].subject }}
                                        </div>
                                        <div class="text-[11px] text-gray-600 bg-gray-50 p-1 rounded border border-gray-100">
                                            <span class="font-medium text-gray-400">គ្រូ៖</span> {{ timeData.rooms[room.id].teacher }}
                                        </div>
                                    </div>
                                    <div v-else class="h-full flex flex-col items-center justify-center bg-green-50/30">
                                        <div class="text-green-500 font-medium text-[10px] uppercase tracking-wider mb-1">ទំនេរ</div>
                                        <div class="text-[9px] text-gray-400 italic">(Available)</div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            
            <div v-if="Object.keys(grouped).length === 0" class="text-center py-20 text-gray-400 italic">
                មិនមានទិន្នន័យសម្រាប់លក្ខខណ្ឌដែលបានជ្រើសរើសទេ (No data found)
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    .no-print {
        display: none !important;
    }
    .printable-area {
        box-shadow: none !important;
        padding: 0 !important;
    }
    table {
        page-break-inside: auto;
    }
    tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
}

table th, table td {
    word-break: break-word;
}
</style>






