<template>
    <a-card title="កំណត់ពេលវេលាបង្រៀន" :bordered="false":body-style="{ padding: '1px' }" >
        <!-- WEEK TABLE -->
        <div class="overflow-x-auto">
            <table class="w-full border text-sm w-100    table-auto"  >
            <thead>
                <tr class="text-center">
                    <th class="px-2 py-2 border">Session Time</th>
                    <th v-for="d in days" :key="d" class="px-2 py-2 border">
                        {{ d }}
                    </th>
                </tr>
            </thead>

            <tbody>
                <tr v-for="row in groupedSlots" :key="row.time">
                    <!-- TIME CELL -->
                    <td
                        class="time-cell border"
                        :class="timeClass(row.time)"
                    >
                        {{ row.time }}
                    </td>

                    <!-- PER DAY -->
                    <td
                        v-for="d in days"
                        :key="d"
                        class="border text-center"
                    >
                        <template v-if="row.days[d]">
                            <div class="p-2 space-y-1">
                             
                                <div class="text-xs text-gray-500">
                                    {{ row.days[d].shift?.name_kh ?? '' }}
                                </div>

                                <a-switch
                                    :checked="assignedIds.includes(row.days[d].id)"
                                    :loading="savingId === row.days[d].id"
                                    @change="val => toggle(row.days[d].id, val)"
                                />
                            </div>
                        </template>

                        <template v-else>
                            <span class="text-xs text-gray-300"></span>
                        </template>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </a-card>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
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

const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']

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
    } catch (e) {
        console.error(e)
        message.error('បរាជ័យក្នុងការទាញទិន្នន័យ')
    } finally {
        loading.value = false
    }
}

onMounted(loadData)

/* =========================
 | GROUP BY TIME
 ========================= */
const groupedSlots = computed(() => {
    const map = {}

    timeSlots.value.forEach(slot => {
        const timeKey = `${slot.session_time_start} - ${slot.session_time_end}`

        if (!map[timeKey]) {
            map[timeKey] = { time: timeKey, days: {} }
        }

        map[timeKey].days[slot.session_day] = slot
    })

    return Object.values(map)
})

/* =========================
 | TOGGLE ASSIGN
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
    } catch (e) {
        console.error(e)
        message.error('បរាជ័យ')
    } finally {
        savingId.value = null
    }
}

/* =========================
 | TIME COLOR
 ========================= */
const timeClass = (time) => {
    if (/^0[5-9]:/.test(time)) return 'morning-time'
    if (/^1[2-5]:/.test(time)) return 'afternoon-time'
    if (/^1[7-9]:/.test(time)) return 'evening-time'
    if (/^2[0-3]:/.test(time)) return 'night-time'
    return ''
}
</script>

<style>
/* Optional: Make sure the scroll works nicely */
.overflow-x-auto {
  overflow-x: auto;
  -webkit-overflow-scrolling: touch; /* smooth scrolling on mobile */
}
</style>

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
    background: #ffd5e5;
    color: #b21750;
}

.night-time {
    background: #d6e4ff;
    color: #1f3c88;
}
</style>






