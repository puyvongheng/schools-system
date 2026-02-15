<template>
  <Head :title="`ព័ត៌មាន និងព្រឹត្តិការណ៍ | National Meanchey University`"></Head>
  <Master>
    <div class="public-news-container">
      <!-- Decor Orbs -->
      <div class="glow-orb orb-1"></div>
      <div class="glow-orb orb-2"></div>

      <!-- Hero Header Section -->
      <section class="news-hero">
        <div class="content-limit">
          <div class="hero-content" data-aos="fade-up">
            <div class="pre-title">NEWS & ARCHIVE</div>
            <h1 class="hero-title">បច្ចុប្បន្នភាព និងព្រឹត្តិការណ៍</h1>
            <p class="hero-subtitle">ស្វែងយល់ពីសាច់រឿង ការស្រាវជ្រាវ និងសកម្មភាពនានារបស់សាកលវិទ្យាល័យជាតិមានជ័យ។</p>
            
            <!-- Modern Search & Filter Bar -->
            <div class="search-glass-wrapper">
              <div class="search-group">
                <SearchOutlined class="search-icon" />
                <input 
                  v-model="filters.search" 
                  type="text" 
                  placeholder="ស្វែងរកព័ត៌មាន..." 
                  @input="handleSearch"
                />
              </div>
              <div class="divider"></div>
              <div class="category-group">
                <a-select 
                  v-model:value="filters.category" 
                  placeholder="គ្រប់ប្រភេទ" 
                  style="width: 180px" 
                  bordered="false"
                  allow-clear 
                  @change="handleSearch"
                  class="modern-select"
                >
                  <a-select-option v-for="cat in categories" :key="cat.slug" :value="cat.slug">
                    {{ cat.name }}
                  </a-select-option>
                </a-select>
              </div>
              <a-button type="primary" class="filter-btn" @click="handleSearch">ស្វែងរក</a-button>
            </div>
          </div>
        </div>
      </section>

      <!-- Main Content -->
      <section class="news-grid-section">
        <div class="content-limit">
          <a-row :gutter="[32, 40]" v-if="posts.data.length">
            <a-col v-for="(post, index) in posts.data" :key="post.id" :xs="24" :sm="12" :lg="8" data-aos="fade-up" :data-aos-delay="index * 100">
              <div class="modern-post-card" @click="router.get(`/news/${post.slug}`)">
                <div class="card-media">
                  <div class="media-overlay"></div>
                  <img v-if="post.featured_image" :src="'/storage/' + post.featured_image" :alt="post.title" />
                  <div v-else class="media-placeholder">
                    <ReadOutlined />
                  </div>
                  <div class="post-date-badge">
                    <span class="day">{{ new Date(post.created_at).getDate() }}</span>
                    <span class="month">{{ new Date(post.created_at).toLocaleString('default', { month: 'short' }) }}</span>
                  </div>
                </div>
                <div class="card-body">
                  <div class="category-tags">
                    <span v-for="cat in post.categories" :key="cat.id" class="tag">{{ cat.name }}</span>
                  </div>
                  <h3 class="post-title">{{ post.title }}</h3>
                  <p class="post-excerpt">{{ post.content?.replace(/<[^>]*>?/gm, '').substring(0, 110) }}...</p>
                  
                  <div class="card-footer">
                    <div class="author-info">
                      <a-avatar :size="32" class="author-avatar">{{ post.user.name.charAt(0) }}</a-avatar>
                      <span class="author-name">{{ post.user.name }}</span>
                    </div>
                    <span class="read-more">អានបន្ត <ArrowRightOutlined /></span>
                  </div>
                </div>
              </div>
            </a-col>
          </a-row>

          <!-- EMPTY STATE -->
          <div v-else class="empty-state" data-aos="zoom-in">
            <a-empty description="មិនមានព័ត៌មានដែលអ្នកកំពុងស្វែងរកទេ" />
            <a-button type="link" @click="resetFilters">បង្ហាញព័ត៌មានទាំងអស់</a-button>
          </div>

          <!-- PAGINATION -->
          <div class="pagination-wrapper" v-if="posts.total > posts.per_page" data-aos="fade-up">
             <a-pagination 
              v-model:current="posts.current_page" 
              :total="posts.total" 
              :page-size="posts.per_page"
              @change="handlePageChange"
              class="modern-pagination"
              show-less-items
            />
          </div>
        </div>
      </section>
    </div>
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

.public-news-container {
  background-color: #f8fafc;
  min-height: 100vh;
  overflow: hidden;
  position: relative;
  font-family: 'Kantumruy Pro', 'Outfit', sans-serif;
  padding-top: 80px; /* Offset for fixed nav */
}

.content-limit {
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 40px;
}

/* Background Decorations */
.glow-orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(100px);
  opacity: 0.12;
  z-index: 0;
}
.orb-1 { width: 600px; height: 600px; background: #3b82f6; top: -100px; right: -100px; }
.orb-2 { width: 500px; height: 500px; background: #8b5cf6; bottom: 10%; left: -200px; }

/* Hero Section */
.news-hero {
  padding: 80px 0 60px;
  position: relative;
  z-index: 1;
}

.hero-content {
  text-align: center;
  max-width: 800px;
  margin: 0 auto;
}

.pre-title {
  font-size: 14px;
  font-weight: 700;
  color: #3b82f6;
  text-transform: uppercase;
  letter-spacing: 3px;
  margin-bottom: 20px;
}

.hero-title {
  font-size: 52px;
  font-weight: 800;
  color: #0f172a;
  line-height: 1.2;
  margin-bottom: 24px;
}

.hero-subtitle {
  font-size: 20px;
  color: #64748b;
  line-height: 1.6;
  margin-bottom: 48px;
}

/* Search Glass Bar */
.search-glass-wrapper {
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.8);
  padding: 10px 10px 10px 30px;
  border-radius: 100px;
  display: flex;
  align-items: center;
  box-shadow: 0 20px 40px rgba(0,0,0,0.06);
  max-width: 700px;
  margin: 0 auto;
  transition: all 0.3s ease;
}

.search-glass-wrapper:focus-within {
  transform: translateY(-4px);
  box-shadow: 0 25px 50px rgba(0,0,0,0.1);
  background: #ffffff;
}

.search-group {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 12px;
}

.search-icon {
  font-size: 20px;
  color: #94a3b8;
}

.search-group input {
  width: 100%;
  border: none;
  background: transparent;
  outline: none;
  font-size: 16px;
  color: #1e293b;
  font-weight: 500;
}

.search-glass-wrapper .divider {
  width: 1px;
  height: 30px;
  background: #e2e8f0;
  margin: 0 20px;
}

.filter-btn {
  height: 52px;
  border-radius: 100px;
  padding: 0 32px;
  font-weight: 700;
  font-size: 16px;
  box-shadow: 0 8px 16px rgba(59, 130, 246, 0.25);
}

.news-grid-section {
  padding-bottom: 120px;
  position: relative;
  z-index: 1;
}

/* Post Cards */
.modern-post-card {
  background: white;
  border-radius: 32px;
  overflow: hidden;
  cursor: pointer;
  box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
  transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  height: 100%;
  border: 1px solid #f1f5f9;
}

.modern-post-card:hover {
  transform: translateY(-16px);
  box-shadow: 0 30px 60px -12px rgba(0,0,0,0.12);
}

.card-media {
  height: 280px;
  position: relative;
  overflow: hidden;
}

.card-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.6s ease;
}

.modern-post-card:hover .card-media img {
  transform: scale(1.1);
}

.media-placeholder {
  height: 100%;
  background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 72px;
  color: #cbd5e1;
}

.post-date-badge {
  position: absolute;
  top: 24px;
  left: 24px;
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(10px);
  width: 65px;
  height: 72px;
  border-radius: 18px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  z-index: 2;
  box-shadow: 0 8px 16px rgba(0,0,0,0.1);
}

.post-date-badge .day { font-size: 22px; font-weight: 800; line-height: 1; color: #1e293b; }
.post-date-badge .month { font-size: 12px; font-weight: 600; text-transform: uppercase; color: #3b82f6; margin-top: 4px; }

.card-body { padding: 32px; }

.category-tags { display: flex; gap: 8px; margin-bottom: 20px; }
.tag {
  font-size: 11px;
  font-weight: 700;
  color: #3b82f6;
  background: #eff6ff;
  padding: 6px 16px;
  border-radius: 100px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.post-title {
  font-size: 22px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.4;
  margin-bottom: 16px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  height: 60px;
}

.post-excerpt {
  color: #64748b;
  font-size: 15px;
  line-height: 1.8;
  margin-bottom: 24px;
}

.card-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 24px;
  border-top: 1px solid #f1f5f9;
}

.author-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.author-avatar {
  background: #3b82f6;
  font-weight: 600;
}

.author-name {
  font-size: 14px;
  font-weight: 600;
  color: #475569;
}

.read-more {
  font-size: 14px;
  font-weight: 700;
  color: #3b82f6;
  display: flex;
  align-items: center;
  gap: 8px;
}

.empty-state {
  padding: 120px 0;
  text-align: center;
  background: white;
  border-radius: 40px;
  border: 2px dashed #e2e8f0;
}

.pagination-wrapper {
  margin-top: 80px;
  display: flex;
  justify-content: center;
}

@media (max-width: 768px) {
  .content-limit { padding: 0 24px; }
  .hero-title { font-size: 36px; }
  .hero-subtitle { font-size: 16px; }
  .search-glass-wrapper {
    flex-direction: column;
    border-radius: 32px;
    padding: 24px;
    gap: 16px;
  }
  .search-glass-wrapper .divider { display: none; }
  .modern-select { width: 100% !important; }
  .filter-btn { width: 100%; }
}
</style>
