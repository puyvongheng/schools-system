<script setup>
    import { computed } from 'vue'
    import VueApexCharts from "vue3-apexcharts";

    const props = defineProps({
        subjects: { type: Array, required: true }
    })

    const options = computed(() => ({
        chart: { type: "radar", toolbar: { show: false } },
        labels: props.subjects.map(s => s.name),
        yaxis: { max: 100 }
    }))

    const series = computed(() => [
        {
            name: "ពិន្ទុសិស្ស",
            data: props.subjects.map(s => s.score ?? 0)
        }
    ])
</script>

<template>
    <VueApexCharts type="radar" height="350" :options="options" :series="series" />
</template>






