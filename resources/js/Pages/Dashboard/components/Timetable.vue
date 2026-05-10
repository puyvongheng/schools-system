<script setup>
    import { computed } from "vue";

    const props = defineProps({
        timetables: {
            type: Array,
            required: true,
        },
    });
    // Days to display
    const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

    // Detect today (Mon, Tue, ...)
    const today = computed(() => {
        const map = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
        return map[new Date().getDay()];
    });

    // Group timetable by time slot
    const groupedTimetable = computed(() => {
        const map = {};

        props.timetables.forEach((t) => {
            const timeKey =
                t.time_slot.session_time_start +
                " - " +
                t.time_slot.session_time_end;

            if (!map[timeKey]) {
                map[timeKey] = {
                    time: timeKey,
                    days: {},
                };
            }

            map[timeKey].days[t.time_slot.session_day] = t;
        });

        return Object.values(map);
    });

</script>
<template>

    <div class="p-6 rounded shadow ">
        <h2 class="text-xl font-bold mb-4 text-center">
            កាលវិភាគសិក្សា (Timetable)
        </h2>

        <div class="overflow-x-auto">
            <table class="w-full border text-sm w-100">
                <thead class="">
                    <tr>
                        <th class="border p-2">ម៉ោង</th>
                        <th v-for="day in days" :key="day" class="border p-2"
                            :style="day === today ? { backgroundColor: 'rebeccapurple', color: 'white' } : {}">
                            {{ day }}
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <tr v-for="row in groupedTimetable" :key="row.time">
                        <td class="border p-2 font-semibold">
                            {{ row.time }}
                        </td>

                        <td v-for="day in days" :key="day" class="border p-2 text-center">
                            <div v-if="row.days[day]" class="space-y-1">
                                <div class="font-bold">
                                    {{ row.days[day].subject.name }}
                                </div>
                                <div class="text-xs text-gray-600">
                                    {{ row.days[day].room.name }}
                                </div>
                                <div class="text-xs">
                                    {{ row.days[day].teacher.user_information.full_name }}
                                </div>
                            </div>

                            <div v-else class="text-gray-300">–</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</template>





