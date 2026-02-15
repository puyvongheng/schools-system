<template>
  <AuthenticatedLayout title="Book Details">
    <div style="padding: 24px;">
       <div class="detail-container">
          
          <a-breadcrumb style="margin-bottom: 24px">
             <a-breadcrumb-item><Link :href="route('lms.public.index')">Library</Link></a-breadcrumb-item>
             <a-breadcrumb-item>{{ book.category?.name }}</a-breadcrumb-item>
             <a-breadcrumb-item>{{ book.title }}</a-breadcrumb-item>
          </a-breadcrumb>

          <a-row :gutter="48">
             <!-- Cover & Action -->
             <a-col :xs="24" :md="8">
                <div class="sticky-sidebar">
                   <div class="main-cover">
                      <img :src="book.cover_image ? '/storage/' + book.cover_image : 'https://via.placeholder.com/400x600?text=No+Cover'" />
                   </div>
                   
                   <a-card :bordered="false" style="margin-top: 24px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05)">
                      <div class="status-summary">
                         <div class="status-item">
                            <span class="label">Total Copies</span>
                            <span class="value">{{ book.copies.length }}</span>
                         </div>
                         <div class="status-item">
                            <span class="label">Available</span>
                            <span class="value" style="color: #52c41a">{{ availableCount }}</span>
                         </div>
                      </div>
                      
                      <a-divider />

                      <a-form layout="vertical" @finish="handleBorrow">
                        <a-form-item label="Scan Barcode to Borrow" v-if="availableCount > 0">
                           <a-input v-model:value="borrowForm.barcode" placeholder="Enter barcode" size="large" />
                        </a-form-item>
                        <a-button 
                          type="primary" 
                          block 
                          size="large" 
                          :disabled="availableCount === 0"
                          html-type="submit"
                          :loading="borrowForm.processing"
                        >
                          Borrow This Book
                        </a-button>
                      </a-form>
                      
                      <a-alert v-if="availableCount === 0" message="Currently unavailable" type="error" show-icon style="margin-top: 16px" />
                   </a-card>
                </div>
             </a-col>

             <!-- Content -->
             <a-col :xs="24" :md="16">
                <div class="book-header">
                   <a-typography-title :level="1" style="font-size: 48px; margin-bottom: 8px">{{ book.title }}</a-typography-title>
                   <a-typography-title :level="3" type="secondary" style="margin: 0">by {{ book.author || 'Unknown Author' }}</a-typography-title>
                   
                   <a-space style="margin-top: 24px">
                      <a-tag size="large" color="blue">{{ book.category?.name }}</a-tag>
                      <a-tag v-if="book.isbn">ISBN: {{ book.isbn }}</a-tag>
                   </a-space>
                </div>

                <a-divider />

                <div class="section">
                   <a-typography-title :level="4">Description</a-typography-title>
                   <a-typography-paragraph style="font-size: 16px; line-height: 1.8; color: #434343">
                      {{ book.description || 'No description available for this book.' }}
                   </a-typography-paragraph>
                </div>

                <a-divider />

                <div class="section">
                   <a-typography-title :level="4">Current Locations</a-typography-title>
                   <a-table :columns="locationColumns" :data-source="book.copies" :pagination="false">
                      <template #bodyCell="{ column, record }">
                         <template v-if="column.key === 'location'">
                            {{ record.location.room }} - {{ record.location.shelf }} ({{ record.location.floor }})
                         </template>
                         <template v-if="column.key === 'status'">
                            <a-tag :color="record.status === 'available' ? 'success' : 'error'">
                               {{ record.status.toUpperCase() }}
                            </a-tag>
                         </template>
                      </template>
                   </a-table>
                </div>

                <!-- Related -->
                <div class="section" style="margin-top: 64px" v-if="related.length">
                   <a-typography-title :level="4">Related Books</a-typography-title>
                   <div class="related-grid">
                      <div v-for="r in related" :key="r.id" class="related-item" @click="router.get(route('lms.public.show', r.id))">
                         <img :src="r.cover_image ? '/storage/' + r.cover_image : 'https://via.placeholder.com/100x150'" />
                         <span class="r-title">{{ r.title }}</span>
                      </div>
                   </div>
                </div>
             </a-col>
          </a-row>
       </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { message } from 'ant-design-vue';

const props = defineProps({
  book: Object,
  related: Array
});

const borrowForm = useForm({
  barcode: ''
});

const availableCount = computed(() => props.book.copies?.filter(c => c.status === 'available').length || 0);

const locationColumns = [
  { title: 'Barcode', dataIndex: 'barcode' },
  { title: 'Location', key: 'location' },
  { title: 'Status', key: 'status' },
];

const handleBorrow = () => {
  if (!borrowForm.barcode) {
    message.warning('Please enter the book barcode');
    return;
  }
  
  borrowForm.post(route('lms.borrows.store'), {
    onSuccess: () => {
      message.success('Successfully borrowed');
      borrowForm.reset();
    }
  });
};
</script>

<style scoped>
.detail-container {
  max-width: 1200px;
  margin: 0 auto;
}
.sticky-sidebar {
  position: sticky;
  top: 24px;
}
.main-cover {
  width: 100%;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 15px 30px rgba(0,0,0,0.15);
}
.main-cover img {
  width: 100%;
  aspect-ratio: 2/3;
  object-fit: cover;
}
.status-summary {
  display: flex;
  justify-content: space-around;
  text-align: center;
}
.status-item .label {
  display: block;
  font-size: 12px;
  color: #8c8c8c;
  text-transform: uppercase;
  margin-bottom: 4px;
}
.status-item .value {
  font-size: 24px;
  font-weight: 700;
}
.section {
  margin-bottom: 48px;
}
.related-grid {
  display: flex;
  gap: 24px;
  margin-top: 16px;
}
.related-item {
  width: 120px;
  cursor: pointer;
}
.related-item img {
  width: 100%;
  aspect-ratio: 2/3;
  border-radius: 4px;
  margin-bottom: 8px;
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
.r-title {
  font-size: 12px;
  font-weight: 600;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
