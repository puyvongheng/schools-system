<script setup>
    import VueApexCharts from "vue3-apexcharts";

    const options = {
        chart: { type: "bar", toolbar: { show: false } },
        plotOptions: {
            bar: { columnWidth: "50%", borderRadius: 6 },
        },
        dataLabels: { enabled: true },
        xaxis: {
            categories: ["ឆ្នាំទី ១", "ឆ្នាំទី ២", "ឆ្នាំទី ៣", "ឆ្នាំទី ៤"],
        },
        title: { text: "ពិន្ទុតាមឆ្នាំ និង ឆមាស", align: "center" },
    }

    const series = [
        { name: "ឆមាសទី ១", data: [75, 78, 80, 83] },
        { name: "ឆមាសទី ២", data: [82, 85, 88, 90] },
    ]
</script>

<template>
    <VueApexCharts type="bar" height="300" :options="options" :series="series" />
</template>






