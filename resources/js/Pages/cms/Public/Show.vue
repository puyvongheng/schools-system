<template>
  <Head :title="post.title" />
  <Master>
    <a-layout class="article-layout">
      <!-- READ PROGRESS BAR -->
      <div class="progress-container">
        <div class="progress-bar" id="myBar"></div>
      </div>

      <!-- Background Orbs -->
      <div class="glow-orb orb-1"></div>
      <div class="glow-orb orb-2"></div>

      <a-layout-content class="article-main">
        <div class="content-limit-narrow">
          <!-- Article Header -->
          <div class="header-section" data-aos="fade-down">
            <a-breadcrumb class="modern-breadcrumb">
              <a-breadcrumb-item><Link href="/news">ព័ត៌មាន</Link></a-breadcrumb-item>
              <a-breadcrumb-item>{{ post.categories?.[0]?.name || 'ទូទៅ' }}</a-breadcrumb-item>
            </a-breadcrumb>

            <a-typography-title :level="1" class="main-title">
              {{ post.title }}
            </a-typography-title>

            <div class="meta-container">
              <div class="author-info">
                <a-avatar :size="56" class="author-avatar" :src="post.user.avatar">
                  {{ post.user.name.charAt(0) }}
                </a-avatar>
                <div class="author-text">
                  <div class="author-name">{{ post.user.name }}</div>
                  <div class="author-role">អ្នកនិពន្ធអត្ថបទ</div>
                </div>
              </div>

              <div class="meta-details">
                <a-space :size="24" split>
                  <div class="meta-item">
                    <CalendarOutlined />
                    <span>{{ formatDate(post.created_at) }}</span>
                  </div>
                  <div class="meta-item action-item" :class="{ 'liked': liked }" @click="handleLike">
                    <HeartFilled v-if="liked" />
                    <HeartOutlined v-else />
                    <span>{{ currentLikes }}</span>
                  </div>
                  <div class="meta-item action-item" @click="copyLink">
                    <ShareAltOutlined />
                    <span>ចែករំលែក</span>
                  </div>
                </a-space>
              </div>
            </div>
          </div>

          <!-- Featured Image -->
          <div class="featured-image-container" v-if="post.featured_image" data-aos="zoom-in" data-aos-delay="200">
            <a-image 
              :src="'/storage/' + post.featured_image" 
              :alt="post.title" 
              class="featured-img"
              :preview="true"
            />
          </div>

          <!-- Article Content -->
          <div class="article-content-wrapper" data-aos="fade-up">
            <div class="article-body" v-html="post.content"></div>

            <!-- Additional Gallery -->
            <div v-if="post.images?.length" class="gallery-section">
              <a-divider><span class="divider-text">រូបភាពបន្ថែម</span></a-divider>
              <a-row :gutter="[16, 16]">
                <a-col v-for="img in post.images" :key="img.id" :xs="12" :sm="8">
                  <div class="gallery-card">
                    <a-image :src="'/storage/' + img.image_path" class="gallery-image" />
                  </div>
                </a-col>
              </a-row>
            </div>

            <!-- Tags -->
            <div class="tags-section" v-if="post.tags?.length">
              <a-space flex-wrap>
                <a-tag v-for="tag in post.tags" :key="tag.id" color="blue" class="modern-tag">
                  #{{ tag.name }}
                </a-tag>
              </a-space>
            </div>
          </div>

          <a-divider class="content-footer-divider" />

          <!-- Comments Section -->
          <section id="comments" class="comments-area" data-aos="fade-up">
            <div class="section-title-wrapper">
              <a-typography-title :level="3">មតិយោបល់ ({{ post.comments.length }})</a-typography-title>
              <a-button type="primary" shape="round" @click="scrollToForm">
                <template #icon><MessageOutlined /></template> បញ្ចេញមតិ
              </a-button>
            </div>

            <!-- List of Comments -->
            <a-list
              class="comment-list"
              item-layout="horizontal"
              :data-source="post.comments"
            >
              <template #renderItem="{ item }">
                <a-comment>
                  <template #author><span class="comment-author">{{ item.name }}</span></template>
                  <template #avatar>
                    <a-avatar style="background-color: #f56a00">{{ item.name.charAt(0) }}</a-avatar>
                  </template>
                  <template #content>
                    <p class="comment-message">{{ item.message }}</p>
                  </template>
                  <template #datetime>
                    <a-tooltip :title="item.created_at">
                      <span>{{ formatDateShort(item.created_at) }}</span>
                    </a-tooltip>
                  </template>
                </a-comment>
              </template>
            </a-list>

            <!-- New Comment Form -->
            <div class="comment-form-container" id="comment-form">
              <a-card class="glass-card" :bordered="false">
                <a-typography-title :level="4">ចូលរួមមតិរបស់អ្នក</a-typography-title>
                <a-form layout="vertical">
                  <a-form-item label="សាររបស់អ្នក">
                    <a-textarea 
                      v-model:value="commentForm.message" 
                      placeholder="សរសេរមតិយោបល់របស់អ្នកនៅទីនេះ..." 
                      :rows="4" 
                    />
                  </a-form-item>
                  <a-row :gutter="16">
                    <a-col :xs="24" :sm="16">
                      <a-form-item label="ឈ្មោះ">
                        <a-input v-model:value="commentForm.name" placeholder="ឈ្មោះរបស់អ្នក" />
                      </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="8">
                      <a-form-item label=" ">
                        <a-button 
                          type="primary" 
                          block 
                          size="large" 
                          @click="submitComment" 
                          :loading="commentForm.processing"
                        >
                          ផ្ញើមតិ
                        </a-button>
                      </a-form-item>
                    </a-col>
                  </a-row>
                </a-form>
              </a-card>
            </div>
          </section>
        </div>
      </a-layout-content>

      <!-- RELATED POSTS -->
      <section class="related-section" v-if="relatedPosts.length">
        <div class="content-limit">
          <div class="related-header">
            <a-typography-title :level="2">អត្ថបទពាក់ព័ន្ធ</a-typography-title>
            <Link href="/news" class="view-all-link">
              មើលទាំងអស់ <ArrowRightOutlined />
            </Link>
          </div>
          <a-row :gutter="[24, 24]">
            <a-col v-for="rel in relatedPosts" :key="rel.id" :xs="24" :sm="8">
              <a-card hoverable class="related-post-card" @click="router.get(`/news/${rel.slug}`)">
                <template #cover>
                  <div class="card-image-wrap">
                    <img v-if="rel.featured_image" :src="'/storage/' + rel.featured_image" :alt="rel.title" />
                    <div v-else class="image-placeholder"><ReadOutlined /></div>
                  </div>
                </template>
                <a-card-meta :title="rel.title">
                  <template #description>
                    <div class="rel-meta">
                      <CalendarOutlined /> <span>{{ formatDateShort(rel.created_at) }}</span>
                    </div>
                  </template>
                </a-card-meta>
              </a-card>
            </a-col>
          </a-row>
        </div>
      </section>

      <a-back-top />
    </a-layout>
    <Footer />
  </Master>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Head, router, useForm, usePage, Link } from '@inertiajs/vue3';
import Master from '@/Layouts/Pub/Master.vue';
import Footer from '@/Layouts/Footer.vue';
import { 
  HeartOutlined, 
  HeartFilled, 
  ShareAltOutlined, 
  CalendarOutlined, 
  ArrowRightOutlined,
  ReadOutlined,
  MessageOutlined
} from '@ant-design/icons-vue';
import axios from 'axios';
import { message } from 'ant-design-vue';
import AOS from 'aos';
import 'aos/dist/aos.css';

const props = defineProps({
  post: Object,
  isLiked: Boolean,
  likesCount: Number,
  relatedPosts: Array
});

const liked = ref(props.isLiked);
const currentLikes = ref(props.likesCount);
const page = usePage();

const commentForm = useForm({
  message: '',
  name: page.props.auth?.user?.name || '',
});

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('km-KH', { 
    year: 'numeric', month: 'long', day: 'numeric',
    weekday: 'long'
  });
};

const formatDateShort = (date) => {
  return new Date(date).toLocaleDateString('km-KH', { 
    year: 'numeric', month: 'short', day: 'numeric' 
  });
};

const handleLike = async () => {
  if (!page.props.auth?.user) {
    message.warning('សូមចូលគណនីដើម្បីចូលចិត្តអត្ថបទនេះ');
    return;
  }
  try {
    const res = await axios.post(`/api/cms/posts/${props.post.id}/like`);
    liked.value = res.data.liked;
    currentLikes.value = res.data.likesCount;
  } catch (err) {
    console.error(err);
  }
};

const copyLink = () => {
  navigator.clipboard.writeText(window.location.href);
  message.success('បានចម្លងតំណភ្ជាប់ជោគជ័យ!');
};

const submitComment = () => {
  if (!commentForm.message || !commentForm.name) {
    message.error('សូមបំពេញឈ្មោះ និងសាររបស់អ្នក');
    return;
  }
  commentForm.post(`/api/cms/posts/${props.post.id}/comment`, {
    preserveScroll: true,
    onSuccess: () => {
      commentForm.message = '';
      message.success('មតិរបស់អ្នកត្រូវបានផ្ញើ!');
    }
  });
};

const scrollToForm = () => {
   document.getElementById('comment-form').scrollIntoView({ behavior: 'smooth' });
};

onMounted(() => {
  window.onscroll = function() {
    let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
    let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    let scrolled = (winScroll / height) * 100;
    const bar = document.getElementById("myBar");
    if (bar) bar.style.width = scrolled + "%";
  };

  AOS.init({
    duration: 1000,
    once: true,
    easing: 'ease-out-quad'
  });
});
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap');

.article-layout {
  font-family: 'Kantumruy Pro', 'Outfit', sans-serif;
  min-height: 100vh;
  padding-top: 60px;
}

.content-limit { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
.content-limit-narrow { max-width: 800px; margin: 0 auto; padding: 0 24px; }

/* Progress Bar */
.progress-container { width: 100%; height: 4px; background: rgba(0,0,0,0.05); position: fixed; top: 0; z-index: 2000; left: 0; }
.progress-bar { height: 100%; background: linear-gradient(90deg, #1890ff, #722ed1); width: 0%; transition: width 0.1s ease; }

/* Background Orbs */
.glow-orb { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.1; z-index: -1; }
.orb-1 { width: 600px; height: 600px; background: #1890ff; top: -100px; left: -200px; }
.orb-2 { width: 500px; height: 500px; background: #722ed1; top: 200px; right: -150px; }

.article-main { padding: 40px 0; }

/* Header */
.modern-breadcrumb { margin-bottom: 32px; font-weight: 500; }
.main-title { 
  font-size: 44px !important; 
  font-weight: 800 !important; 
  line-height: 1.2 !important; 
  color: #001529 !important;
  margin-bottom: 40px !important;
}

.meta-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 24px;
  padding: 24px 0;
  border-bottom: 1px solid rgba(0,0,0,0.06);
  margin-bottom: 48px;
}

.author-info { display: flex; align-items: center; gap: 16px; }
.author-avatar { border: 2px solid #1890ff; padding: 2px; background: white; }
.author-name { font-weight: 700; font-size: 16px; color: #001529; line-height: 1.2; }
.author-role { font-size: 12px; color: #8c8c8c; font-weight: 500; text-transform: uppercase; }

.meta-item { display: flex; align-items: center; gap: 8px; color: #595959; font-weight: 500; }
.action-item { cursor: pointer; transition: all 0.3s; padding: 4px 12px; border-radius: 100px; }
.action-item:hover { background: rgba(24, 144, 255, 0.08); color: #1890ff; }
.liked { color: #f5222d; font-weight: 700; }

/* Featured Image */
.featured-image-container { 
  margin-bottom: 60px; 
  border-radius: 24px; 
  overflow: hidden; 
  box-shadow: 0 20px 50px rgba(0,0,0,0.1); 
}
:deep(.featured-img) { width: 100%; height: auto; display: block; }

/* Article Body */
.article-content-wrapper { margin-bottom: 80px; }
.article-body { font-size: 18px; line-height: 1.8; color: #262626; }
:deep(.article-body p) { margin-bottom: 24px; }
:deep(.article-body h2) { font-size: 28px; font-weight: 700; margin: 48px 0 24px; color: #001529; }
:deep(.article-body img) { max-width: 100%; border-radius: 12px; margin: 24px 0; }
:deep(.article-body blockquote) { 
  border-left: 4px solid #1890ff; 
  padding-left: 24px; 
  margin: 40px 0; 
  font-style: italic; 
  color: #595959; 
  font-size: 20px;
}

.divider-text { color: #8c8c8c; font-weight: 600; font-size: 14px; text-transform: uppercase; letter-spacing: 2px; }
.gallery-section { margin: 60px 0; }
.gallery-card { border-radius: 16px; overflow: hidden; height: 160px; }
:deep(.gallery-image) { width: 100%; height: 100%; object-fit: cover; }

.tags-section { margin-top: 40px; }
.modern-tag { padding: 4px 16px; border-radius: 100px; font-weight: 600; cursor: pointer; }

/* Comments */
.comments-area { margin-top: 100px; }
.section-title-wrapper { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }

.comment-author { font-weight: 700; color: #001529; }
.comment-message { color: #595959; font-size: 15px; line-height: 1.6; }
.comment-list { margin-bottom: 60px; }

.comment-form-container { margin-top: 60px; }
.glass-card { 
  backdrop-filter: blur(10px); 
  border-radius: 24px; 
  box-shadow: 0 10px 30px rgba(0,0,0,0.05); 
  padding: 24px;
}

/* Related */
.related-section { padding: 80px 0; border-top: 1px solid #f0f0f0; }
.related-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 48px; }
.view-all-link { color: #1890ff; font-weight: 700; font-size: 15px; }

.related-post-card { border-radius: 20px; overflow: hidden; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
.card-image-wrap { height: 180px; overflow: hidden; }
.card-image-wrap img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s; }
.related-post-card:hover img { transform: scale(1.1); }
.image-placeholder { height: 100%; display: flex; align-items: center; justify-content: center; font-size: 40px; color: #d9d9d9; }
.rel-meta { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #8c8c8c; }

@media (max-width: 576px) {
  .main-title { font-size: 32px !important; }
  .meta-container { flex-direction: column; align-items: flex-start; }
}
</style>
