<template>
  <AuthenticatedLayout title="LMS - Admin Checkout">
    <div style="padding: 24px; max-width: 800px; margin: 0 auto;">
      <a-page-header
        title="Admin Checkout"
        sub-title="Check out books for students manually"
        style="background: white; border-radius: 8px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);"
      />

      <a-card :bordered="false" style="border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05)">
        <a-form layout="vertical" @finish="submit">
          
          <a-form-item label="Select Student / Member" required>
            <a-select
              v-model:value="form.user_id"
              show-search
              placeholder="Search student by name or email"
              option-filter-prop="label"
              size="large"
            >
              <a-select-option v-for="user in users" :key="user.id" :value="user.id" :label="user.name">
                <a-flex justify="space-between" align="center">
                  <span>{{ user.name }}</span>
                  <a-typography-text type="secondary" style="font-size: 12px">{{ user.email }}</a-typography-text>
                </a-flex>
              </a-select-option>
            </a-select>
          </a-form-item>

          <a-form-item label="Scan Book Barcode" required>
            <a-input-group compact style="display:flex">
              <a-input 
                v-model:value="form.barcode" 
                placeholder="Scan or type book barcode" 
                size="large" 
                style="flex: 1"
                ref="barcodeInput"
              />
              <a-button type="primary" size="large" @click="submit" :loading="form.processing">
                Checkout
              </a-button>
            </a-input-group>
          </a-form-item>

          <div v-if="history.length" style="margin-top: 32px">
             <a-typography-title :level="5">Recent Transactions</a-typography-title>
             <a-list size="small">
                <a-list-item v-for="(h, i) in history" :key="i">
                   <a-list-item-meta :title="h.title" :description="'Student: ' + h.student" />
                   <template #extra>
                      <a-tag color="success">SUCCESS</a-tag>
                   </template>
                </a-list-item>
             </a-list>
          </div>
        </a-form>
      </a-card>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import { message } from 'ant-design-vue';

const props = defineProps({
  users: Array
});

const barcodeInput = ref(null);
const history = ref([]);

const form = useForm({
  user_id: undefined,
  barcode: ''
});

onMounted(() => {
  barcodeInput.value?.focus();
});

const submit = () => {
  if (!form.user_id) return message.warning('Please select a student');
  if (!form.barcode) return message.warning('Please scan a book barcode');

  form.post(route('lms.borrows.store'), {
    onSuccess: () => {
      message.success('Check-out successful');
      
      // Find user name for history
      const student = props.users.find(u => u.id === form.user_id)?.name;
      history.value.unshift({ title: `Book ${form.barcode} checked out`, student });
      
      // Reset barcode for next scan but keep student selected (bulk borrow)
      form.barcode = '';
      barcodeInput.value?.focus();
    },
    onError: (err) => {
      const errorMsg = Object.values(err)[0];
      message.error(errorMsg || 'Failed to check out');
    }
  });
};
</script>
