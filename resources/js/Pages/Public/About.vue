<template>
    <Head title="អំពីយើង | About National Meanchey University" />

    <Master>
        <div class="about-page">
            <!-- Hero Section -->
            <section class="about-hero">
                <div class="content-limit">
                    <div class="hero-content" data-aos="fade-up">
                        <span class="badge">National Meanchey University</span>
                        <h1>បេសកកម្ម និងចក្ខុវិស័យរបស់យើង</h1>
                        <p>សាកលវិទ្យាល័យជាតិមានជ័យ គឺជាគ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេក្នុងតំបន់ភូមិភាគពាយព្យនៃប្រទេសកម្ពុជា។</p>
                    </div>
                </div>
                <div class="hero-overlay"></div>
            </section>

            <!-- Stats Bar -->
            <div class="stats-bar animate-fade-in shadow-xl">
                <div class="content-limit">
                    <a-row :gutter="[32, 32]" justify="center">
                        <a-col :xs="12" :md="6">
                            <div class="stat-item">
                                <span class="number">២០០៧</span>
                                <span class="label">ឆ្នាំបង្កើត</span>
                            </div>
                        </a-col>
                        <a-col :xs="12" :md="6">
                            <div class="stat-item">
                                <span class="number">៥០០០+</span>
                                <span class="label">និស្សិតសរុប</span>
                            </div>
                        </a-col>
                        <a-col :xs="12" :md="6">
                            <div class="stat-item">
                                <span class="number">៥</span>
                                <span class="label">មហាវិទ្យាល័យ</span>
                            </div>
                        </a-col>
                        <a-col :xs="12" :md="6">
                            <div class="stat-item">
                                <span class="number">២០+</span>
                                <span class="label">ជំនាញសិក្សា</span>
                            </div>
                        </a-col>
                    </a-row>
                </div>
            </div>

            <!-- Content Sections -->
            <section class="about-content">
                <div class="content-limit">
                    <a-row :gutter="[64, 64]" align="middle">
                        <a-col :xs="24" :lg="12" data-aos="fade-right">
                            <div class="image-stack">
                                <div class="main-img shadow-2xl">
                                    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s" alt="University Campus" />
                                </div>
                                <div class="accent-box"></div>
                            </div>
                        </a-col>
                        <a-col :xs="24" :lg="12" data-aos="fade-left">
                            <div class="text-block">
                                <h2 class="section-title">ប្រវត្តិសង្ខេប</h2>
                                <p>សាកលវិទ្យាល័យជាតិមានជ័យ ត្រូវបានបង្កើតឡើងនៅឆ្នាំ២០០៧ ក្រោមព្រះរាជក្រឹត្យរបស់ព្រះមហាក្សត្រ ដើម្បីឆ្លើយតបទៅនឹងតម្រូវការអប់រំកម្រិតខ្ពស់ និងការបណ្តុះបណ្តាលធនធានមនុស្សនៅក្នុងខេត្តបន្ទាយមានជ័យ និងតំបន់ជុំវិញ។</p>
                                <p>យើងមានមោទនភាពចំពោះការបង្កើតបរិស្ថានសិក្សាដ៏ទំនើប និងប្រសិទ្ធភាព ដែលជួយឱ្យនិស្សិតអាចបញ្ចេញសក្តានុពលរបស់ពួកគេបានពេញលេញ។</p>
                                <div class="values-grid">
                                    <div class="value-card">
                                        <div class="v-icon blue"><ThunderboltOutlined /></div>
                                        <h4>គុណភាព</h4>
                                    </div>
                                    <div class="value-card">
                                        <div class="v-icon gold"><BulbOutlined /></div>
                                        <h4>ការបង្កើតថ្មី</h4>
                                    </div>
                                    <div class="value-card">
                                        <div class="v-icon green"><GlobalOutlined /></div>
                                        <h4>ក្រមសីលធម៌</h4>
                                    </div>
                                </div>
                            </div>
                        </a-col>
                    </a-row>
                </div>
            </section>

            <!-- Mission & Vision Glass Cards -->
            <section class="mission-vision">
                <div class="content-limit">
                    <a-row :gutter="[32, 32]">
                        <a-col :xs="24" :md="12" data-aos="zoom-in">
                            <div class="glass-info-card">
                                <div class="card-head">
                                    <EyeOutlined />
                                    <h3>ចក្ខុវិស័យ</h3>
                                </div>
                                <p>ក្លាយជាមជ្ឈមណ្ឌលឧត្តមភាពក្នុងការអប់រំ ការស្រាវជ្រាវ និងការបណ្តុះបណ្តាលបច្ចេកវិទ្យា ដែលត្រូវបានទទួលស្គាល់ទាំងកម្រិតជាតិ និងអន្តរជាតិ។</p>
                            </div>
                        </a-col>
                        <a-col :xs="24" :md="12" data-aos="zoom-in" data-aos-delay="200">
                            <div class="glass-info-card purple">
                                <div class="card-head">
                                    <AimOutlined />
                                    <h3>បេសកកម្ម</h3>
                                </div>
                                <p>ផ្តល់ការអប់រំប្រកបដោយគុណភាពខ្ពស់ ជំរុញការស្រាវជ្រាវវិទ្យាសាស្ត្រ និងបណ្តុះបណ្តាលនិស្សិតឱ្យមានជំនាញវិជ្ជាជីវៈខ្ពស់ ដើម្បីរួមចំណែកដល់ការអភិវឌ្ឍសេដ្ឋកិច្ចជាតិ។</p>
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
import { onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Pub/Master.vue'
import Footer from '@/Layouts/Footer.vue'
import { 
    ThunderboltOutlined, 
    BulbOutlined, 
    GlobalOutlined, 
    EyeOutlined, 
    AimOutlined 
} from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.about-page {
    background: #f8fafc;
    font-family: 'Kantumruy Pro', sans-serif;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
}

/* Hero Section */
.about-hero {
    height: 500px;
    background: url('https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s') center/cover no-repeat;
    position: relative;
    display: flex;
    align-items: center;
    color: white;
    text-align: center;
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to bottom, rgba(15, 23, 42, 0.7), rgba(15, 23, 42, 0.9));
    z-index: 1;
}

.hero-content {
    position: relative;
    z-index: 2;
}

.hero-content h1 {
    font-size: 52px;
    font-weight: 800;
    margin: 20px 0;
    color: white;
}

.hero-content p {
    font-size: 20px;
    color: #cbd5e1;
    max-width: 800px;
    margin: 0 auto;
}

.badge {
    background: #3b82f6;
    padding: 8px 20px;
    border-radius: 30px;
    font-weight: 700;
    letter-spacing: 1px;
}

/* Stats Bar */
.stats-bar {
    background: white;
    margin-top: -60px;
    position: relative;
    z-index: 10;
    border-radius: 32px;
    padding: 40px 0;
}

.stat-item {
    text-align: center;
}

.stat-item .number {
    display: block;
    font-size: 32px;
    font-weight: 800;
    color: #3b82f6;
    margin-bottom: 8px;
}

.stat-item .label {
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 14px;
}

/* Content */
.about-content { padding: 120px 0; }

.section-title {
    font-size: 32px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 32px;
    position: relative;
    padding-left: 20px;
}

.section-title::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 6px;
    height: 32px;
    background: #3b82f6;
    border-radius: 10px;
}

.text-block p {
    font-size: 18px;
    line-height: 1.8;
    color: #475569;
    margin-bottom: 24px;
}

.image-stack {
    position: relative;
}

.main-img {
    border-radius: 24px;
    overflow: hidden;
    position: relative;
    z-index: 2;
}

.main-img img { width: 100%; }

.accent-box {
    position: absolute;
    bottom: -30px;
    left: -30px;
    width: 200px;
    height: 200px;
    background: #3b82f6;
    border-radius: 24px;
    z-index: 1;
    opacity: 0.1;
}

/* Values Grid */
.values-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-top: 40px;
}

.value-card {
    text-align: center;
}

.v-icon {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    font-size: 24px;
}

.v-icon.blue { background: #eff6ff; color: #3b82f6; }
.v-icon.gold { background: #fffbeb; color: #f59e0b; }
.v-icon.green { background: #f0fdf4; color: #22c55e; }

/* Mission Vision Cards */
.mission-vision { padding-bottom: 120px; }

.glass-info_card {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(20px);
    border: 1px solid white;
    padding: 48px;
    border-radius: 32px;
    height: 100%;
    transition: all 0.3s ease;
}

.glass-info-card {
    background: white;
    padding: 48px;
    border-radius: 32px;
    height: 100%;
    box-shadow: 0 4px 6px rgba(0,0,0,0.02);
    border: 1px solid #f1f5f9;
}

.glass-info-card:hover {
    transform: translateY(-8px);
    border-color: #3b82f6;
}

.card-head {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    font-size: 32px;
    color: #3b82f6;
}

.glass-info-card h3 {
    font-size: 28px;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
}

.glass-info-card p {
    font-size: 18px;
    line-height: 1.8;
    color: #64748b;
}

@media (max-width: 768px) {
    .content-limit { padding: 0 24px; }
    .hero-content h1 { font-size: 36px; }
    .stats-bar { padding: 20px 0; }
    .about-content { padding: 80px 0; }
}
</style>
