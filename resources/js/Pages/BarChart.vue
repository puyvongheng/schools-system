<template>
    <a-card class="modern-3d-card" :bordered="false">
        <template #title>
            <div class="card-header">
              
                <div class="header-content">
                    <span class="header-title">{{ title }}</span>
                    <span v-if="subtitle" class="header-subtitle">{{ subtitle }}</span>
                </div>
            </div>
        </template>

        <template #extra>
            <slot name="extra"></slot>
        </template>

        <div class="canvas-container" ref="containerRef">
            <canvas ref="chartRef" :style="{ height: height + 'px' }"></canvas>
        </div>
    </a-card>
</template>

<script setup>
    import { ref, shallowRef, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
    import { Chart, registerables } from 'chart.js'

    Chart.register(...registerables)

    const props = defineProps({
        title: { type: String, default: 'Analytics Overview' },
        subtitle: { type: String, default: '' },
        type: { type: String, default: 'bar' },
        data: {
            type: Object,
            default: () => ({ labels: [], datasets: [] }),
        },
        height: { type: Number, default: 350 },
        themeColor: { type: String, default: '#5B86E5' }
    })

    const chartRef = ref(null)
    const containerRef = ref(null)
    // Use shallowRef for Chart instance to prevent Vue from making the heavy Chart object reactive (Performance boost)
    const chartInstance = shallowRef(null)
    let resizeObserver = null

    // 🎨 Utility: Modern Hex to RGBA
    const hexToRgba = (hex, alpha = 1) => {
        if (!hex) return `rgba(0,0,0,${alpha})`;
        if (hex.startsWith('rgb')) return hex.replace(')', `, ${alpha})`).replace('rgb', 'rgba');

        const cleanHex = hex.replace('#', '');
        const bigint = parseInt(cleanHex, 16);
        const r = (bigint >> 16) & 255;
        const g = (bigint >> 8) & 255;
        const b = bigint & 255;

        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }

    // 🖌 Gradient Generator
    const createGradient = (ctx, area, color) => {
        const gradient = ctx.createLinearGradient(0, area.bottom, 0, area.top)
        gradient.addColorStop(0, hexToRgba(color, 0.2)) // Transparent bottom
        gradient.addColorStop(0.5, hexToRgba(color, 0.6))
        gradient.addColorStop(1, hexToRgba(color, 1))   // Solid top
        return gradient
    }

    // 🔦 Plugin: 3D Shadow & Glow
    const modernEffectsPlugin = {
        id: 'modernEffects',
        beforeDatasetsDraw: (chart) => {
            const { ctx } = chart
            ctx.save()
            // Generic shadow for depth
            ctx.shadowColor = 'rgba(0, 0, 0, 0.1)'
            ctx.shadowBlur = 10
            ctx.shadowOffsetX = 4
            ctx.shadowOffsetY = 4
        },
        afterDatasetsDraw: (chart) => {
            chart.ctx.restore()
        }
    }

    // ⚙️ Chart Configuration
    const getChartConfig = () => {
        return {
            type: props.type,
            data: JSON.parse(JSON.stringify(props.data)), // Deep copy init
            plugins: [modernEffectsPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                animation: {
                    duration: 1000,
                    easing: 'easeOutQuart',
                },
                layout: { padding: 10 },
                scales: getScales(props.type),
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 20,
                            font: { family: "'Poppins', sans-serif", size: 12 },
                            color: '#8c8c8c'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: 'rgba(255, 255, 255, 0.8)',
                        titleColor: '#1f1f1f',
                        bodyColor: '#666',
                        borderColor: 'rgba(255, 255, 255, 0.5)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 12,
                        displayColors: true,
                        boxPadding: 6,
                        usePointStyle: true,
                        titleFont: { family: "'Poppins', sans-serif", size: 13, weight: '600' },
                        bodyFont: { family: "'Poppins', sans-serif", size: 12 },
                        // Glassmorphism effect via CSS class reference isn't possible in canvas, 
                        // so we mimic with high transparency white + blur context (hard in canvas)
                        // or standard clean styling.
                    }
                },
                elements: {
                    bar: { borderRadius: 6, borderSkipped: false },
                    line: { tension: 0.4, borderWidth: 3 },
                    point: { radius: 0, hoverRadius: 6, hitRadius: 30 }
                }
            }
        }
    }

    const getScales = (type) => {
        if (['pie', 'doughnut', 'polarArea'].includes(type)) return {}

        return {
            x: {
                grid: { display: false, drawBorder: false },
                ticks: {
                    font: { family: "'Poppins', sans-serif", size: 11 },
                    color: '#9ca3af'
                }
            },
            y: {
                border: { display: false },
                grid: {
                    color: '#f3f4f6',
                    borderDash: [5, 5]
                },
                ticks: {
                    font: { family: "'Poppins', sans-serif", size: 11 },
                    color: '#9ca3af',
                    padding: 10
                }
            }
        }
    }

    // 🎨 Dynamic Styling Logic
    const styleDatasets = (chart) => {
        const ctx = chart.ctx
        const area = chart.chartArea

        if (!area) return

        chart.data.datasets.forEach((dataset, i) => {
            // Colors
            const baseColors = Array.isArray(dataset.backgroundColor)
                ? dataset.backgroundColor
                : [dataset.backgroundColor || props.themeColor]

            const color = baseColors[i % baseColors.length]

            // Type Specifics
            if (props.type === 'line') {
                // Gradient Fill for Line
                const gradient = ctx.createLinearGradient(0, area.bottom, 0, area.top)
                gradient.addColorStop(0, hexToRgba(color, 0.0))
                gradient.addColorStop(1, hexToRgba(color, 0.25))

                dataset.backgroundColor = gradient
                dataset.borderColor = color
                dataset.pointBackgroundColor = '#fff'
                dataset.pointBorderColor = color
                dataset.pointBorderWidth = 2
                dataset.fill = true
            }
            else if (props.type === 'bar') {
                dataset.backgroundColor = baseColors.map(c => createGradient(ctx, area, c))
                dataset.hoverBackgroundColor = baseColors.map(c => hexToRgba(c, 0.8))
            }
        })
    }

    const initChart = async () => {
        await nextTick()
        if (!chartRef.value) return

        const ctx = chartRef.value.getContext('2d')
        const config = getChartConfig()

        chartInstance.value = new Chart(ctx, config)

        // Initial style application
        // We need a slight delay or plugin hook for gradient because chartArea is null initially
        chartInstance.value.update()
    }

    // 🔄 Intelligent Update Strategy
    const updateChart = () => {
        if (!chartInstance.value) return

        // Update Datasets
        chartInstance.value.data = JSON.parse(JSON.stringify(props.data))

        // Re-apply styles (gradients need recalculation)
        styleDatasets(chartInstance.value)

        chartInstance.value.update('active') // Smooth transition
    }

    // 🖥 Resize Handler
    const handleResize = () => {
        if (chartInstance.value) {
            chartInstance.value.resize()
            styleDatasets(chartInstance.value)
            chartInstance.value.update('none')
        }
    }

    watch(() => props.data, updateChart, { deep: true })

    watch(() => props.type, () => {
        // If type changes, we must destroy and recreate
        if (chartInstance.value) chartInstance.value.destroy()
        initChart()
    })

    onMounted(() => {
        initChart()

        // Modern Resize Observer for container
        resizeObserver = new ResizeObserver(() => {
            window.requestAnimationFrame(handleResize)
        })
        if (containerRef.value) resizeObserver.observe(containerRef.value)
    })

    onBeforeUnmount(() => {
        if (chartInstance.value) chartInstance.value.destroy()
        if (resizeObserver) resizeObserver.disconnect()
    })
</script>

<style scoped>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap');

    .header-content {
        display: flex;
        flex-direction: column;
    }

    .header-title {
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        font-size: 16px;
        color: #1f1f1f;
        line-height: 1.2;
    }

    .header-subtitle {
        font-family: 'Poppins', sans-serif;
        font-size: 12px;
        color: #8c8c8c;
        margin-top: 2px;
    }

    .canvas-container {
        position: relative;
        width: 100%;
        /* Create a separate layer for GPU acceleration */
        transform: translateZ(0);
    }

    /* Ant Design Overrides for cleaner look */
    :deep(.ant-card-head) {
        border-bottom: 1px solid rgba(0, 0, 0, 0.03);
        padding: 16px 24px;
        min-height: auto;
    }

    :deep(.ant-card-body) {
        padding: 20px 24px 24px;
    }

    /* Tooltip Customization (if not using canvas tooltip) */
    :deep(.chartjs-tooltip) {
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
</style>