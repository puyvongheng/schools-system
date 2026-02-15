<template>
  <AuthenticatedLayout title="My Borrows">
    <div style="padding: 24px;">
      <a-page-header
        title="My Library Activity"
        sub-title="Track your loans, returns and fines"
        style="background: white; border-radius: 8px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);"
      />

      <div style="max-width: 1000px; margin: 0 auto;">
         <a-row :gutter="24">
            <!-- Left: Stats -->
            <a-col :xs="24" :md="6">
               <a-flex vertical gap="16">
                  <a-statistic title="Currently Borrowed" :value="borrowedCount" style="background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.03)" />
                  <a-statistic title="Late Books" :value="lateCount" :value-style="{ color: '#cf1322' }" style="background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.03)" />
               </a-flex>
            </a-col>

            <!-- Right: List -->
            <a-col :xs="24" :md="18">
               <a-card :bordered="false" style="border-radius: 12px">
                  <a-list
                    item-layout="horizontal"
                    :data-source="borrows.data"
                  >
                    <template #renderItem="{ item }">
                      <a-list-item>
                        <template #actions>
                           <a-tag v-if="item.status === 'borrowed'" color="blue">DUE: {{ item.due_date }}</a-tag>
                           <a-tag v-else-if="item.status === 'late'" color="red">OVERDUE</a-tag>
                           <a-tag v-else color="green">RETURNED</a-tag>
                           
                           <a-button 
                             v-if="['borrowed', 'late'].includes(item.status)" 
                             type="primary" 
                             @click="handleReturn(item.id)"
                           >
                             Return 
                           </a-button>
                        </template>
                        <a-list-item-meta>
                          <template #title>
                            <a-typography-text strong>{{ item.book_copy.book.title }}</a-typography-text>
                          </template>
                          <template #description>
                            <a-space direction="vertical" size="0">
                              <a-typography-text type="secondary">Borrowed on: {{ item.borrow_date }}</a-typography-text>
                              <a-typography-text v-if="item.fine" type="danger">Fine: ${{ item.fine.amount }}</a-typography-text>
                            </a-space>
                          </template>
                          <template #avatar>
                            <a-avatar shape="square" :size="64" :src="item.book_copy.book.cover_image ? '/storage/' + item.book_copy.book.cover_image : 'https://via.placeholder.com/64x90'" />
                          </template>
                        </a-list-item-meta>
                      </a-list-item>
                    </template>
                  </a-list>
               </a-card>
            </a-col>
         </a-row>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';

const props = defineProps({
  borrows: Object
});

const borrowedCount = computed(() => props.borrows.data.filter(b => b.status === 'borrowed').length);
const lateCount = computed(() => props.borrows.data.filter(b => b.status === 'late').length);

const handleReturn = (id) => {
  router.post(route('lms.borrows.return', id), {}, {
    onSuccess: () => message.success('Book returned successfully')
  });
};
</script>
