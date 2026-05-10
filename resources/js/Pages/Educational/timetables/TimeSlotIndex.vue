<script setup>
import { ref, computed } from "vue";
import { useI18n } from "vue-i18n";
import { router, usePage } from "@inertiajs/vue3";
import dayjs from "dayjs";
import { message } from "ant-design-vue";

// Components
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';

import {
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
} from '@ant-design/icons-vue';

const { t } = useI18n();
const page = usePage();

// MODALS + FORM
const isCreateModal = ref(false);
const isEditModal = ref(false);
const activityDrawer = ref(false);
const errors = ref({});

// DATA FROM LARAVEL
const shifts = computed(() => page.props.shifts || []);
const activities = computed(() => page.props.activities || []);
const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

// FILTERS
const filterShiftId = ref(null);

const timeSlots = computed(() => {
    let slots = page.props.timeSlots || [];
    
    // Apply Shift Filter
    if (filterShiftId.value) {
        slots = slots.filter(s => s.shift_id === filterShiftId.value || s.shift?.id === filterShiftId.value);
    }

    return slots.map((s) => ({
        ...s,
        session_day: s.session_day?.trim() || '',
        session_time_start: s.session_time_start?.trim() || '',
        session_time_end: s.session_time_end?.trim() || '',
    }));
});

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    if (page.props.filters?.search) params.append('search', page.props.filters.search);
    if (filterShiftId.value) params.append('shift_id', filterShiftId.value);
    if (page.props.filters?.sort_field) params.append('sort_field', page.props.filters.sort_field);
    if (page.props.filters?.sort_order) params.append('sort_order', page.props.filters.sort_order);
    return `/educational/timeslots-export-pdf?${params.toString()}`;
});

// GROUP BY TIME FOR GRID
const groupedSlots = computed(() => {
    const map = {};
    timeSlots.value.forEach((slot) => {
        const timeKey = `${slot.session_time_start} - ${slot.session_time_end}`;
        if (!map[timeKey]) {
            map[timeKey] = { time: timeKey, days: {} };
        }
        map[timeKey].days[slot.session_day] = slot;
    });
    return Object.values(map).sort((a, b) => a.time.localeCompare(b.time));
});

// TIME COLOR CHECKERS
const isMorning = (t) => /^0[5-9]:/.test(t);
const isAfternoon = (t) => /^1[2-5]:/.test(t);
const isEvening = (t) => /^1[7-9]:/.test(t);
const isNight = (t) => /^2[0-3]:/.test(t);

// MODALS + FORM
// (Moved up)

const form = ref({
    id: null,
    shift_id: null,
    school_id: null,
    session_day: "",
    session_time_start: null,
    session_time_end: null,
    is_active: true,
});

// OPEN CREATE MODAL
const openCreate = () => {
    form.value = {
        id: null,
        shift_id: null,
        school_id: null,
        session_day: "Mon",
        session_time_start: null,
        session_time_end: null,
        is_active: true,
    };
    errors.value = {};
    isCreateModal.value = true;
};

// OPEN CREATE FROM GRID (Autofill day and time)
const openCreateFromGrid = (timeRange, day) => {
    const [start, end] = timeRange.split(" - ");
    form.value = {
        id: null,
        shift_id: null,
        school_id: null,
        session_day: day,
        session_time_start: dayjs(start, "HH:mm"),
        session_time_end: dayjs(end, "HH:mm"),
        is_active: true,
    };
    errors.value = {};
    isCreateModal.value = true;
};

// OPEN EDIT MODAL
const openEdit = (slot) => {
    form.value = {
        id: slot.id,
        session_day: slot.session_day,
        shift_id: slot.shift_id ?? slot.shift?.id ?? null,
        school_id: slot.school_id ?? slot.school?.id ?? null,
        session_time_start: slot.session_time_start ? dayjs(slot.session_time_start, "HH:mm") : null,
        session_time_end: slot.session_time_end ? dayjs(slot.session_time_end, "HH:mm") : null,
        is_active: !!slot.is_active,
    };
    errors.value = {};
    isEditModal.value = true;
};

// CREATE
const submitCreate = () => {
    const payload = {
        ...form.value,
        session_time_start: form.value.session_time_start ? dayjs(form.value.session_time_start).format("HH:mm") : null,
        session_time_end: form.value.session_time_end ? dayjs(form.value.session_time_end).format("HH:mm") : null,
    };

    router.post("/timeslots", payload, {
        onSuccess: () => {
            message.success(t("msg_ts_created"));
            isCreateModal.value = false;
        },
        onError: (err) => {
            errors.value = err;
            message.error(t("msg_ts_create_failed"));
        }
    });
};

// UPDATE
const submitUpdate = () => {
    const payload = {
        ...form.value,
        session_time_start: form.value.session_time_start ? dayjs(form.value.session_time_start).format("HH:mm") : null,
        session_time_end: form.value.session_time_end ? dayjs(form.value.session_time_end).format("HH:mm") : null,
    };

    router.put(`/timeslots/${form.value.id}`, payload, {
        onSuccess: () => {
            message.success(t("msg_ts_updated"));
            isEditModal.value = false;
        },
        onError: (err) => {
            errors.value = err;
            message.error(t("msg_ts_update_failed"));
        }
    });
};

// DELETE
const deleteSlot = (id) => {
    router.delete(`/timeslots/${id}`, {
        onSuccess: () => message.success(t("msg_deleted")),
        onError: () => message.error(t("msg_op_failed"))
    });
};

</script>

<template>
    <AuthenticatedLayout :header-title="t('timetable')">
        <PageHeader
            :title="t('timetable')"
        >
            <template #extra>
                    <a-select
                        v-model:value="filterShiftId"
                        :placeholder="t('filter_by_shift')"
                        style="width: 200px"
                        allow-clear
                    >
                        <a-select-option :value="null">{{ t('all_shifts') }}</a-select-option>
                        <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">
                            {{ sh.name }}
                        </a-select-option>
                    </a-select>
                    <PdfExporter :pdfUrl="exportPdfUrl">
                        <template #button-label><span>{{ $t('pdf') }}</span></template>
                    </PdfExporter>
                    <BtnCreate @click="openCreate" />
                    <BtnActivity @click="activityDrawer = true" />
            </template>
        </PageHeader>

        <div class="table-responsive">
            <table class="w-full border text-sm">
                <thead>
                    <tr class="bg-gray-50 text-center">
                        <th class="px-4 py-2 border sticky-column">{{ t('session_time') }}</th>
                        <th v-for="d in days" :key="d" class="px-2 py-2 border">{{ t(d.toLowerCase()) }}</th>
                    </tr>
                </thead>

                <tbody>
                    <tr v-for="row in groupedSlots" :key="row.time">
                        <!-- TIME CELL -->
                        <td class="time-cell border sticky-column" :class="{
                            'morning-time': isMorning(row.time),
                            'afternoon-time': isAfternoon(row.time),
                            'evening-time': isEvening(row.time),
                            'night-time': isNight(row.time)
                        }">
                            {{ row.time }}
                        </td>

                        <!-- COLUMN PER DAY -->
                        <template v-for="d in days" :key="d">
                            <!-- IF SLOT EXISTS -->
                            <td v-if="row.days[d]" class="border  min-w-[180px]">
                                <div class="flex justify-between items-start p-2 bg-blue-50/50  shadow-sm border border-blue-100">
                                    <div class="text-left">
                                        <div class="font-bold text-blue-800 text-xs">{{ row.days[d].shift?.name || "No Shift" }}</div>
                                        <div v-if="row.days[d].label" class="text-[10px] text-gray-600 font-medium">{{ row.days[d].label }}</div>
                                        <div class="text-[11px] font-mono mt-1 text-blue-600">
                                            {{ row.days[d].session_time_start }} - {{ row.days[d].session_time_end }}
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1 ml-2">
                                        <BtnEdit size="small" @click="openEdit(row.days[d])" />
                                        <a-popconfirm :title="t('delete_ts_msg')" @confirm="deleteSlot(row.days[d].id)">
                                            <BtnDelete size="small" />
                                        </a-popconfirm>
                                    </div>
                                </div>
                            </td>

                            <!-- EMPTY CELL WITH ADD -->
                            <td v-else class="border text-center empty-cell">
                                <div class="flex justify-center items-center h-full opacity-0 hover:opacity-100 transition-opacity">
                                    <BtnCreate @click="openCreateFromGrid(row.time, d)" size="small" />
                                </div>
                            </td>
                        </template>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ==================== CREATE MODAL ==================== -->
        <a-modal v-model:open="isCreateModal" :title="t('create_time_slot')" :ok-text="t('create')" @ok="submitCreate">
            <a-form layout="vertical" class="mt-4">
                <a-flex wrap="wrap" gap="middle">

                    <a-form-item :label="t('day')" :help="errors.session_day" :validate-status="errors.session_day ? 'error' : ''">
                        <a-select v-model:value="form.session_day" style="width: 120px;">
                            <a-select-option v-for="d in days" :key="d" :value="d">{{ t(d.toLowerCase()) }}</a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item :label="t('start_time')" :help="errors.session_time_start" :validate-status="errors.session_time_start ? 'error' : ''">
                        <a-time-picker v-model:value="form.session_time_start" format="HH:mm" style="width: 120px;" />
                    </a-form-item>

                    <a-form-item :label="t('end_time')" :help="errors.session_time_end" :validate-status="errors.session_time_end ? 'error' : ''">
                        <a-time-picker v-model:value="form.session_time_end" format="HH:mm" style="width: 120px;" />
                    </a-form-item>

                    <a-form-item :label="t('shift')" :help="errors.shift_id" :validate-status="errors.shift_id ? 'error' : ''">
                        <a-select v-model:value="form.shift_id" style="width: 150px;">
                            <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">
                                {{ sh.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item :label="t('active')">
                        <a-switch v-model:checked="form.is_active" />
                    </a-form-item>
                </a-flex>
            </a-form>
        </a-modal>

        <!-- ==================== EDIT MODAL ==================== -->
        <a-modal v-model:open="isEditModal" :title="t('edit_time_slot')" :ok-text="t('update')" @ok="submitUpdate">
            <a-form layout="vertical" class="mt-4">
                <a-flex wrap="wrap" gap="middle">

                    <a-form-item :label="t('day')" :help="errors.session_day" :validate-status="errors.session_day ? 'error' : ''">
                        <a-select v-model:value="form.session_day" style="width: 120px;">
                            <a-select-option v-for="d in days" :key="d" :value="d">{{ t(d.toLowerCase()) }}</a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item :label="t('start_time')" :help="errors.session_time_start" :validate-status="errors.session_time_start ? 'error' : ''">
                        <a-time-picker v-model:value="form.session_time_start" format="HH:mm" style="width: 120px;" />
                    </a-form-item>

                    <a-form-item :label="t('end_time')" :help="errors.session_time_end" :validate-status="errors.session_time_end ? 'error' : ''">
                        <a-time-picker v-model:value="form.session_time_end" format="HH:mm" style="width: 120px;" />
                    </a-form-item>

                    <a-form-item :label="t('shift')" :help="errors.shift_id" :validate-status="errors.shift_id ? 'error' : ''">
                        <a-select v-model:value="form.shift_id" style="width: 150px;">
                            <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">
                                {{ sh.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item :label="t('active')">
                        <a-switch v-model:checked="form.is_active" />
                    </a-form-item>
                </a-flex>
            </a-form>
        </a-modal>

        <!-- ACTIVITY LOG DRAWER -->
        <a-drawer
            :title="t('activity_log')"
            placement="right"
            width="min(100vw, 600px)"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>
    </AuthenticatedLayout>
</template>

<style scoped>
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin-bottom: 16px;
}

table {
    border-collapse: collapse;
    min-width: 1000px;
}

.sticky-column {
    position: sticky;
    left: 0;
    z-index: 10;
}

.time-cell {
    font-weight: bold;
    padding: 12px;
    text-align: center;
    white-space: nowrap;
}

.morning-time { color: #2e7d32; }
.afternoon-time { color: #bfa600; }
.evening-time { color: #b21750; }
.night-time { color: #1f3c88; }

.empty-cell {
    height: 60px;
    transition: background 0.3s;
}

.empty-cell:hover {
}

@media (max-width: 768px) {
    .time-cell {
        font-size: 11px;
        min-width: 80px;
    }
}

/* Activity Tags */


</style>





