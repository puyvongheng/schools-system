<template>
  <span>
    <!-- Trigger Button -->
    <a-button 
      type="link" 
      size="small" 
      class="p-0 ms-2"
      @click="isOpen = true"
      v-if="userId"
    >
      <EditOutlined class="text-xs text-primary" />
    </a-button>

    <!-- Drawer -->
<a-modal
      v-model:open="isOpen"
      :title="t('edit_email') || 'Edit Email'"
      width="min(100vw, 450px)"
      @cancel="handleCancel"
      destroy-on-close
    >
      <a-form layout="vertical" @finish="handleSubmit">
        <a-form-item :label="t('email') || 'Email'" required v-bind="validate('email')">
          <a-input v-model:value="form.email" type="email" />
        </a-form-item>

        <!-- <a-form-item :label="(t('password') || 'Password') + ' (' + (t('optional_leave_blank') || 'Optional, leave blank to keep current') + ')'" v-bind="validate('password')">
          <a-input-password v-model:value="form.password" />
        </a-form-item> -->
      </a-form>

      <template #footer>
        <a-space>
          <a-button @click="handleCancel">{{ t('cancel') || 'Cancel' }}</a-button>
          <a-button type="primary" :loading="form.processing" @click="handleSubmit">
            {{ t('update') || 'Update' }}
          </a-button>
        </a-space>
      </template>
</a-modal>
  </span>
</template>

<script setup>
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import { EditOutlined } from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

const props = defineProps({
  userId: Number,
  email: String
})

const emit = defineEmits(['success'])

const isOpen = ref(false)

const form = useForm({
  email: '',
  password: null,
  faculty_id: null
})

watch(isOpen, (val) => {
  if (val) {
    form.email = props.email || ''
    form.password = null
  }
})

const validate = (field) => {
  return form.errors[field] ? { validateStatus: 'error', help: form.errors[field] } : {}
}

const handleCancel = () => {
  form.clearErrors()
  isOpen.value = false
}

const handleSubmit = () => {
  if (!props.userId) return;

  form.put(`/users/${props.userId}`, {
    preserveScroll: true,
    onSuccess: () => {
      message.success(t('msg_update_success') || 'Updated successfully')
      isOpen.value = false
      emit('success')
    },
    onError: () => {
      message.error(t('msg_update_failed') || 'Failed to update')
    }
  })
}
</script>
