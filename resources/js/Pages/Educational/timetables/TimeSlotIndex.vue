<script setup>
import { ref, computed } from "vue";
import { useI18n } from "vue-i18n";
import { router, usePage } from "@inertiajs/vue3";
import dayjs from "dayjs";
import { message } from "ant-design-vue";

// Components
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';

import {
    HistoryOutlined,
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
    SwapOutlined,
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
const schools = computed(() => page.props.schools || []);
const activities = computed(() => page.props.activities || []);
const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

// CLEAN DATA
const timeSlots = computed(() => {
    const slots = page.props.timeSlots || [];
    return slots.map((s) => ({
        ...s,
        label: s.label?.trim() || '',
        session_day: s.session_day?.trim() || '',
        session_time_start: s.session_time_start?.trim() || '',
        session_time_end: s.session_time_end?.trim() || '',
    }));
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
    label: "",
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
        label: "",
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
        label: "",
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
        label: slot.label,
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

// ── Activity Log helpers ───────────────────────────────────
const timelineColor = (event) => {
    const map = { created: 'green', updated: 'blue', deleted: 'red' }
    return map[event] ?? 'gray'
}

const eventIcon = (event) => {
    const map = {
        created: PlusCircleOutlined,
        updated: EditOutlined,
        deleted: DeleteOutlined,
    }
    return map[event] ?? SwapOutlined
}

const eventTagClass = (event) => {
    const map = {
        created: 'activity-tag-created',
        updated: 'activity-tag-updated',
        deleted: 'activity-tag-deleted',
    }
    return map[event] ?? 'activity-tag-default'
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('timetable')">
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
                            <td v-if="row.days[d]" class="border p-2 min-w-[150px]">
                                <div class="flex justify-between items-center  p-2 rounded shadow-sm">
                                    <div class="text-left">
                                        <div class="font-bold text-blue-700">{{ row.days[d].label }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ row.days[d].shift?.name || "" }}
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1">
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

        <div class="mt-4 flex gap-2">
            <BtnCreate @click="openCreate" />
            <a-button @click="activityDrawer = true">
                <template #icon><HistoryOutlined /></template>
                {{ t('activity') }}
            </a-button>
        </div>

        <!-- ==================== CREATE MODAL ==================== -->
        <a-modal v-model:open="isCreateModal" :title="t('create_time_slot')" :ok-text="t('create')" @ok="submitCreate">
            <a-form layout="vertical" class="mt-4">
                <a-flex wrap="wrap" gap="middle">
                    <a-form-item :label="t('label')" :help="errors.label" :validate-status="errors.label ? 'error' : ''">
                        <a-input v-model:value="form.label" placeholder="e.g. M1" style="width: 120px;" />
                    </a-form-item>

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
                    <a-form-item :label="t('label')" :help="errors.label" :validate-status="errors.label ? 'error' : ''">
                        <a-input v-model:value="form.label" style="width: 120px;" />
                    </a-form-item>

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
            <a-empty v-if="!activities || activities.length === 0" :description="t('no_activity')" />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                {{ t('by') }} <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>
    </AuthenticatedLayout>
</template>

<style scoped>
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin-bottom: 16px;
    border-radius: 8px;
    border: 1px solid #f0f0f0;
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
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>