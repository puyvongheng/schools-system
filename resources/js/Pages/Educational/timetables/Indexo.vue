<script setup>
    import { ref, computed } from "vue";
    import { usePage, router } from "@inertiajs/vue3";

    import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
    import {
        Table,
        Card,
        Tag,
        Modal,
        Form,
        Select,
        InputNumber,
        Button,
        Space,
    } from "ant-design-vue";

    const props = usePage().props;

    // ===================== PROPS =====================
    const timetables = computed(() => props.timetables);
    const grouped = computed(() => props.grouped);

    const majors = computed(() => props.majors);
    const teachers = computed(() => props.teachers);
    const rooms = computed(() => props.rooms);
    const timeSlots = computed(() => props.timeSlots);
    const semesters = computed(() => props.semesters);
    const academicYears = computed(() => props.academicYears);

    // ===================== FILTERS =====================
    const filter = ref({
        major_id: null,
        teacher_id: null,
        room_id: null,
        semester_id: null,
        day: null,
    });

    const applyFilter = () => {
        router.get("/timetables", filter.value, { preserveState: true });
    };

    // ===================== DAYS =====================
    const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

    // ===================== TABLE COLUMNS =====================
    const columns = [
        { title: "Time", dataIndex: "time", key: "time", width: 160 },
        ...days.map((d) => ({
            title: d,
            dataIndex: d,
            key: d,
            align: "center",
        })),
    ];

    // Convert backend grouped → table rows
    const tableData = computed(() =>
        Object.entries(grouped.value).map(([time, row]) => {
            const rowData = { time };
            days.forEach((day) => {
                rowData[day] = row[day]
                    ? {
                        id: row[day].id,
                        major_id: row[day].major_id,
                        teacher_id: row[day].teacher_id,
                        room_id: row[day].room_id,
                        subject: row[day].subject,
                        teacher: row[day].teacher,
                        room: row[day].room,
                    }
                    : null;
            });
            return rowData;
        })
    );

    // ===================== CREATE + EDIT FORM =====================
    const isCreateModal = ref(false);
    const isEditModal = ref(false);

    const form = ref({
        id: null,
        major_id: null,
        teacher_id: null,
        room_id: null,
        time_slots_id: null,
        academic_year_id: null,
        semester_id: null,
        batch: null,
    });

    // Create modal
    const openCreate = () => {
        form.value = {
            major_id: null,
            teacher_id: null,
            room_id: null,
            time_slots_id: null,
            academic_year_id: null,
            semester_id: null,
            batch: null,
        };
        isCreateModal.value = true;
    };

    // Edit modal
    const openEdit = (record, day) => {
        if (!record[day]) return;

        form.value = { ...record[day] };
        isEditModal.value = true;
    };

    // Create submit
    const submitCreate = () => {
        router.post("/timetables", form.value, {
            onSuccess: () => (isCreateModal.value = false),
        });
    };

    // Update submit
    const submitUpdate = () => {
        router.put(`/timetables/${form.value.id}`, form.value, {
            onSuccess: () => (isEditModal.value = false),
        });
    };
</script>

<template>
    <AuthenticatedLayout header-title="📚 Timetable Management">
        <div class="p-4">
<pre>
    {{ majors }}

</pre>            <!-- FILTERS CARD -->
            <a-card class="mb-4" title="Filters">
                <Space wrap>

                    <Select placeholder="Major" allowClear style="width: 180px" v-model:value="filter.major_id">
                        <Select.Option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </Select.Option>
                    </Select>

                    <Select placeholder="Teacher" allowClear style="width: 180px" v-model:value="filter.teacher_id">
                        <Select.Option v-for="t in teachers" :key="t.id" :value="t.id">
                            {{ t.user_information.full_name }}
                        </Select.Option>
                    </Select>

                    <Select placeholder="Room" allowClear style="width: 150px" v-model:value="filter.room_id">
                        <Select.Option v-for="r in rooms" :key="r.id" :value="r.id">
                            {{ r.name }}
                        </Select.Option>
                    </Select>

                    <Select placeholder="Semester" allowClear style="width: 150px" v-model:value="filter.semester_id">
                        <Select.Option v-for="s in semesters" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </Select.Option>
                    </Select>

                    <Select placeholder="Day" allowClear style="width: 120px" v-model:value="filter.day"
                        :options="days.map((d) => ({ label: d, value: d }))" />

                    <Button type="primary" @click="applyFilter">Apply</Button>
                </Space>
            </a-card>

            <!-- CREATE BUTTON -->
            <a-button type="primary" class="mb-3" @click="openCreate">
                + Create Timetable
            </a-button>

            <!-- TIMETABLE TABLE -->
            <a-card title="Weekly Timetable" bordered>
                <a-table :columns="columns" :data-source="tableData" bordered row-key="time">
                    <template #bodyCell="{ column, record }">
                        <!-- Time Column -->
                        <template v-if="column.dataIndex === 'time'">
                            <strong class="text-blue-600">{{ record.time }}</strong>
                        </template>

                        <!-- Day Columns -->
                        <template v-else>
                            <div v-if="record[column.dataIndex]" class="p-2 cursor-pointer hover:bg-gray-100 rounded"
                                @click="openEdit(record, column.dataIndex)">
                                <Tag color="blue" class="block text-center mb-1">
                                    {{ record[column.dataIndex].subject }}
                                </Tag>
                                <div class="text-xs text-gray-700">
                                    👨‍🏫 {{ record[column.dataIndex].teacher }} <br />
                                    🚪 {{ record[column.dataIndex].room }}
                                </div>
                            </div>

                            <div v-else class="text-gray-400 text-center cursor-pointer hover:bg-gray-50"
                                @click="openCreate">
                                +
                            </div>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- CREATE MODAL -->
        <Modal v-model:open="isCreateModal" title="Create Timetable" @ok="submitCreate">
            <Form layout="vertical">

                <Form.Item label="Major">
                    <Select v-model:value="form.major_id">
                        <Select.Option v-for="m in majors" :key="m.id" :value="m.id">{{ m.name }}</Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Teacher">
                    <Select v-model:value="form.teacher_id">
                        <Select.Option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.user_information.full_name
                            }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Room">
                    <Select v-model:value="form.room_id">
                        <Select.Option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.name }}</Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Time Slot">
                    <Select v-model:value="form.time_slots_id">
                        <Select.Option v-for="ts in timeSlots" :key="ts.id" :value="ts.id">
                            {{ ts.session_day }} — {{ ts.session_time_start }} → {{ ts.session_time_end }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Semester">
                    <Select v-model:value="form.semester_id">
                        <Select.Option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Batch">
                    <InputNumber v-model:value="form.batch" style="width: 100%" />
                </Form.Item>

            </Form>
        </Modal>

        <!-- EDIT MODAL -->
        <Modal v-model:open="isEditModal" title="Edit Timetable" @ok="submitUpdate">
            <Form layout="vertical">

                <Form.Item label="Major">
                    <Select v-model:value="form.major_id">
                        <Select.Option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Teacher">
                    <Select v-model:value="form.teacher_id">
                        <Select.Option v-for="t in teachers" :key="t.id" :value="t.id">
                            {{ t.user_information.full_name }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Room">
                    <Select v-model:value="form.room_id">
                        <Select.Option v-for="r in rooms" :key="r.id" :value="r.id">
                            {{ r.name }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Time Slot">
                    <Select v-model:value="form.time_slots_id">
                        <Select.Option v-for="ts in timeSlots" :key="ts.id" :value="ts.id">
                            {{ ts.session_day }} — {{ ts.session_time_start }} → {{ ts.session_time_end }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Semester">
                    <Select v-model:value="form.semester_id">
                        <Select.Option v-for="s in semesters" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Batch">
                    <InputNumber v-model:value="form.batch" style="width: 100%" />
                </Form.Item>

            </Form>
        </Modal>
    </AuthenticatedLayout>
</template>
