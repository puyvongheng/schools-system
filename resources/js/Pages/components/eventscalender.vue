<script setup>
    import { ref } from 'vue'
    import dayjs from 'dayjs'

    // Reactive date for calendar
    const value = ref(dayjs())

    // Static events list (with full datetime)
    const events = [
        { type: 'success', content: 'Meeting', datetime: '2025-09-08 10:30' },
        { type: 'success', content: 'Meeting', datetime: '2025-09-08 11:30' },
        { type: 'success', content: 'Meeting', datetime: '2025-09-08 09:30' },
        { type: 'warning', content: 'Conference', datetime: '2025-09-10 14:00' },
        { type: 'error', content: 'Deadline', datetime: '2025-09-30 18:00' }
    ]

    // Function to get events for the current day
    const getListData = (current) => {
        const now = dayjs()
        return events
            .filter(event => dayjs(event.datetime).isSame(current, 'day'))
            .sort((a, b) => dayjs(a.datetime).unix() - dayjs(b.datetime).unix())
            .map(event => {
                const eventTime = dayjs(event.datetime)
                const isActive = now.isSame(eventTime, 'minute')
                return {
                    type: event.type,
                    content: event.content,
                    time: eventTime.format('HH:mm'),
                    isActive
                }
            })
    }




















</script>

<template>

                <a-calendar v-model:value="value">
                    <!-- Render events per day -->
                    <template #dateCellRender="{ current }">
                        <ul class="events" style="list-style: none; margin: 0; padding: 0;">
                            <li v-for="item in getListData(current)" :key="item.content + item.time"
                                style="margin-bottom: 2px;">
                                <a-badge :status="item.type" :text="`${item.time} ${item.content}`" />
                            </li>
                        </ul>
                    </template>
                </a-calendar>
       


</template>






