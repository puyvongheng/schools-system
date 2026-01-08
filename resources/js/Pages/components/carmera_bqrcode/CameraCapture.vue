<script setup>
    import { ref, watch, onUnmounted } from "vue"
    import {  message, } from "ant-design-vue"
    const props = defineProps({
        visible: Boolean,
    })
    const emit = defineEmits(["close", "captured"])
    const video = ref(null)
    const canvas = ref(null)
    const cameraStream = ref(null)
    const aspect = ref("4:6") // default

    const startCamera = async () => {
        if (cameraStream.value) return
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: true })
            cameraStream.value = stream
            if (video.value) {
                video.value.srcObject = stream
                await video.value.play()
            }
        } catch (err) {
            console.error("Cannot access camera:", err)
            message.error("Cannot access camera. Please check permissions.")
            emit("close")
        }
    }

    const stopCamera = () => {
        if (cameraStream.value) {
            cameraStream.value.getTracks().forEach((track) => track.stop())
            cameraStream.value = null
        }
    }

    const capturePhoto = () => {
        if (!video.value || !canvas.value) return

        const videoWidth = video.value.videoWidth
        const videoHeight = video.value.videoHeight

        let targetW, targetH
        if (aspect.value === "4:6") {
            targetW = 4
            targetH = 6
        } else {
            targetW = 1
            targetH = 1
        }
        const targetRatio = targetW / targetH

        let cropW = videoWidth
        let cropH = cropW / targetRatio
        if (cropH > videoHeight) {
            cropH = videoHeight
            cropW = cropH * targetRatio
        }

        const cropX = (videoWidth - cropW) / 2
        const cropY = (videoHeight - cropH) / 2

        canvas.value.width = cropW
        canvas.value.height = cropH
        const ctx = canvas.value.getContext("2d")
        ctx.drawImage(video.value, cropX, cropY, cropW, cropH, 0, 0, cropW, cropH)

        canvas.value.toBlob((blob) => {
            if (blob) {
                const photoFile = new File([blob], `camera_capture_${Date.now()}.jpeg`, {
                    type: "image/jpeg",
                    lastModified: Date.now(),
                })
                emit("captured", photoFile)
                message.success("Photo captured successfully!")
                handleClose()
                stopCamera()
            } else {
                message.error("Failed to convert canvas to image blob.")
            }
        }, "image/jpeg", 0.9)
    }

    const handleClose = () => {
        stopCamera()
        emit("close")
    }

    watch(
        () => props.visible,
        (newVisible) => {
            if (newVisible) startCamera()
            else stopCamera()
        }
    )

    onUnmounted(() => {
        stopCamera()
    })
</script>

<template>
    <a-modal :visible="props.visible" title="Take Photo" @cancel="handleClose" :footer="null" :closable="true"
        width="600px">
        <!-- Aspect Ratio -->
        <a-radio-group v-model:value="aspect" button-style="solid" style="width:100%; margin-bottom: 12px;">
            <a-radio-button value="4:6" style="width: 50%; text-align:center;">4:6</a-radio-button>
            <a-radio-button value="1:1" style="width: 50%; text-align:center;">1:1</a-radio-button>
        </a-radio-group>

        <!-- Camera container -->
        <div style="position:relative; display:flex; justify-content:center; align-items:center; max-width:450px; margin:0 auto; overflow:hidden;"
            :style="{ aspectRatio: aspect === '4:6' ? '4/6' : '1/1' }">
            <video ref="video" autoplay playsinline style="width:100%; height:100%; object-fit:cover;"></video>

            <!-- Overlay -->
            <div
                style="position:absolute; inset:0; display:flex; justify-content:center; align-items:center; pointer-events:none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="#0fc3ff" >
                    <path opacity="0.4"
                        d="M12.1605 10.87C12.0605 10.86 11.9405 10.86 11.8305 10.87C9.45055 10.79 7.56055 8.84 7.56055 6.44C7.56055 3.99 9.54055 2 12.0005 2C14.4505 2 16.4405 3.99 16.4405 6.44C16.4305 8.84 14.5405 10.79 12.1605 10.87Z"
                        stroke="#055cc7" stroke-width="0.192" stroke-linecap="round" stroke-linejoin="round" />
                    <path
                        d="M7.1607 14.56C4.7407 16.18 4.7407 18.82 7.1607 20.43C9.9107 22.27 14.4207 22.27 17.1707 20.43C19.5907 18.81 19.5907 16.17 17.1707 14.56C14.4307 12.73 9.9207 12.73 7.1607 14.56Z"
                        stroke="#055cc7" stroke-width="0.192" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>

            <canvas ref="canvas" style="display:none;"></canvas>
        </div>

        <!-- Capture Button -->
        <div style="display:flex; justify-content:center; margin-top:16px;">
            <a-button type="primary" shape="circle" size="large" :disabled="!cameraStream" @click="capturePhoto"
                style="width:80px; height:80px; font-size:24px; display:flex; justify-content:center; align-items:center;">
                📸
            </a-button>
        </div>

        <template #footer>
            <div style="display:flex; justify-content:flex-end;">
                <a-button @click="handleClose">Cancel</a-button>
            </div>
        </template>
    </a-modal>
</template>
