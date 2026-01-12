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


    <AuthenticatedLayout header-title="Student Dashboard">
        <a-row :gutter="[24, 24]" class="mt-6">


         <pre>{{ all_subjects }}</pre>
            <!-- Radar chart if has score -->
            <a-col :xs="24" :lg="12" v-if="hasScore">
                <SubjectRadar :subjects="all_subjects" />
            </a-col>

          <!-- List only if no score -->
            <a-col :xs="24" :lg="12" v-else>
                <SubjectList :subjects="all_subjects" />
            </a-col>


        </a-row>

      <!-- Timetable -->
        <Timetable :timetables="timetables" />

      <Link href="/my_register">
        <a-button block type="primary">
            My Register
        </a-button>
        </Link>
        
    </AuthenticatedLayout>
</template>
