<template>
  <Head :title="post.title" />
  <Master>
    <div class="article-viewer-container">
      <!-- Decor Orbs -->
      <div class="glow-orb orb-1"></div>
      <div class="glow-orb orb-2"></div>

      <!-- READ PROGRESS BAR -->
      <div class="progress-container">
        <div class="progress-bar" id="myBar"></div>
      </div>

      <!-- Article Header Section -->
      <header class="article-header" data-aos="fade-down">
        <div class="content-limit-narrow">
          <div class="header-content">
             <div class="breadcrumb-nav">
               <Link href="/news">ព័ត៌មាន</Link> 
               <span class="sep">/</span> 
               <span class="current">{{ post.categories?.[0]?.name || 'ទូទៅ' }}</span>
             </div>

             <h1 class="article-title">{{ post.title }}</h1>
             
             <div class="article-meta-pill">
                <div class="author-block">
                   <a-avatar :size="48" class="author-avatar">{{ post.user.name.charAt(0) }}</a-avatar>
                   <div class="author-details">
                      <span class="name">{{ post.user.name }}</span>
                      <span class="title">អ្នកនិពន្ធ</span>
                   </div>
                </div>
                <div class="meta-divider"></div>
                <div class="date-block">
                   <CalendarOutlined />
                   <span>{{ new Date(post.created_at).toLocaleDateString('km-KH', { year: 'numeric', month: 'long', day: 'numeric' }) }}</span>
                </div>
                <div class="meta-divider"></div>
                <div class="stats-block">
                   <a-space size="large">
                      <div class="stat-item" :class="{ 'liked': liked }" @click="handleLike">
                         <HeartFilled v-if="liked" />
                         <HeartOutlined v-else />
                         <span>{{ currentLikes }}</span>
                      </div>
                      <div class="stat-item" @click="copyLink">
                         <ShareAltOutlined />
                      </div>
                   </a-space>
                </div>
             </div>
          </div>
        </div>
      </header>

      <!-- Featured Image Area -->
      <section class="featured-media-section" v-if="post.featured_image" data-aos="zoom-in" data-aos-delay="200">
        <div class="content-limit">
          <div class="featured-image-wrapper">
             <img :src="'/storage/' + post.featured_image" :alt="post.title" />
             <div class="image-overlay"></div>
          </div>
        </div>
      </section>

      <!-- Main Article Body -->
      <main class="article-body-section">
        <div class="content-limit-narrow">
          <div class="article-content" v-html="post.content" data-aos="fade-up"></div>

          <!-- Gallery Section -->
          <div v-if="post.images?.length" class="gallery-container" data-aos="fade-up">
             <h3 class="section-label">រូបភាពបន្ថែម</h3>
             <a-row :gutter="[16, 16]">
                <a-col v-for="img in post.images" :key="img.id" :xs="12" :sm="8">
                   <div class="gallery-item-wrapper">
                      <a-image :src="'/storage/' + img.image_path" class="gallery-img" />
                   </div>
                </a-col>
             </a-row>
          </div>

          <div class="tags-row" v-if="post.tags?.length" data-aos="fade-up">
             <span v-for="tag in post.tags" :key="tag.id" class="tag-pill">#{{ tag.name }}</span>
          </div>

          <a-divider class="section-divider" />

          <!-- Comments Section -->
          <section id="comments" class="comments-section" data-aos="fade-up">
            <div class="section-header-flex">
               <h3 class="section-title">មតិយោបល់ ({{ post.comments.length }})</h3>
               <a-button type="primary" shape="round" @click="scrollToForm">បញ្ចេញមតិ</a-button>
            </div>

            <!-- COMMENT FORM -->
            <div class="comment-form-glass" id="comment-form">
              <h4>ចូលរួមមតិរបស់អ្នក</h4>
              <a-form layout="vertical">
                <a-form-item>
                  <a-textarea 
                    v-model:value="commentForm.message" 
                    placeholder="សរសេរមតិយោបល់របស់អ្នកនៅទីនេះ..." 
                    :rows="4" 
                    class="modern-textarea"
                  />
                </a-form-item>
                <a-row :gutter="16">
                  <a-col :xs="24" :md="14">
                    <a-form-item>
                      <a-input v-model:value="commentForm.name" placeholder="ឈ្មោះរបស់អ្នក" class="modern-input" />
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="10">
                    <a-button 
                      type="primary" 
                      size="large" 
                      @click="submitComment" 
                      :loading="commentForm.processing" 
                      block 
                      class="submit-comment-btn"
                    >
                      ផ្ញើមតិយោបល់
                    </a-button>
                  </a-col>
                </a-row>
              </a-form>
            </div>

            <!-- COMMENT LIST -->
            <div class="comments-list">
              <div v-for="item in post.comments" :key="item.id" class="comment-item" data-aos="fade-up">
                <a-avatar :size="48" class="commenter-avatar">{{ item.name.charAt(0) }}</a-avatar>
                <div class="comment-content-wrapper">
                  <div class="comment-item-header">
                    <span class="user-name">{{ item.name }}</span>
                    <span class="date">{{ new Date(item.created_at).toLocaleDateString() }}</span>
                  </div>
                  <p class="message">{{ item.message }}</p>
                </div>
              </div>
            </div>
          </section>
        </div>
      </main>

      <!-- RELATED POSTS -->
      <section class="related-posts-section" v-if="relatedPosts.length">
        <div class="content-limit">
          <div class="section-header">
             <h2 class="section-title" data-aos="fade-right">អត្ថបទពាក់ព័ន្ធ</h2>
             <Link href="/news" class="view-all" data-aos="fade-left">មើលទាំងអស់ <ArrowRightOutlined /></Link>
          </div>
          <a-row :gutter="[32, 32]">
             <a-col v-for="rel in relatedPosts" :key="rel.id" :xs="24" :sm="8" data-aos="fade-up">
               <div class="related-card" @click="router.get(`/news/${rel.slug}`)">
                  <div class="rel-media">
                     <img v-if="rel.featured_image" :src="'/storage/' + rel.featured_image" />
                     <div v-else class="rel-placeholder"><ReadOutlined /></div>
                  </div>
                  <div class="rel-body">
                     <span class="rel-date">{{ new Date(rel.created_at).toLocaleDateString() }}</span>
                     <h4 class="rel-title">{{ rel.title }}</h4>
                  </div>
               </div>
             </a-col>
          </a-row>
        </div>
      </section>
    </div>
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
  ReadOutlined 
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

.article-viewer-container {
  background-color: #fcfdfe;
  min-height: 100vh;
  position: relative;
  overflow: hidden;
  font-family: 'Kantumruy Pro', 'Outfit', sans-serif;
  padding-top: 80px;
}

.content-limit { max-width: 1400px; margin: 0 auto; padding: 0 40px; }
.content-limit-narrow { max-width: 900px; margin: 0 auto; padding: 0 40px; }

/* Background Decorations */
.glow-orb { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.1; z-index: 0; }
.orb-1 { width: 500px; height: 500px; background: #3b82f6; top: 0; left: -200px; }
.orb-2 { width: 400px; height: 400px; background: #8b5cf6; top: 300px; right: -150px; }

/* Progress Bar */
.progress-container { width: 100%; height: 5px; background: #f1f5f9; position: fixed; top: 0; z-index: 2000; left: 0; }
.progress-bar { height: 5px; background: linear-gradient(to right, #3b82f6, #8b5cf6); width: 0%; transition: width 0.1s ease; }

/* Header Section */
.article-header { padding: 60px 0 40px; position: relative; z-index: 1; }
.breadcrumb-nav { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 24px; text-transform: uppercase; letter-spacing: 1px; }
.breadcrumb-nav a { color: #3b82f6; }
.article-title { font-size: 48px; font-weight: 800; color: #0f172a; line-height: 1.25; margin-bottom: 40px; }

.article-meta-pill {
  background: white;
  border: 1px solid #f1f5f9;
  border-radius: 100px;
  padding: 8px 32px 8px 8px;
  display: inline-flex;
  align-items: center;
  gap: 24px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.03);
}

.author-block { display: flex; align-items: center; gap: 12px; }
.author-avatar { background: #3b82f6; font-weight: 700; border: 3px solid #eff6ff; }
.author-details { display: flex; flex-direction: column; }
.author-details .name { font-weight: 700; color: #1e293b; font-size: 15px; }
.author-details .title { font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; }

.meta-divider { width: 1px; height: 30px; background: #f1f5f9; }
.date-block { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: #64748b; }
.date-block span { transform: translateY(1px); }

.stat-item { cursor: pointer; display: flex; align-items: center; gap: 6px; font-weight: 700; color: #64748b; transition: all 0.3s; padding: 8px 12px; border-radius: 50%; }
.stat-item:hover { background: #f1f5f9; color: #1e293b; }
.stat-item.liked { color: #ef4444; }

/* Featured Media */
.featured-media-section { padding-bottom: 60px; position: relative; z-index: 1; }
.featured-image-wrapper { position: relative; border-radius: 40px; overflow: hidden; box-shadow: 0 40px 80px -20px rgba(0,0,0,0.15); }
.featured-image-wrapper img { width: 100%; height: auto; display: block; }

/* Article Content */
.article-body-section { padding-bottom: 80px; position: relative; z-index: 1; }
.article-content { font-size: 19px; line-height: 1.9; color: #334155; }
:deep(.article-content p) { margin-bottom: 28px; }
:deep(.article-content h2) { font-size: 32px; font-weight: 800; color: #0f172a; margin: 48px 0 24px; }
:deep(.article-content blockquote) { padding-left: 32px; border-left: 4px solid #3b82f6; font-style: italic; color: #475569; margin: 40px 0; font-size: 22px; }

.gallery-container { margin-top: 60px; padding: 40px; background: #f8fafc; border-radius: 32px; }
.section-label { font-size: 14px; font-weight: 800; color: #3b82f6; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 24px; text-align: center; }

.tags-row { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 48px; }
.tag-pill { background: #f1f5f9; color: #64748b; padding: 8px 20px; border-radius: 100px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
.tag-pill:hover { background: #3b82f6; color: white; transform: translateY(-2px); }

/* Comments */
.comments-section { margin-top: 80px; }
.section-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
.section-title { font-size: 28px; font-weight: 800; color: #0f172a; margin: 0; }

.comment-form-glass {
  background: white;
  border: 1px solid #f1f5f9;
  border-radius: 32px;
  padding: 40px;
  box-shadow: 0 20px 40px rgba(0,0,0,0.03);
  margin-bottom: 60px;
}
.comment-form-glass h4 { font-size: 20px; font-weight: 700; margin-bottom: 24px; }
.modern-textarea { border-radius: 20px; border: 1.5px solid #f1f5f9; padding: 16px; font-size: 16px; background: #fafbfc; transition: all 0.3s; }
.modern-textarea:focus { border-color: #3b82f6; background: white; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); }
.modern-input { border-radius: 100px; height: 52px; padding: 0 24px; border: 1.5px solid #f1f5f9; background: #fafbfc; }
.submit-comment-btn { height: 52px; border-radius: 100px; font-weight: 700; box-shadow: 0 8px 16px rgba(59, 130, 246, 0.2); }

.comment-item { display: flex; gap: 24px; margin-bottom: 40px; padding-bottom: 40px; border-bottom: 1px solid #f1f5f9; }
.commenter-avatar { background: #eff6ff; color: #3b82f6; font-weight: 700; border: 1px solid #dbeafe; }
.comment-item-header { display: flex; align-items: baseline; gap: 12px; margin-bottom: 8px; }
.user-name { font-weight: 700; font-size: 16px; color: #1e293b; }
.comment-item-header .date { font-size: 12px; color: #94a3b8; font-weight: 600; }
.comment-content-wrapper .message { font-size: 16px; line-height: 1.7; color: #475569; }

/* Related Posts */
.related-posts-section { background: white; padding: 100px 0; border-top: 1px solid #f1f5f9; }
.section-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 60px; }
.view-all { font-weight: 700; color: #3b82f6; display: flex; align-items: center; gap: 8px; font-size: 15px; }

.related-card { cursor: pointer; border-radius: 24px; overflow: hidden; transition: all 0.3s; }
.related-card:hover { transform: translateY(-10px); }
.rel-media { height: 180px; overflow: hidden; border-radius: 20px; margin-bottom: 16px; }
.rel-media img { width: 100%; height: 100%; object-fit: cover; }
.rel-placeholder { height: 100%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; font-size: 48px; color: #cbd5e1; }
.rel-date { font-size: 12px; font-weight: 700; color: #3b82f6; margin-bottom: 8px; display: block; }
.rel-title { font-size: 18px; font-weight: 700; color: #1e293b; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

@media (max-width: 768px) {
  .article-title { font-size: 32px; }
  .article-meta-pill { flex-direction: column; border-radius: 32px; padding: 24px; align-items: flex-start; gap: 16px; width: 100%; }
  .meta-divider { display: none; }
  .content-limit-narrow, .content-limit { padding: 0 24px; }
}
</style>
