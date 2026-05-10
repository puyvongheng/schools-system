<template>
    <a-card title="កំណត់ពេលវេលាបង្រៀន">
        <a-table :data-source="timeSlots" row-key="id" size="small" :loading="loading" pagination="false"   
            bordered
            :scroll="{ x: 'max-content' }">
            <a-table-column title="ថ្ងៃ" dataIndex="session_day" />

            <a-table-column title="ម៉ោង">
                <template #default="{ record }">
                    {{ record.session_time_start }} - {{ record.session_time_end }}
                </template>
            </a-table-column>

            <a-table-column title="វេន">
                <template #default="{ record }">
                    {{ record.shift?.name_kh ?? '-' }}
                </template>
            </a-table-column>

            <a-table-column title="បង្រៀន">
                <template #default="{ record }">
                    <a-switch :checked="assignedIds.includes(record.id)" :loading="savingId === record.id"
                        @change="val => toggle(record.id, val)" />
                </template>
            </a-table-column>
        </a-table>
    </a-card>
</template>

<script setup>
    import { ref, onMounted } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    /* =========================
     | PROPS
     ========================= */
    const props = defineProps({
        teacherId: {
            type: Number,
            required: true,
        },
    })

    /* =========================
     | STATE
     ========================= */
    const timeSlots = ref([])
    const assignedIds = ref([])
    const loading = ref(false)
    const savingId = ref(null)

    /* =========================
     | LOAD DATA
     ========================= */
    const loadData = async () => {
        loading.value = true
        try {
            const [slotsRes, assignedRes] = await Promise.all([
                axios.get('/time-slots'),
                axios.get(`/teachers/${props.teacherId}/teaching-time`),
            ])

            timeSlots.value = slotsRes.data
            assignedIds.value = assignedRes.data
        } catch {
            message.error('បរាជ័យក្នុងការទាញទិន្នន័យ')
        } finally {
            loading.value = false
        }
    }

    onMounted(loadData)

    /* =========================
     | TOGGLE
     ========================= */
    const toggle = async (timeSlotId, checked) => {
        savingId.value = timeSlotId
        try {
            await axios.post(
                route('teachers.teaching-time.toggle'),
                {
                    teacher_id: props.teacherId,
                    time_slot_id: timeSlotId,
                    checked,
                }
            )

            if (checked) {
                assignedIds.value.push(timeSlotId)
            } else {
                assignedIds.value = assignedIds.value.filter(
                    id => id !== timeSlotId
                )
            }

            message.success(
                checked ? 'បានកំណត់ពេលបង្រៀន' : 'បានដកចេញ'
            )
        } catch {
            message.error('បរាជ័យ')
        } finally {
            savingId.value = null
        }
    }
</script>






