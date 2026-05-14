<template>
  <div class="m-1">
    
    <!-- 🖼 Preview -->
    <div class="relative w-full h-[120px] overflow-hidden rounded-3xl">
      
      <!-- Image Exists -->
      <div
        v-if="previewUrl"
        class="w-full h-full flex items-center justify-center bg-slate-100 dark:bg-antdark"
      >
        <a-image
          :src="previewUrl"
          fallback="/img/Load_failed.webp"
          alt="Preview"
          class="w-full h-full object-cover"
        />
      </div>

      <!-- Placeholder -->
      <div
        v-else
        class="w-full h-full flex items-center justify-center bg-slate-100 dark:bg-antdark"
      >
        <a-image
          :src="'https://media.istockphoto.com/id/1650117768/vector/thin-line-black-camera-logo-like-upload-your-photo-graphic-art-design-element-isolated-on.jpg?s=612x612&w=0&k=20&c=UzYU29nhSCA4Ik9sEORBZy9Sie0muH8k3MmUopfIqeo='"
          fallback="/img/Load_failed.webp"
          alt="Preview"
          class="w-full h-full object-cover"
        />
      </div>
    </div>

    <!-- 🧾 Info -->
    <div
      v-if="fileName || sizeBefore"
      class="flex flex-wrap justify-around gap-2 mt-3"
    >
      <!-- <a-tag
        color="green"
        class="max-w-[200px] truncate"
      >
        📁 {{ fileName }}
      </a-tag> -->

      <a-tag color="blue">
        📏 {{ sizeBefore }}MB → {{ sizeAfter }}MB
      </a-tag>
    </div>

    <!-- 🔘 Buttons -->
    <div class="flex flex-wrap items-center justify-around gap-2 m-2">
      
      <!-- Remove -->
      <a-button
        type="default"
        danger
        size="small"
        @click.stop="removeImage"
        :disabled="!previewUrl"
      >
        លុបរូប
      </a-button>

      <!-- Delete From Server -->
      <a-button
        v-if="deleteFromServer && recordId && deleteUrl && previewUrl"
        type="primary"
        danger
        size="small"
        @click="confirmDeleteFromServer"
      >
        🗑️ លុបពី Server
      </a-button>

      <!-- Dropdown -->
      <a-dropdown placement="bottom">
        <template #overlay>
          <a-menu>
            
            <a-menu-item @click="triggerUpload">
              <UploadOutlined />
              ឡើងរូបភាព
            </a-menu-item>

            <a-menu-item @click="showCamera = true">
              <CameraOutlined />
              ថតរូប
            </a-menu-item>

          </a-menu>
        </template>

        <a-button
          type="default"
          :loading="isLoading"
          size="small"
        >
          <CameraOutlined />
          ជ្រើសរូបភាព
        </a-button>
      </a-dropdown>
    </div>

    <!-- 📸 Camera -->
    <CameraCapture
      :visible="showCamera"
      @close="showCamera = false"
      @captured="handleCameraCaptured"
    />

    <!-- Hidden Upload -->
    <a-upload
      ref="uploadRef"
      :before-upload="beforeUpload"
      :show-upload-list="false"
      accept="image/*"
      style="display: none"
    />
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { Modal, message } from 'ant-design-vue'
import {
  CameraOutlined,
  UploadOutlined
} from '@ant-design/icons-vue'

import axios from 'axios'

import { OptimizeImage } from '@/Pages/components/carmera_bqrcode/optimize_img.js'
import CameraCapture from '@/Pages/components/carmera_bqrcode/CameraCapture.vue'

const props = defineProps({
  label: {
    type: String,
    default: 'Upload Image'
  },

  maxWidth: {
    type: Number,
    default: 1000
  },

  maxHeight: {
    type: Number,
    default: 1000
  },

  quality: {
    type: Number,
    default: 0.8
  },

  aspectRatio: {
    type: String,
    default: '9:11'
  },

  modelValue: {
    type: [File, String, null],
    default: null
  },

  preview: {
    type: String,
    default: ''
  },

  recordId: {
    type: [Number, String, null],
    default: null
  },

  deleteUrl: {
    type: String,
    default: ''
  },

  deleteFromServer: {
    type: Boolean,
    default: false
  },

  outputFormat: {
    type: String,
    default: 'image/webp'
  }
})

const emit = defineEmits([
  'update:modelValue',
  'deleted'
])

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

/**
 * Trigger Upload
 */
const triggerUpload = () => {
  const input =
    uploadRef.value?.$el?.querySelector('input[type=file]')

  if (input) input.click()
}

/**
 * Optimize Image
 */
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

  const optimizedFile = new File(
    [optimizedBlob],
    file.name,
    {
      type: optimizedBlob.type
    }
  )

  // cleanup old blob
  if (previewUrl.value?.startsWith('blob:')) {
    URL.revokeObjectURL(previewUrl.value)
  }

  previewUrl.value =
    URL.createObjectURL(optimizedFile)

  fileName.value = file.name

  sizeBefore.value =
    (file.size / (1024 * 1024)).toFixed(2)

  sizeAfter.value =
    (optimizedFile.size / (1024 * 1024)).toFixed(2)

  emit('update:modelValue', optimizedFile)

  message.success(
    `✅ បង្រួមរូបភាព (${sizeBefore.value}MB → ${sizeAfter.value}MB)`
  )

  isLoading.value = false

  return optimizedFile
}

/**
 * Upload
 */
async function beforeUpload(file) {
  await optimizeAndPreview(file)
  return false
}

/**
 * Camera Capture
 */
async function handleCameraCaptured(photoFile) {
  try {
    showCamera.value = false

    await optimizeAndPreview(photoFile)

    message.success(
      '📸 រូបថតត្រូវបានបង្រួមជោគជ័យ!'
    )
  } catch (err) {
    console.error(err)

    message.error(
      '❌ បរាជ័យក្នុងការប្រតិបត្តិរូបថត'
    )
  }
}

/**
 * Remove Image
 */
function removeImage() {
  previewUrl.value = null

  fileName.value = ''

  sizeBefore.value = 0
  sizeAfter.value = 0

  emit('update:modelValue', null)

  message.info('រូបត្រូវបានលុបចេញ')
}

/**
 * Delete From Server
 */
const confirmDeleteFromServer = () => {
  Modal.confirm({
    title:
      'តើអ្នកប្រាកដថាចង់លុបរូបនេះពី Server មែនទេ?',

    content:
      'ប្រសិនបើអ្នកបន្ត រូបនេះនឹងត្រូវលុបចេញជាអចិន្ត្រៃយ៍។',

    okText: 'លុបចេញ',

    cancelText: 'បោះបង់',

    okType: 'danger',

    centered: true,

    maskClosable: false,

    async onOk() {
      try {
        const res = await axios.delete(
          `${props.deleteUrl}/${props.recordId}`
        )

        if (res.data.success) {
          message.success(
            '🗑️ លុបរូបភាពពី Server ជោគជ័យ!'
          )

          previewUrl.value = null

          emit('deleted', props.recordId)
        } else {
          message.error(
            res.data.message || 'លុបបរាជ័យ!'
          )
        }
      } catch (error) {
        console.error(error)

        message.error(
          '❌ បរាជ័យក្នុងការលុបពី Server'
        )
      }
    },

    onCancel() {
      message.info('បានបោះបង់ការលុប')
    }
  })
}
</script>





