<template>
    <Head :title="`សាកលវិទ្យាល័យជាតិមានជ័យ | National Meanchey University`"></Head>

    <Master>
        <div class="welcome-container" :style="{ background: token.colorBgLayout }">
            <!-- Dynamic Background Elements -->
            <div class="glow-orb orb-1" :style="{ background: isDarkMode ? 'rgba(59, 130, 246, 0.08)' : 'rgba(59, 130, 246, 0.15)' }"></div>
            <div class="glow-orb orb-2" :style="{ background: isDarkMode ? 'rgba(139, 92, 246, 0.06)' : 'rgba(139, 92, 246, 0.1)' }"></div>

            <!-- Hero Section (Using existing Carousel but wrapping it) -->
            <section class="hero-wrapper">
                <HeroCarousel />
            </section>

            <!-- Quick Access / Features -->
            <section class="features-section" data-aos="fade-up">
                <div class="content-limit">
                    <a-row :gutter="[32, 32]">
                        <a-col :xs="24" :md="8">
                            <div class="feature-glass-card" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.7)', borderColor: token.colorBorderSecondary }">
                                <div class="card-icon blue"><BookOutlined /></div>
                                <h3 :style="{ color: token.colorTextHeading }">កម្មវិធីសិក្សា</h3>
                                <p :style="{ color: token.colorTextDescription }">ស្វែងយល់ពីកម្មវិធីសិក្សាដ៏សម្បូរបែប និងទំនើបកម្មសម្រាប់អនាគតរបស់អ្នក。</p>
                                <a-button type="link">ស្វែងយល់បន្ថែម <ArrowRightOutlined /></a-button>
                            </div>
                        </a-col>
                        <a-col :xs="24" :md="8">
                            <div class="feature-glass-card" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.7)', borderColor: token.colorBorderSecondary }">
                                <div class="card-icon gold"><BulbOutlined /></div>
                                <h3 :style="{ color: token.colorTextHeading }">ការស្រាវជ្រាវ</h3>
                                <p :style="{ color: token.colorTextDescription }">ជំរុញការបង្កើតថ្មី និងការស្រាវជ្រាវវិទ្យាសាស្ត្រ ដើម្បីការអភិវឌ្ឍន៍សង្គម。</p>
                                <a-button type="link">ស្វែងយល់បន្ថែម <ArrowRightOutlined /></a-button>
                            </div>
                        </a-col>
                        <a-col :xs="24" :md="8">
                            <div class="feature-glass-card" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.7)', borderColor: token.colorBorderSecondary }">
                                <div class="card-icon purple"><TeamOutlined /></div>
                                <h3 :style="{ color: token.colorTextHeading }">ជីវិតនិស្សិត</h3>
                                <p :style="{ color: token.colorTextDescription }">ចូលរួមក្នុងសកម្មភាពចម្រុះ និងបង្កើនបទពិសោធន៍សិក្សាក្នុងបរិស្ថានដ៏រស់រវើក。</p>
                                <a-button type="link">ស្វែងយល់បន្ថែម <ArrowRightOutlined /></a-button>
                            </div>
                        </a-col>
                    </a-row>
                </div>
            </section>

            <!-- News & Updates Section -->
            <section class="news-section">
                <div class="content-limit">
                    <div class="section-header" data-aos="fade-right">
                        <div class="header-text">
                            <div class="pre-title" :style="{ color: token.colorPrimary }">ព័ត៌មាន និងព្រឹត្តិការណ៍</div>
                            <h2 :style="{ color: token.colorTextHeading }">បច្ចុប្បន្នភាពចុងក្រោយ</h2>
                        </div>
                        <a-button type="primary" shape="round" size="large" @click="() => router.visit('/news')" class="view-all-btn">
                            មើលព័ត៌មានទាំងអស់
                        </a-button>
                    </div>

                    <a-row :gutter="[32, 32]" v-if="posts && posts.length">
                        <a-col v-for="(post, index) in posts" :key="post.id" :xs="24" :sm="12" :lg="8" data-aos="fade-up" :data-aos-delay="index * 100">
                            <div class="modern-news-card" @click="goToPost(post.slug)" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                                <div class="card-media">
                                    <div class="media-overlay"></div>
                                    <img v-if="post.featured_image" :src="post.featured_image" :alt="post.title" />
                                    <div v-else class="media-placeholder" :style="{ background: token.colorFillSecondary }">
                                        <ReadOutlined />
                                    </div>
                                    <div class="post-date" :style="{ background: isDarkMode ? 'rgba(0, 0, 0, 0.8)' : 'rgba(255, 255, 255, 0.95)' }">
                                        <span class="day" :style="{ color: token.colorTextHeading }">{{ new Date(post.created_at).getDate() }}</span>
                                        <span class="month" :style="{ color: token.colorTextDescription }">{{ new Date(post.created_at).toLocaleString('default', { month: 'short' }) }}</span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="category-tags">
                                        <span v-for="cat in post.categories" :key="cat.id" class="tag" :style="{ background: token.colorInfoBg, color: token.colorInfoText }">{{ cat.name }}</span>
                                    </div>
                                    <h4 class="post-title" :style="{ color: token.colorTextHeading }">{{ post.title }}</h4>
                                    <p class="post-excerpt" :style="{ color: token.colorTextDescription }">{{ post.content?.replace(/<[^>]*>?/gm, '').substring(0, 100) }}...</p>
                                    <div class="card-footer" :style="{ borderTopColor: token.colorBorderSecondary }">
                                        <span class="read-more" :style="{ color: token.colorPrimary }">អានបន្ត <ArrowRightOutlined /></span>
                                    </div>
                                </div>
                            </div>
                        </a-col>
                    </a-row>

                    <div v-else class="empty-news-state" data-aos="zoom-in" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                        <a-empty description="មិនទាន់មានព័ត៌មានថ្មីៗនៅឡើយទេ" />
                    </div>
                </div>
            </section>

            <!-- Statistics Section -->
             <Banner />
        </div>
        <Footer />
    </Master>
</template>

<script setup>
import { onMounted } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import Master from '@/Layouts/Pub/Master.vue'
import HeroCarousel from './HeroCarousel.vue'
import Banner from '@/Pages/Ecommerce/Public/Banner.vue'
import Footer from '@/Layouts/Footer.vue'
import { 
    ArrowRightOutlined, 
    ReadOutlined, 
    CalendarOutlined, 
    BookOutlined, 
    BulbOutlined, 
    TeamOutlined 
} from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()

defineProps({
    posts: Array
})

onMounted(() => {
    AOS.init({
        duration: 1000,
        once: true,
        easing: 'ease-out-quad'
    })
})

const goToPost = (slug) => {
    router.get(`/news/${slug}`)
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap');

.welcome-container {
    overflow: hidden;
    position: relative;
    font-family: 'Kantumruy Pro', 'Outfit', sans-serif;
    transition: background 0.3s ease;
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
    filter: blur(80px);
    z-index: 0;
}
.orb-1 { width: 400px; height: 400px; top: -100px; right: -100px; }
.orb-2 { width: 300px; height: 300px; bottom: 20%; left: -100px; }

/* Sections */
section { position: relative; z-index: 1; padding: 80px 0; }
.hero-wrapper { padding: 0; }

/* Feature Cards */
.feature-glass-card {
    backdrop-filter: blur(20px);
    border: 1px solid;
    border-radius: 32px;
    padding: 48px 40px;
    height: 100%;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 0 10px 30px rgba(0,0,0,0.02);
    text-align: center;
}

.feature-glass-card:hover {
    transform: translateY(-12px);
    box-shadow: 0 24px 48px rgba(0,0,0,0.06);
}

.card-icon {
    width: 80px;
    height: 80px;
    border-radius: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 32px;
    font-size: 32px;
}

.card-icon.blue { background: #eff6ff; color: #3b82f6; }
.card-icon.gold { background: #fffcf0; color: #eab308; }
.card-icon.purple { background: #f5f3ff; color: #8b5cf6; }

.post-title {
    font-size: 20px;
    font-weight: 700;
    line-height: 1.5;
    margin-bottom: 16px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.feature-glass-card h3 {
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 16px;
}

.feature-glass-card p {
    font-size: 16px;
    line-height: 1.8;
    margin-bottom: 24px;
}

/* News Section */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 64px;
}

.pre-title {
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 12px;
}

.header-text h2 {
    font-size: 42px;
    font-weight: 800;
    margin: 0;
}

.view-all-btn {
    height: 56px;
    padding: 0 40px;
    font-weight: 600;
}

/* Modern News Card */
.modern-news-card {
    border-radius: 24px;
    overflow: hidden;
    cursor: pointer;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
    transition: all 0.3s ease;
    height: 100%;
    border: 1px solid;
}

.modern-news-card:hover {
    box-shadow: 0 20px 40px -12px rgba(0,0,0,0.1);
    transform: scale(1.02);
}

.card-media {
    height: 240px;
    position: relative;
    overflow: hidden;
}

.card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.modern-news-card:hover .card-media img {
    transform: scale(1.1);
}

.media-placeholder {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 64px;
    color: #cbd5e1;
}

.post-date {
    position: absolute;
    top: 20px;
    left: 20px;
    backdrop-filter: blur(10px);
    width: 60px;
    height: 66px;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 2;
}

.post-date .day { font-size: 20px; font-weight: 800; line-height: 1; }
.post-date .month { font-size: 11px; font-weight: 600; text-transform: uppercase; }

.card-body { padding: 32px; }

.category-tags { display: flex; gap: 8px; margin-bottom: 20px; }
.tag {
    font-size: 12px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 30px;
}

.post-excerpt {
    font-size: 15px;
    line-height: 1.7;
    margin-bottom: 24px;
}

.card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 20px;
    border-top: 1px solid;
}

.read-more {
    font-size: 14px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
}

.empty-news-state {
    padding: 100px 0;
    border-radius: 40px;
    border: 2px dashed;
}

@media (max-width: 768px) {
    .content-limit { padding: 0 24px; }
    .header-text h2 { font-size: 32px; }
    .section-header { flex-direction: column; align-items: flex-start; gap: 24px; }
    section { padding: 60px 0; }
}
</style>
