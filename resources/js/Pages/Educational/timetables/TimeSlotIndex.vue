<script setup>
    import { ref, computed } from "vue";
    import { usePage ,router} from "@inertiajs/vue3";
    import axios from "axios";
    import { message } from "ant-design-vue";
    import dayjs from "dayjs";
    import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";


    const props = usePage().props;

    // RAW data from Laravel
    const rawSlots = computed(() => props.timeSlots);
    const shifts = computed(() => props.shifts);
    const schools = computed(() => props.schools);
    const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

    // CLEAN DATA (trim space)
    const timeSlots = computed(() =>
        rawSlots.value.map((s) => ({
            ...s,
            label: s.label?.trim(),
            session_day: s.session_day?.trim(),
            session_time_start: s.session_time_start?.trim(),
            session_time_end: s.session_time_end?.trim(),
        }))
    );

    // GROUP BY TIME
    const groupedSlots = computed(() => {
        const map = {};

        timeSlots.value.forEach((slot) => {
            const timeKey = `${slot.session_time_start} - ${slot.session_time_end}`;

            if (!map[timeKey]) {
                map[timeKey] = { time: timeKey, days: {} };
            }

            map[timeKey].days[slot.session_day] = slot;
        });

        return Object.values(map);
    });

    // TIME COLOR CHECKERS
    const isMorning = (t) => /^0[5-9]:/.test(t);
    const isAfternoon = (t) => /^1[2-5]:/.test(t);
    const isEvening = (t) => /^1[7-9]:/.test(t);
    const isNight = (t) => /^2[0-3]:/.test(t);

    // MODALS + FORM
    const isCreateModal = ref(false);
    const isEditModal = ref(false);
    const errors = ref({});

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
            session_day: "",
            session_time_start: null,
            session_time_end: null,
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
            // IMPORTANT FIX
            shift_id: slot.shift_id ?? slot.shift?.id ?? null,
            school_id: slot.school_id ?? slot.school?.id ?? null,

            session_time_start: dayjs(slot.session_time_start, "HH:mm"),
            session_time_end: dayjs(slot.session_time_end, "HH:mm"),
            is_active: slot.is_active,
        };

        errors.value = {};
        isEditModal.value = true;
    };



    // CREATE
    const submitCreate = () => {
        const payload = {
            ...form.value,
            session_time_start: dayjs(form.value.session_time_start).format("HH:mm"),
            session_time_end: dayjs(form.value.session_time_end).format("HH:mm"),
        };

        axios
            .post("/timeslots", payload)
            .then(() => {

                message.success("Time Slot Created");
                
                isCreateModal.value = false;

                router.get('/timeslots')

            })
            .catch((err) => {
                errors.value = err.response?.data?.errors || {};
                message.error("Create Failed");
            });
    };

    // UPDATE
    const submitUpdate = () => {
        const payload = {
            ...form.value,
            session_time_start: dayjs(form.value.session_time_start).format("HH:mm"),
            session_time_end: dayjs(form.value.session_time_end).format("HH:mm"),
        };

        axios
            .put(`/timeslots/${form.value.id}`, payload)
            .then(() => {
                message.success("Time Slot Updated");
                isEditModal.value = false;
                router.reload();  // ⬅ reload only table data

                router.get('/timeslots')
            })
            .catch((err) => {
                errors.value = err.response?.data?.errors || {};
                message.error("Update Failed");
            });
    };

    // DELETE
    const deleteSlot = (id) => {
        axios
            .delete(`/timeslots/${id}`)
            .then(() => message.success("Deleted"))
            .catch(() => message.error("Delete Failed"));
    };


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

</script>

<!-- ===================================================================================== -->

<template>
    <AuthenticatedLayout header-title="📅 Weekly Timetable">


            <!-- WEEK TABLE -->
            <table class="w-full border  text-sm" style="width: 100%;">
                <thead>
                    <tr class=" text-center">
                        <th class="px-2 py-2 border">Session Time</th>
                        <th v-for="d in days" :key="d" class="px-2 py-2 border">{{ d }}</th>
                    </tr>
                </thead>

                <tbody>
                    <tr v-for="row in groupedSlots" :key="row.time">

                        <!-- TIME CELL -->
                        <td class="time-cell border" :class="{
                            'morning-time': isMorning(row.time),
                            'afternoon-time': isAfternoon(row.time),
                            'evening-time': isEvening(row.time),
                            'night-time': isNight(row.time)
                        }">
                            {{ row.time }}
                        </td>

                        <!-- COLUMN PER DAY -->
                        <template v-for="d in days">

                            <!-- EXIST -->
                            <td v-if="row.days[d]" :key="d" class="border text-center">
                                <div class=" flex justify-between items-center">

                                    <div>
                                        <div class="font-semibold">{{ row.days[d].label }}</div>
                                        <div class="text-xs">
                                            {{ row.days[d].shift?.name_kh ?? "" }}
                                        </div>
                                    </div>

                                    <div class="flex p-3">
                                   <a-space>
                                        <a-button size="small" @click="openEdit(row.days[d])">
                                            Edit
                                        </a-button>

                                        <a-popconfirm title="Delete?" @confirm="deleteSlot(row.days[d].id)">
                                            <a-button size="small" danger>Delete</a-button>
                                        </a-popconfirm>
</a-space>
                                    </div>

                                </div>
                            </td>

                            <!-- EMPTY CELL WITH ADD -->
                            <td v-else :key="d + '_empty'" class="border  text-center">
                                <a-button size="small" @click="openCreateFromGrid(row.time, d)">
                                    + Add
                                </a-button>
                            </td>

                        </template>

                    </tr>
                </tbody>

            </table>

            <!-- ADD BUTTON -->
            <div class="mt-4">
                <a-button type="primary" @click="openCreate">+ Create Time Slot</a-button>
            </div>
       <!-- <a-float-button @click="handleClick" /> -->

        <!-- ==================== CREATE MODAL ==================== -->
        <a-modal v-model:open="isCreateModal" title="Create Time Slot" ok-text="Create" @ok="submitCreate">
            <a-form layout="vertical">
               <a-flex wrap="wrap" gap="small">

  
                <a-form-item label="Label" :help="errors.label?.[0]" :validate-status="errors.label ? 'error' : ''">
                    <a-input v-model:value="form.label" style="width: 100px;" />
                </a-form-item>

                <a-form-item label="Day" :help="errors.session_day?.[0]"
                    :validate-status="errors.session_day ? 'error' : ''">
                    <a-select v-model:value="form.session_day" style="width: 100px;">
                        <a-select-option v-for="d in days" :key="d" :value="d">{{ d }}</a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Start Time" :help="errors.session_time_start?.[0]"
                    :validate-status="errors.session_time_start ? 'error' : ''">
                    <a-time-picker v-model:value="form.session_time_start" format="HH:mm"  style="width: 100px;" />
                </a-form-item>

                <a-form-item label="End Time" :help="errors.session_time_end?.[0]"
                    :validate-status="errors.session_time_end ? 'error' : ''">
                    <a-time-picker v-model:value="form.session_time_end" format="HH:mm"  style="width: 100px;" />
                </a-form-item>

                <a-form-item label="Shift" :help="errors.shift_id?.[0]"
                    :validate-status="errors.shift_id ? 'error' : ''">
                    <a-select v-model:value="form.shift_id" style="width: 100px;">
                        <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">
                            {{ sh.name_kh }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="School" :help="errors.school_id?.[0]"
                    :validate-status="errors.school_id ? 'error' : ''">
                    <a-select v-model:value="form.school_id" style="width: 100px;">
                        <a-select-option v-for="sc in schools" :key="sc.id" :value="sc.id">
                            {{ sc.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Active">
                    <a-switch v-model:checked="form.is_active" size="large" />
                </a-form-item> 
                </a-flex>

            </a-form>
        </a-modal>

        <!-- ==================== EDIT MODAL ==================== -->
        <a-modal v-model:open="isEditModal" title="Edit Time Slot" ok-text="Update" @ok="submitUpdate">
            <a-form layout="vertical">

                <a-flex wrap="wrap" gap="small">

  
                <a-form-item label="Label" :help="errors.label?.[0]" :validate-status="errors.label ? 'error' : ''">
                    <a-input v-model:value="form.label"  style="width: 100px;" />
                </a-form-item>

                <a-form-item label="Day" :help="errors.session_day?.[0]"
                    :validate-status="errors.session_day ? 'error' : ''">
                    <a-select v-model:value="form.session_day" style="width: 100px;">
                        <a-select-option v-for="d in days" :key="d" :value="d">{{ d }}</a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Start Time" :help="errors.session_time_start?.[0]"
                    :validate-status="errors.session_time_start ? 'error' : ''">
                    <a-time-picker v-model:value="form.session_time_start" format="HH:mm" style="width: 100px;" />
                </a-form-item>

                <a-form-item label="End Time" :help="errors.session_time_end?.[0]"
                    :validate-status="errors.session_time_end ? 'error' : ''">
                    <a-time-picker v-model:value="form.session_time_end" format="HH:mm" style="width: 100px;" />
                </a-form-item>

                <a-form-item label="Shift" :help="errors.shift_id?.[0]"
                    :validate-status="errors.shift_id ? 'error' : ''">
                    <a-select v-model:value="form.shift_id" style="width: 100px;">
                        <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">
                            {{ sh.name_kh }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="School" :help="errors.school_id?.[0]"
                    :validate-status="errors.school_id ? 'error' : ''">
                    <a-select v-model:value="form.school_id" style="width: 100px;">
                        <a-select-option v-for="sc in schools" :key="sc.id" :value="sc.id">
                            {{ sc.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Active">
                    <a-switch v-model:checked="form.is_active" />
                </a-form-item>
                </a-flex>

            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<!-- ===================================================================================== -->

<style scoped>
    .time-cell {
        font-weight: bold;
        padding: 10px;
        text-align: center;
    }

    .morning-time {
        background: #d1f5d3;
        color: #2e7d32;
    }

    .afternoon-time {
        background: #fff8c5;
        color: #bfa600;
    }

    .evening-time {
        background: #ffd5e566;
        color: #b21750;
    }

    .night-time {
        background: #d6e4ff;
        color: #1f3c88;
    }

    .session-wrapper {
        padding: 6px;
        background: #f7f7f727;
        border-radius: 6px;
    }

    .empty-cell {
        background: #f2f2f24c;
        height: 55px;
    }
</style>
