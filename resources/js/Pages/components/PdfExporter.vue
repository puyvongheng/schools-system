<template>
    <!-- 🟢 Trigger Button -->
    <a-button type="primary" @click="startGeneration" :loading="isGenerating">
        <template #icon>
            <FilePdfOutlined />
        </template>
        <slot name="button-label">Export PDF</slot>
    </a-button>

    <!-- 🟡 Progress Modal -->
    <a-modal v-model:open="isGenerating" :title="modalTitle" :closable="false" :footer="null" centered
        :maskClosable="false">
        <div class="text-center py-4">
            <a-progress type="circle" :percent="progress" :status="progressStatus" :width="80" />
            <p class="text-center mt-4 text-gray-600 font-medium text-lg">{{ statusText }}</p>
        </div>
    </a-modal>

    <!-- 🔵 Preview Drawer -->
    <a-drawer v-model:open="showDrawerInternal" width="85%" :title="drawerTitle" placement="right"
        :bodyStyle="{ padding: 0, overflow: 'hidden' }">
        <!-- ✨ Drawer Header Actions (Download & New Tab) -->
        <template #extra>
            <a-space>
                <a-tooltip title="Open in New Tab">
                    <a-button @click="openInNewTabAction">
                        <template #icon>
                            <ExportOutlined />
                        </template>
                        New Tab
                    </a-button>
                </a-tooltip>

                <a-tooltip title="Download File">
                    <a-button type="primary" @click="downloadFileAction">
                        <template #icon>
                            <DownloadOutlined />
                        </template>
                        Download
                    </a-button>
                </a-tooltip>
            </a-space>
        </template>

        <!-- 📄 PDF Viewer -->
        <div class="relative w-full h-full bg-gray-50">
            <a-spin v-if="!pdfBlobUrl" tip="Loading Viewer..." class="absolute inset-0 m-auto" />

            <iframe v-else :src="pdfBlobUrl" style="width: 100%; height: calc(100vh - 55px);"></iframe>

        </div>
    </a-drawer>
</template>

<script setup>
    import { ref, computed, onUnmounted } from 'vue'
    import { FilePdfOutlined, DownloadOutlined, ExportOutlined } from '@ant-design/icons-vue'
    import { message } from 'ant-design-vue'

    const props = defineProps({
        pdfUrl: { type: String, required: true },
        modalTitle: { type: String, default: 'កំពុងបង្កើត PDF...' },
        drawerTitle: { type: String, default: 'មើលឯកសារ (Preview)' },
        showDrawer: { type: Boolean, default: true }, // Logic: If true, opens drawer. If false, downloads directly.
    })

    // State
    const isGenerating = ref(false)
    const showDrawerInternal = ref(false)
    const progress = ref(0)
    const statusText = ref('កំពុងរៀបចំទិន្នន័យ...')
    const pdfBlobUrl = ref(null) // Stores the local Object URL
    const detectedFileName = ref('document.pdf') // Stores filename from server

    // Computed Status for Progress Bar
    const progressStatus = computed(() => {
        if (progress.value === 100) return 'success'
        if (progress.value < 0) return 'exception'
        return 'active'
    })

    // Cleanup memory when component is destroyed
    onUnmounted(() => {
        if (pdfBlobUrl.value) {
            window.URL.revokeObjectURL(pdfBlobUrl.value)
        }
    })

    /** 
     * 1. Start the Process 
     */
    const startGeneration = async () => {
        if (!props.pdfUrl) {
            message.error('Invalid URL')
            return
        }

        isGenerating.value = true
        progress.value = 0
        statusText.value = 'កំពុងរៀបចំទិន្នន័យ...'

        // Clean up previous blob
        if (pdfBlobUrl.value) {
            window.URL.revokeObjectURL(pdfBlobUrl.value)
            pdfBlobUrl.value = null
        }

        // Fake Progress Simulation
        const timer = setInterval(() => {
            if (progress.value < 90) {
                progress.value += Math.floor(Math.random() * 10)
                if (progress.value > 30) statusText.value = 'កំពុងបង្កើត PDF សូមរង់ចាំ...'
                if (progress.value > 80) statusText.value = 'កំពុងបញ្ចប់...'
            }
        }, 300)

        try {
            // Fetch the File
            const response = await fetch(props.pdfUrl, { cache: 'no-store' })

            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`)

            // Extract Filename from Headers
            const disposition = response.headers.get('Content-Disposition')
            if (disposition && disposition.includes('filename=')) {
                const match = disposition.match(/filename="?([^"]+)"?/)
                if (match && match[1]) {
                    detectedFileName.value = decodeURIComponent(match[1])
                }
            }

            // Create Blob URL
            const blob = await response.blob()
            pdfBlobUrl.value = window.URL.createObjectURL(blob)

            // Finish Progress
            clearInterval(timer)
            progress.value = 100
            statusText.value = 'ជោគជ័យ ✅'

            // Wait a moment for UX before switching views
            setTimeout(() => {
                isGenerating.value = false

                if (props.showDrawer) {
                    showDrawerInternal.value = true
                } else {
                    // If drawer is disabled, download immediately
                    downloadFileAction()
                }
            }, 500)

        } catch (error) {
            clearInterval(timer)
            progress.value = -1 // Error state
            statusText.value = 'បរាជ័យ (Failed) ❌'
            console.error('PDF Generation Error:', error)
            message.error('Failed to generate PDF')
            setTimeout(() => { isGenerating.value = false }, 2000)
        }
    }

    /**
     * 2. Download Action (Uses the Blob we already fetched)
     */
    const downloadFileAction = () => {
        if (!pdfBlobUrl.value) return

        const link = document.createElement('a')
        link.href = pdfBlobUrl.value
        link.download = detectedFileName.value
        document.body.appendChild(link)
        link.click()
        document.body.removeChild(link)
    }

    /**
     * 3. Open New Tab Action (Uses the Blob we already fetched)
     */
    const openInNewTabAction = () => {
        if (!pdfBlobUrl.value) return
        window.open(pdfBlobUrl.value, '_blank')
    }
</script>

<style scoped>

    /* Optional: Customize scrollbar if needed */
    iframe {
        display: block;
        background: #f0f2f5;
    }
</style>