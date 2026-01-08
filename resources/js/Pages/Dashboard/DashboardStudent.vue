<script setup>
    import { computed } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import YearScoreBar from './components/charts/YearScoreBar.vue'
    import SubjectRadar from './components/charts/SubjectRadar.vue'
    import SubjectList from './components/SubjectList.vue'
    import Timetable from './components/Timetable.vue'

    const props = defineProps({
        student: Object,
        latestEnrollment: Object,
        timetables: Array,
        all_subjects: Array,
    })

    const hasScore = computed(() =>
        props.all_subjects.some(s => s.score !== null)
    )
</script>

<template>
    <AuthenticatedLayout>
        <a-row :gutter="[24, 24]" class="mt-6">


            <!-- <a-col :xs="24" :lg="12">
                <YearScoreBar v-if="" />
            </a-col> -->

            <a-col :xs="24" :lg="12" v-if="hasScore">
                <SubjectRadar :subjects="all_subjects" />
            </a-col>

            <a-col :xs="24" :lg="12" v-else>
                <SubjectList :subjects="all_subjects" />
            </a-col>

        </a-row>

        <Timetable :timetables="timetables" />
    </AuthenticatedLayout>
</template>
