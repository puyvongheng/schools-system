<template>
    <div class="pdf-exporter-container inline-block">
        <!-- 🟢 Modern Trigger Button -->
        <Btn 
            :type="type" 
            @click="startGeneration" 
            :loading="isGenerating"
            :style="buttonStyle"
            :icon-name="fileIcon"
        >
            <slot name="button-label">{{ defaultButtonLabel }}</slot>
        </Btn>

        <!-- 🟡 Modern Progress Modal -->
        <a-modal 
            v-model:open="isGenerating" 
            :title="dynamicModalTitle" 
            :closable="false" 
            :footer="null" 
            centered
            :maskClosable="false"
            wrap-class-name="modern-modal"
        >
            <div class="text-center py-6">
                <a-progress 
                    type="circle" 
                    :percent="progress" 
                    :status="progressStatus" 
                    :width="90"
                    :stroke-color="progressColor"
                />
                <p class="text-center mt-5 text-gray-600 font-medium text-lg">{{ statusText }}</p>
            </div>
        </a-modal>

        <!-- 🔵 Preview Drawer (Only for PDF) -->
        <a-drawer 
            v-if="showDrawer"
            v-model:open="showDrawerInternal" 
            width="85%" 
            :title="drawerTitle" 
            placement="right"
            :bodyStyle="{ padding: 0, overflow: 'hidden' }"
            class="modern-drawer"
        >
            <!-- ✨ Drawer Header Actions -->
            <template #extra>
                <a-space size="middle">
                    <a-tooltip title="បើកក្នុង Tab ថ្មី (New Tab)">
                        <Btn @click="openInNewTabAction" :icon-name="ExportOutlined" text="New Tab" />
                    </a-tooltip>
 
                    <a-tooltip title="ទាញយកឯកសារ (Download)">
                        <Btn 
                            type="primary" 
                            @click="downloadFileAction" 
                            :gradient="isPdf ? 'danger' : 'success'"
                            :icon-name="DownloadOutlined" 
                            text="Download"
                        />
                    </a-tooltip>
                </a-space>
            </template>

            <!-- 📄 PDF Viewer -->
            <div class="relative w-full h-full bg-gray-100">
                <div v-if="!pdfBlobUrl" class="absolute inset-0 flex flex-col items-center justify-center">
                    <a-spin size="large" />
                    <p class="mt-4 text-gray-500">កំពុងដំណើរការបង្កើតឯកសារ...</p>
                </div>

                <iframe 
                    v-else 
                    :src="pdfBlobUrl" 
                    style="width: 100%; height: calc(100vh - 55px); border: none;"
                ></iframe>
            </div>
        </a-drawer>
    </div>
</template>

<script setup>
    import { ref, computed, onUnmounted } from 'vue'
    import { FilePdfOutlined, FileExcelOutlined, FileWordOutlined, DownloadOutlined, ExportOutlined } from '@ant-design/icons-vue'
    import { message } from 'ant-design-vue'
    import Btn from './buttons/Btn.vue'

    const props = defineProps({
        pdfUrl: { type: String, required: true },
        modalTitle: { type: String, default: '' },
        drawerTitle: { type: String, default: 'មើលឯកសារ (Preview PDF)' },
        showDrawer: { type: Boolean, default: true }, // Logic: If true -> PDF Mode. If false -> Excel Mode (Direct Download).
        exportType: { type: String, default: '' },
    })

    // State
    const isGenerating = ref(false)
    const showDrawerInternal = ref(false)
    const progress = ref(0)
    const statusText = ref('កំពុងរៀបចំទិន្នន័យ...')
    const pdfBlobUrl = ref(null) 
    const detectedFileName = ref('document') 

    // Dynamic checks based on "showDrawer" and "exportType" props
    const isWord = computed(() => props.exportType === 'word' || props.exportType === 'docx')
    const isPdf = computed(() => props.showDrawer && !isWord.value)
    
    // UI Theme based on file type
    const buttonStyle = computed(() => {
        if (isWord.value) {
            return {
              //  background: 'linear-gradient(135deg, #1890ff, #096dd9)', // Blue for Word
              //    border: 'none',
             //   color: 'white',
             //     boxShadow: '0 4px 12px rgba(24, 144, 255, 0.3)'
            }
        } else if (isPdf.value) {
            return {
            //    background: 'linear-gradient(135deg, #ff4d4f, #eb2f96)', // Red/Pink for PDF
              //    border: 'none',
             //   color: 'white',
                //  boxShadow: '0 4px 12px rgba(235, 47, 150, 0.3)'
            }
        } else {
            return {
             //   background: 'linear-gradient(135deg, #10B981, #059669)', // Emerald Green for Excel
             //     border: 'none',
               // color: 'white',
             //     boxShadow: '0 4px 12px rgba(16, 185, 129, 0.3)'
            }
        }
    })

    const progressColor = computed(() => {
        if (isWord.value) {
            return { '0%': '#1890ff', '100%': '#096dd9' }
        }
        return isPdf.value ? { '0%': '#ff4d4f', '100%': '#eb2f96' } : { '0%': '#10B981', '100%': '#059669' }
    })

    const fileIcon = computed(() => {
        if (isWord.value) return FileWordOutlined
        return isPdf.value ? FilePdfOutlined : FileExcelOutlined
    })
    
    const defaultButtonLabel = computed(() => {
        if (isWord.value) return 'Export Word'
        return isPdf.value ? 'Export PDF' : 'Export Excel'
    })
    
    const dynamicModalTitle = computed(() => {
        if (props.modalTitle) return props.modalTitle
        if (isWord.value) return 'កំពុងបង្កើតឯកសារ Word...'
        return isPdf.value ? 'កំពុងបង្កើត PDF...' : 'កំពុងបង្កើតឯកសារ Excel...'
    })

    // Computed Status for Progress Bar
    const progressStatus = computed(() => {
        if (progress.value === 100) return 'success'
        if (progress.value < 0) return 'exception'
        return 'active'
    })

    // Cleanup memory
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
            message.error('URL មិនត្រឹមត្រូវទេ (Invalid URL)')
            return
        }

        isGenerating.value = true
        progress.value = 0
        statusText.value = 'កំពុងរៀបចំទិន្នន័យ...'

        if (pdfBlobUrl.value) {
            window.URL.revokeObjectURL(pdfBlobUrl.value)
            pdfBlobUrl.value = null
        }

        // Fake Progress Simulation
        const timer = setInterval(() => {
            if (progress.value < 90) {
                progress.value += Math.floor(Math.random() * 10)
                if (progress.value > 30) {
                    statusText.value = isWord.value ? 'កំពុងបង្កើត Word សូមរង់ចាំ...' : (isPdf.value ? 'កំពុងបង្កើត PDF សូមរង់ចាំ...' : 'កំពុងបង្កើត Excel សូមរង់ចាំ...')
                }
                if (progress.value > 80) statusText.value = 'កំពុងបញ្ចប់...'
            }
        }, 300)

        try {
            const response = await fetch(props.pdfUrl, { cache: 'no-store' })
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`)

            // Extract Filename from Headers
            const disposition = response.headers.get('Content-Disposition')
            let fallbackExt = isWord.value ? '.docx' : (isPdf.value ? '.pdf' : '.xlsx')
            
            if (disposition && disposition.includes('filename=')) {
                const match = disposition.match(/filename="?([^"]+)"?/)
                if (match && match[1]) {
                    detectedFileName.value = decodeURIComponent(match[1])
                }
            } else {
                detectedFileName.value = `document_${new Date().getTime()}${fallbackExt}`
            }

            // Create Blob URL
            const blob = await response.blob()
            pdfBlobUrl.value = window.URL.createObjectURL(blob)

            // Finish Progress
            clearInterval(timer)
            progress.value = 100
            statusText.value = 'ជោគជ័យ ✅'

            setTimeout(() => {
                isGenerating.value = false
                if (props.showDrawer) {
                    showDrawerInternal.value = true
                } else {
                    downloadFileAction()
                }
            }, 600)

        } catch (error) {
            clearInterval(timer)
            progress.value = -1 
            statusText.value = 'បរាជ័យ (Failed) ❌'
            console.error('File Generation Error:', error)
            message.error('បង្កើតឯកសារបរាជ័យ!')
            setTimeout(() => { isGenerating.value = false }, 2000)
        }
    }

    /**
     * 2. Download Action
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
     * 3. Open New Tab Action
     */
    const openInNewTabAction = () => {
        if (!pdfBlobUrl.value) return
        window.open(pdfBlobUrl.value, '_blank')
    }
</script>

<style scoped>
    /* Trigger button animations */
    .modern-trigger-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .modern-trigger-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15) !important;
        opacity: 0.95;
    }

    .modern-trigger-btn:active {
        transform: translateY(0);
    }

    /* Modal Styling */
    :deep(.modern-modal .ant-modal-content) {
        border-radius: 16px;
        overflow: hidden;
    }

    /* Drawer Action Buttons */
    .action-btn {
        border-radius: 6px;
        font-weight: 500;
    }

    .action-btn-primary {
        border-radius: 6px;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .action-btn-primary:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }
</style>





