<template>
  <Head :title="`ព័ត៌មាន និងព្រឹត្តិការណ៍ | National Meanchey University`"></Head>
  <Master>
    <a-layout class="news-index-layout">
      <!-- Background Decorations -->
      <div class="glow-orb orb-1"></div>
      <div class="glow-orb orb-2"></div>

      <a-layout-content>
        <!-- Hero Section -->
        <section class="news-hero">
          <div class="content-limit">
            <div class="hero-content" data-aos="fade-up">
              <a-typography-text class="pre-title">NEWS & ARCHIVE</a-typography-text>
              <a-typography-title :level="1" class="hero-title">
                បច្ចុប្បន្នភាព និងព្រឹត្តិការណ៍
              </a-typography-title>
              <a-typography-paragraph class="hero-subtitle">
                ស្វែងយល់ពីសាច់រឿង ការស្រាវជ្រាវ និងសកម្មភាពនានារបស់សាកលវិទ្យាល័យជាតិមានជ័យ។
              </a-typography-paragraph>
              
              <!-- Search & Filter Bar -->
              <div class="search-bar-container">
                <a-input-group compact class="search-compact-group">
                  <a-input 
                    v-model:value="filters.search" 
                    placeholder="ស្វែងរកព័ត៌មាន..." 
                    @pressEnter="handleSearch"
                    size="large"
                    class="search-text-input"
                  >
                    <template #prefix><SearchOutlined /></template>
                  </a-input>
                  
                  <a-select 
                    v-model:value="filters.category" 
                    placeholder="គ្រប់ប្រភេទ" 
                    size="large"
                    allow-clear 
                    @change="handleSearch"
                    class="category-select"
                  >
                    <a-select-option v-for="cat in categories" :key="cat.slug" :value="cat.slug">
                      {{ cat.name }}
                    </a-select-option>
                  </a-select>
                  
                  <a-button type="primary" size="large" @click="handleSearch" class="search-btn">
                    ស្វែងរក
                  </a-button>
                </a-input-group>
              </div>
            </div>
          </div>
        </section>

        <!-- Main Grid -->
        <section class="news-grid-section">
          <div class="content-limit">
            <a-row :gutter="[24, 32]" v-if="posts.data.length">
              <a-col v-for="(post, index) in posts.data" :key="post.id" :xs="24" :sm="12" :lg="8" data-aos="fade-up" :data-aos-delay="index * 100">
                <a-card hoverable class="modern-card" @click="router.get(`/news/${post.slug}`)">
                  <template #cover>
                    <div class="card-image-wrap">
                      <img v-if="post.featured_image" :src="'/storage/' + post.featured_image" :alt="post.title" />
                      <div v-else class="image-placeholder">
                        <ReadOutlined />
                      </div>
                      <div class="date-badge">
                        <div class="day">{{ new Date(post.created_at).getDate() }}</div>
                        <div class="month">{{ new Date(post.created_at).toLocaleString('km-KH', { month: 'short' }) }}</div>
                      </div>
                    </div>
                  </template>
                  
                  <div class="card-content">
                    <div class="cat-tags">
                      <a-tag v-for="cat in post.categories" :key="cat.id" color="blue">{{ cat.name }}</a-tag>
                    </div>
                    <a-typography-title :level="4" class="post-card-title">
                      {{ post.title }}
                    </a-typography-title>
                    <a-typography-paragraph class="post-card-excerpt" :ellipsis="{ rows: 2 }">
                      {{ post.content?.replace(/<[^>]*>?/gm, '') }}
                    </a-typography-paragraph>
                    
                    <a-divider />
                    
                    <div class="card-footer">
                      <a-space>
                        <a-avatar :size="32" style="background-color: #1890ff">
                          {{ post.user.name.charAt(0) }}
                        </a-avatar>
                        <span class="user-name">{{ post.user.name }}</span>
                      </a-space>
                      <a-typography-link class="read-more-link">
                        អានបន្ត <ArrowRightOutlined />
                      </a-typography-link>
                    </div>
                  </div>
                </a-card>
              </a-col>
            </a-row>

            <!-- EMPTY STATE -->
            <div v-else class="empty-state-box" data-aos="zoom-in">
              <a-empty description="មិនមានព័ត៌មានដែលអ្នកកំពុងស្វែងរកទេ" />
              <a-button type="primary" @click="resetFilters">បង្ហាញព័ត៌មានទាំងអស់</a-button>
            </div>

            <!-- PAGINATION -->
            <div class="pagination-container" v-if="posts.total > posts.per_page" data-aos="fade-up">
               <a-pagination 
                v-model:current="posts.current_page" 
                :total="posts.total" 
                :page-size="posts.per_page"
                @change="handlePageChange"
                show-less-items
              />
            </div>
          </div>
        </section>
      </a-layout-content>
    </a-layout>
    <a-back-top />
    <Footer />
  </Master>
</template>

<script setup>
import { onMounted, reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import Master from '@/Layouts/Pub/Master.vue';
import Footer from '@/Layouts/Footer.vue';
import { SearchOutlined, ReadOutlined, ArrowRightOutlined, TeamOutlined } from '@ant-design/icons-vue';
import AOS from 'aos';
import 'aos/dist/aos.css';

const props = defineProps({
  posts: Object,
  categories: Array,
  filters: Object
});

const filters = reactive({
  search: props.filters.search || '',
  category: props.filters.category || undefined
});

let searchTimeout;
const handleSearch = () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    router.get('/news', filters, {
      preserveState: true,
      preserveScroll: true,
      only: ['posts', 'filters'],
    });
  }, 500);
};

const resetFilters = () => {
  filters.search = '';
  filters.category = undefined;
  handleSearch();
};

const handlePageChange = (page) => {
  router.get('/news', { ...filters, page }, {
    preserveScroll: true
  });
};

onMounted(() => {
  AOS.init({
    duration: 1000,
    once: true,
    easing: 'ease-out-quad'
  });
});
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap');

.news-index-layout {
  background: transparent;
  font-family: 'Kantumruy Pro', 'Outfit', sans-serif;
  min-height: 100vh;
  padding-top: 60px;
  position: relative;
}

.content-limit { max-width: 1200px; margin: 0 auto; padding: 0 24px; }

/* Decorations */
.glow-orb { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.1; z-index: -1; }
.orb-1 { width: 600px; height: 600px; background: #1890ff; top: -100px; right: -100px; }
.orb-2 { width: 500px; height: 500px; background: #722ed1; bottom: 10%; left: -200px; }

/* Hero */
.news-hero { padding: 80px 0 64px; }
.hero-content { text-align: center; max-width: 800px; margin: 0 auto; }
.pre-title { color: #1890ff; font-weight: 700; letter-spacing: 3px; font-size: 14px; margin-bottom: 24px; display: block; }
.hero-title { font-size: 48px !important; font-weight: 800 !important; color: #001529 !important; margin-bottom: 24px !important; }
.hero-subtitle { font-size: 18px; color: #595959; margin-bottom: 48px; }

.search-bar-container { display: flex; justify-content: center; width: 100%; }
.search-compact-group { 
  display: flex !important; 
  box-shadow: 0 10px 30px rgba(0,0,0,0.05); 
  border-radius: 12px; 
  overflow: hidden;
  width: 100%;
  max-width: 700px;
}
.search-text-input { flex: 2 !important; }
.category-select { flex: 1 !important; min-width: 160px; text-align: left; }
.search-btn { padding: 0 32px !important; font-weight: 700 !important; }

/* Grid Section */
.news-grid-section { padding-bottom: 120px; }
.modern-card { border-radius: 20px; overflow: hidden; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: all 0.3s ease; }
.modern-card:hover { transform: translateY(-12px); box-shadow: 0 20px 40px rgba(0,0,0,0.1) !important; }

.card-image-wrap { height: 240px; overflow: hidden; position: relative; }
.card-image-wrap img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
.modern-card:hover img { transform: scale(1.1); }
.image-placeholder { height: 100%; display: flex; align-items: center; justify-content: center; font-size: 60px; color: #d9d9d9; background: #f0f2f5; }

.date-badge {
  position: absolute;
  top: 16px;
  left: 16px;
  background: rgba(255, 255, 255, 0.9);
  backdrop-filter: blur(8px);
  padding: 8px 16px;
  border-radius: 14px;
  text-align: center;
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}
.date-badge .day { font-size: 20px; font-weight: 800; line-height: 1; color: #001529; }
.date-badge .month { font-size: 12px; font-weight: 600; text-transform: uppercase; color: #1890ff; margin-top: 4px; }

.card-content { padding: 24px; }
.cat-tags { margin-bottom: 16px; }
.post-card-title { 
  font-size: 20px !important; 
  font-weight: 700 !important; 
  margin-bottom: 12px !important;
  color: #001529 !important;
}
.post-card-excerpt { color: #595959; font-size: 14px; line-height: 1.7; }

.card-footer { display: flex; justify-content: space-between; align-items: center; }
.user-name { font-weight: 600; color: #595959; font-size: 14px; }
.read-more-link { font-weight: 700; display: flex; align-items: center; gap: 8px; font-size: 14px; }

.empty-state-box { padding: 80px 0; text-align: center; background: rgba(255,255,255,0.5); border-radius: 32px; border: 2px dashed #d9d9d9; }
.pagination-container { display: flex; justify-content: center; margin-top: 64px; }

@media (max-width: 768px) {
  .hero-title { font-size: 32px !important; }
  .search-compact-group { flex-direction: column; box-shadow: none; gap: 12px; background: transparent; }
  .search-text-input, .category-select, .search-btn { border-radius: 8px !important; width: 100% !important; flex: none !important; }
}
</style>
