<template>
    <div class="single-image-uploader ">
        <!-- 🖼 Preview or Placeholder -->
        <div class="preview-wrapper ">
            <!-- If image exists -->
            <div v-if="previewUrl" class="preview-container">
                <a-image :src="previewUrl" alt="Preview" class="preview-image" />
            </div>
            <!-- If no image -->
            <div v-else class="preview-container">
                <a-image
                    :src="'https://media.istockphoto.com/id/1650117768/vector/thin-line-black-camera-logo-like-upload-your-photo-graphic-art-design-element-isolated-on.jpg?s=612x612&w=0&k=20&c=UzYU29nhSCA4Ik9sEORBZy9Sie0muH8k3MmUopfIqeo='"
                    alt="Preview" class="preview-image" />
            </div>
        </div>
        <!-- 🧾 Info Tags -->
        <div class="d-flex flex-wrap  justify-content-around " v-if="fileName || sizeBefore">
            <a-tag color="green" class="mt-1 text-truncate" style="width: 200px; display: inline-block;">
                📁 {{ fileName }}
            </a-tag>
            <a-tag color="blue" class="mt-1">
                📏 {{ sizeBefore }}MB → {{ sizeAfter }}MB
            </a-tag>
        </div>


        <!-- 🔘 Action Buttons -->
        <div class="d-flex row justify-content-around  align-items-center m-2 ">

            <a-button type="default" class="mt-1" danger size="small" @click.stop="removeImage" :disabled="!previewUrl">
                លុបរូប
            </a-button>

            <a-button class="mt-1" v-if="deleteFromServer && recordId && deleteUrl && previewUrl" type="primary" danger
                size="small" @click="confirmDeleteFromServer">
                🗑️ លុបពី Server
            </a-button>

            <a-dropdown class="mt-1" placement="bottom">
                <template #overlay>
                    <a-menu>
                        <a-menu-item @click="triggerUpload">
                            <UploadOutlined /> ឡើងរូបភាព
                        </a-menu-item>
                        <a-menu-item @click="showCamera = true">
                            <CameraOutlined /> ថតរូប
                        </a-menu-item>
                    </a-menu>
                </template>

                <a-button type="default" :loading="isLoading" size="small">
                    <CameraOutlined /> ជ្រើសរូបភាព
                </a-button>
            </a-dropdown>


        </div>
        <CameraCapture :visible="showCamera" @close="showCamera = false" @captured="handleCameraCaptured" />


        <!-- Hidden Upload -->
        <a-upload ref="uploadRef" :before-upload="beforeUpload" :show-upload-list="false" accept="image/*"
            style="display: none" />
        <!-- 📸 Camera Modal -->
    </div>
</template>

<script setup>
    import { ref, watch } from 'vue'
    import {Modal, message } from 'ant-design-vue'
    import { CameraOutlined, UploadOutlined } from '@ant-design/icons-vue'
    import { OptimizeImage } from '@/Pages/components/carmera_bqrcode/optimize_img.js'
    import CameraCapture from '@/Pages/components/carmera_bqrcode/CameraCapture.vue'
    import axios from 'axios'
    const props = defineProps({
        label: { type: String, default: 'Upload Image' },
        maxWidth: { type: Number, default: 1000 },
        maxHeight: { type: Number, default: 1000 },
        quality: { type: Number, default: 0.8 },
        aspectRatio: { type: String, default: '9:11' },
        modelValue: { type: [File, String, null], default: null },
        preview: { type: String, default: '' },
        recordId: { type: [Number, String, null], default: null }, // student ID or other
        deleteUrl: { type: String, default: '' }, // endpoint to call delete
        deleteFromServer: { type: Boolean, default: false }, // toggle
        outputFormat: { type: String, default: 'image/webp' }
    })


    

    const emit = defineEmits(['update:modelValue', 'deleted', ])


    const previewUrl = ref(props.preview || null)
    const sizeBefore = ref(0)
    const sizeAfter = ref(0)
    const fileName = ref('')
    const showCamera = ref(false)
    const isLoading = ref(false)
    const uploadRef = ref(null)

    watch(
        () => props.preview,
        (val) => {
            if (val) previewUrl.value = val
        }
    )

    // Trigger file upload manually
    const triggerUpload = () => {
        const input = uploadRef.value?.$el?.querySelector('input[type=file]')
        if (input) input.click()
    }

    // Optimize & Preview Image
    async function optimizeAndPreview(file) {
        isLoading.value = true
        const optimizer = new OptimizeImage({
            aspectRatio: props.aspectRatio,
            maxWidth: props.maxWidth,
            maxHeight: props.maxHeight,
            quality: props.quality,
            namePrefix: 'image',
            outputFormat: props.outputFormat
        })

        const optimizedBlob = await optimizer.optimize(file)
        const optimizedFile = new File([optimizedBlob], file.name, { type: optimizedBlob.type })

        // 🧩 Cleanup old preview object URLs
        if (previewUrl.value?.startsWith('blob:')) URL.revokeObjectURL(previewUrl.value)


        previewUrl.value = URL.createObjectURL(optimizedFile)
        fileName.value = file.name
        sizeBefore.value = (file.size / (1024 * 1024)).toFixed(2)
        sizeAfter.value = (optimizedFile.size / (1024 * 1024)).toFixed(2)

        emit('update:modelValue', optimizedFile)

        // emit('optimized', optimizedFile)

        message.success(`✅ បង្រួមរូបភាព (${sizeBefore.value}MB → ${sizeAfter.value}MB)`)
        isLoading.value = false
        return optimizedFile
    }

    // Handle Upload
    async function beforeUpload(file) {
        await optimizeAndPreview(file)
        return false // prevents auto-upload
    }
    

    // Handle Camera Capture
    async function handleCameraCaptured(photoFile) {
        try {
            showCamera.value = false
            await optimizeAndPreview(photoFile)
            message.success('📸 រូបថតត្រូវបានបង្រួមជោគជ័យ!')
        } catch (err) {
            console.error(err)
            message.error('❌ បរាជ័យក្នុងការប処理រូបថត')
        }
    }

    // Remove Image
    function removeImage() {
        previewUrl.value = null
        fileName.value = ''
        emit('update:modelValue', null)
        sizeBefore.value = 0
        sizeAfter.value = 0
        message.info('រូបត្រូវបានលុបចេញ')
    }







    /**
     * 🧩 Delete from Database (Server)
     */
    const confirmDeleteFromServer = () => {
        Modal.confirm({
            title: 'តើអ្នកប្រាកដថាចង់លុបរូបនេះពី Server មែនទេ?',
            content: 'ប្រសិនបើអ្នកបន្ត រូបនេះនឹងត្រូវលុបចេញជាអចិន្ត្រៃយ៍។',
            okText: 'លុបចេញ',
            cancelText: 'បោះបង់',
            okType: 'danger',
            centered: true, // 🧩 បង្ហាញ modal កណ្ដាលអេក្រង់
            maskClosable: false, // មិនអនុញ្ញាតបិទដោយចុចខាងក្រៅ
            async onOk() {
                try {
                    const res = await axios.delete(`${props.deleteUrl}/${props.recordId}`)
                    if (res.data.success) {
                        message.success('🗑️ លុបរូបភាពពី Server ជោគជ័យ!')
                        previewUrl.value = null
                        emit('deleted', props.recordId)
                    } else {
                        message.error(res.data.message || 'លុបបរាជ័យ!')
                    }
                } catch (error) {
                    console.error(error)
                    message.error('❌ បរាជ័យក្នុងការលុបពី Server')
                }
            },
            onCancel() {
                message.info('បានបោះបង់ការលុប')
            }
        })
    }

  

</script>

<style scoped>

    .single-image-uploader {
        /* max-width: 300px; */
        /* អាចប្តូរទំហំ container បើចង់ */
        margin: 2px;
    }

    .preview-wrapper {
        position: relative;
        width: 100%;
        height: 100px;
        border-radius: 12px;
        overflow: hidden;
    }




</style>
