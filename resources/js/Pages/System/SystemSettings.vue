<template>
  <AuthenticatedLayout :header-title="`/ ${t('System Settings')}`">
    <PageHeader :title="t('System Settings')" sub-title="Manage global application configuration and branding.">
        <template #extra>
             <Link :href="route('system.control')">
                <a-button type="default">
                    <template #icon><ArrowLeftOutlined /></template>
                    {{ t('back') }}
                </a-button>
            </Link>
            <a-button type="primary" @click="saveSettings">
                <template #icon><SaveOutlined /></template>
                {{ t('save') }}
            </a-button>
        </template>
    </PageHeader>

    <a-card :bordered="false">
      <a-form layout="vertical" @submit.prevent="saveSettings">
        <!-- Site Name -->
        <a-form-item :label="t('site_name')">
          <a-input v-model:value="form.site_name" placeholder="Enter site name" />
        </a-form-item>
        <!-- Logo Upload -->
        <a-form-item :label="t('logo')">
          <a-upload :before-upload="handleLogoUpload" :show-upload-list="false">
            <a-button>Upload Logo</a-button>
          </a-upload>
          <div v-if="form.logoPreview">
            <img :src="form.logoPreview" alt="Logo" style="height: 50px; margin-top: 10px;" />
          </div>
        </a-form-item>
        <!-- Favicon Upload -->
        <a-form-item :label="t('favicon')">
          <a-upload :before-upload="handleFaviconUpload" :show-upload-list="false">
            <a-button>Upload Favicon</a-button>
          </a-upload>
          <div v-if="form.faviconPreview">
            <img :src="form.faviconPreview" alt="Favicon" style="height: 32px; margin-top: 10px;" />
          </div>
        </a-form-item>

        <!-- Description -->
        <a-form-item :label="t('description')">
          <a-textarea v-model:value="form.description" rows="4" placeholder="Enter site description" />
        </a-form-item>
      </a-form>
    </a-card>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue';
import { Link } from '@inertiajs/vue3'
import { SaveOutlined, ArrowLeftOutlined } from '@ant-design/icons-vue';
import { ref, onMounted } from 'vue'
import axios from 'axios'
  import { message } from 'ant-design-vue'
  import { useI18n } from 'vue-i18n'
  const { t } = useI18n()

const form = ref({
  site_name: '',
  logo: null,        // new file
  favicon: null,     // new file
  logoPreview: '',   // preview URL
  faviconPreview: '',
  description: ''
})

// Fetch current settings
const fetchSettings = async () => {
  try {
    const res = await axios.get('/system-settings')
    if (res.data) {
      form.value.site_name = res.data.site_name
      form.value.description = res.data.description
      form.value.logoPreview = res.data.logo || ''
      form.value.faviconPreview = res.data.favicon || ''
    }
  } catch {
    message.error('Failed to fetch settings')
  }
}

// Handle Logo upload and preview
const handleLogoUpload = (file) => {
  form.value.logo = file
  form.value.logoPreview = URL.createObjectURL(file)
  return false // prevent default upload
}

// Handle Favicon upload and preview
const handleFaviconUpload = (file) => {
  form.value.favicon = file
  form.value.faviconPreview = URL.createObjectURL(file)
  return false // prevent default upload
}

// Save settings
const saveSettings = async () => {
  try {
    const formData = new FormData()
    formData.append('site_name', form.value.site_name)
    formData.append('description', form.value.description)
    if (form.value.logo instanceof File) formData.append('logo', form.value.logo)
    if (form.value.favicon instanceof File) formData.append('favicon', form.value.favicon)

    await axios.post('/system-settings', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })

    message.success('Settings saved successfully')
    fetchSettings() // refresh previews
  } catch {
    message.error('Failed to save settings')
  }
}

onMounted(() => fetchSettings())
</script>






