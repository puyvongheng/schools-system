<template>
  <AuthenticatedLayout title="Library Browser">
    <div style="padding: 24px;">
      
      <!-- HERO SECTION -->
      <div class="library-hero">
         <div class="hero-content">
            <a-typography-title :level="1" style="color: white; margin-bottom: 8px">ស្វែងរកសៀវភៅចំណេះដឹង</a-typography-title>
            <a-typography-text style="color: rgba(255,255,255,0.8); font-size: 16px">Browse our extensive collection of books available for loan</a-typography-text>
            
            <div class="search-box">
               <a-input-search
                 v-model:value="filters.search"
                 placeholder="ស្វែងរកតាមចំណងជើង ឬអ្នកនិពន្ធ..."
                 size="large"
                 enter-button
                 @search="handleSearch"
               />
            </div>
         </div>
      </div>

      <div class="main-container">
         <a-row :gutter="32">
            <!-- Sidebar Filters -->
            <a-col :xs="24" :md="6">
               <a-card title="Categories" :bordered="false" class="filter-card">
                  <a-radio-group v-model:value="filters.category_id" style="width: 100%" @change="handleSearch">
                     <a-flex vertical gap="12">
                        <a-radio :value="undefined">All Categories</a-radio>
                        <a-radio v-for="cat in categories" :key="cat.id" :value="cat.id">
                           {{ cat.name }}
                        </a-radio>
                     </a-flex>
                  </a-radio-group>
               </a-card>
            </a-col>

            <!-- Book Grid -->
            <a-col :xs="24" :md="18">
               <div v-if="books.data.length" class="book-grid">
                  <div v-for="book in books.data" :key="book.id" class="book-card" @click="viewBook(book.id)">
                     <div class="book-cover-wrapper">
                        <img :src="book.cover_image ? '/storage/' + book.cover_image : 'https://via.placeholder.com/200x300?text=No+Cover'" class="book-cover" />
                        <div class="book-badge" :class="getAvailableCount(book) > 0 ? 'available' : 'unavailable'">
                           {{ getAvailableCount(book) > 0 ? 'Available' : 'Out of Stock' }}
                        </div>
                     </div>
                     <div class="book-info">
                        <a-typography-text strong class="book-title">{{ book.title }}</a-typography-text>
                        <a-typography-text type="secondary" class="book-author">{{ book.author || 'Unknown Author' }}</a-typography-text>
                        <div class="book-meta">
                           <a-tag color="blue">{{ book.category?.name }}</a-tag>
                        </div>
                     </div>
                  </div>
               </div>

               <a-empty v-else style="margin-top: 100px" />

               <a-flex justify="center" style="margin-top: 48px">
                  <a-pagination 
                    v-model:current="books.current_page" 
                    :total="books.total" 
                    :page-size="books.per_page"
                    @change="handlePageChange"
                  />
               </a-flex>
            </a-col>
         </a-row>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
  books: Object,
  categories: Array,
  filters: Object
});

const filters = reactive({
  search: props.filters.search || '',
  category_id: props.filters.category_id || undefined
});

const getAvailableCount = (book) => {
  return book.copies?.filter(c => c.status === 'available').length || 0;
};

const handleSearch = () => {
  router.get(route('lms.public.index'), filters, {
    preserveState: true,
    preserveScroll: true
  });
};

const handlePageChange = (page) => {
  router.get(route('lms.public.index'), { ...filters, page }, {
    preserveState: true,
    preserveScroll: true
  });
};

const viewBook = (id) => {
  router.get(route('lms.public.show', id));
};
</script>

<style scoped>
.library-hero {
  background: linear-gradient(135deg, #1890ff 0%, #001529 100%);
  height: 300px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  margin-bottom: 48px;
  padding: 0 24px;
}
.hero-content {
  max-width: 600px;
  width: 100%;
}
.search-box {
  margin-top: 32px;
}
.main-container {
  max-width: 1400px;
  margin: 0 auto;
}
.filter-card {
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.book-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 32px;
}
.book-card {
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.book-card:hover {
  transform: translateY(-8px);
}
.book-cover-wrapper {
  position: relative;
  aspect-ratio: 2/3;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 10px 20px rgba(0,0,0,0.1);
  margin-bottom: 12px;
}
.book-cover {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.book-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  color: white;
}
.book-badge.available { background: #52c41a; }
.book-badge.unavailable { background: #ff4d4f; }

.book-title {
  display: block;
  font-size: 16px;
  line-height: 1.4;
  margin-bottom: 4px;
  display: -webkit-box;
  line-clamp: 2;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.book-author {
  font-size: 13px;
  display: block;
  margin-bottom: 8px;
}
</style>
