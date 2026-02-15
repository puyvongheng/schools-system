<template>
    <Head title="ជំនាញសិក្សា | Our Majors" />

    <Master>
        <div class="majors-page">
            <!-- Hero Header -->
            <div class="hero-section">
                <div class="content-limit">
                    <div class="badge animate-fade-in">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                    <h1 class="animate-fade-up">ជំនាញសិក្សា និងមហាវិទ្យាល័យ</h1>
                    <p class="animate-fade-up delay-100">ស្វែងរកអាជីព និងអនាគតរបស់អ្នកតាមរយៈកម្មវិធីសិក្សាដ៏សម្បូរបែប និងទំនើបកម្ម។</p>
                </div>
                <div class="hero-bg-accent"></div>
            </div>

            <div class="main-content content-limit">
                <!-- Faculty Navigation (Tabs-like) -->
                <div class="faculty-nav" data-aos="fade-up">
                    <div 
                        v-for="faculty in faculties" 
                        :key="faculty.id" 
                        class="nav-item"
                        :class="{ active: selectedFaculty?.id === faculty.id }"
                        @click="selectedFaculty = faculty"
                    >
                        {{ faculty.name }}
                    </div>
                </div>

                <!-- Display Selected Faculty Content -->
                <div v-if="selectedFaculty" class="faculty-detail animate-fade-in">
                    <div class="faculty-header">
                        <div class="faculty-icon"><BankOutlined /></div>
                        <h2>{{ selectedFaculty.name }}</h2>
                    </div>

                    <div v-for="dept in selectedFaculty.departments" :key="dept.id" class="dept-section">
                        <div class="dept-title">
                            <div class="line"></div>
                            <h3>{{ dept.name }}</h3>
                        </div>

                        <a-row :gutter="[24, 24]">
                            <a-col v-for="major in dept.majors" :key="major.id" :xs="24" :sm="12" :lg="8">
                                <div class="major-card" data-aos="zoom-in">
                                    <div class="card-glow"></div>
                                    <div class="major-icon"><ReadOutlined /></div>
                                    <h4 class="major-name">{{ major.name }}</h4>
                                    <div class="major-meta">
                                        <span><CalendarOutlined /> {{ major.duration_years || 4 }} ឆ្នាំ</span>
                                        <span v-if="major.degree_type"><SafetyCertificateOutlined /> {{ major.degree_type }}</span>
                                    </div>
                                    <p class="major-desc">{{ major.description || 'កម្មវិធីសិក្សាដែលផ្ដោតលើគុណភាព និងជំនាញបច្ចេកទេសពិតប្រាកដ។' }}</p>
                                    <a-button type="primary" ghost block class="learn-more">ព័ត៌មានលម្អិត</a-button>
                                </div>
                            </a-col>
                        </a-row>

                        <div v-if="!dept.majors?.length" class="empty-dept">
                            <a-empty description="មិនទាន់មានជំនាញក្នុងដេប៉ាតឺម៉ង់នេះនៅឡើយទេ" />
                        </div>
                    </div>
                </div>

                <div v-else class="initial-state">
                    <div class="pulsating-icon"><CompassOutlined /></div>
                    <p>សូមជ្រើសរើសមហាវិទ្យាល័យដើម្បីមើលជំនាញសិក្សា</p>
                </div>
            </div>
        </div>
        <Footer />
    </Master>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Pub/Master.vue'
import Footer from '@/Layouts/Footer.vue'
import { 
    BankOutlined, 
    ReadOutlined, 
    CalendarOutlined, 
    SafetyCertificateOutlined,
    CompassOutlined 
} from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

const props = defineProps({
    faculties: Array
})

const selectedFaculty = ref(props.faculties?.[0] || null)

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.majors-page {
    background: #f8fafc;
    min-height: 100vh;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-bottom: 100px;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
}

/* Hero Section */
.hero-section {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    padding: 120px 0 160px;
    position: relative;
    overflow: hidden;
    text-align: center;
}

.hero-bg-accent {
    position: absolute;
    top: -100px;
    right: -100px;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(59, 130, 246, 0.2) 0%, transparent 70%);
    z-index: 0;
}

.hero-section .badge {
    display: inline-block;
    background: rgba(59, 130, 246, 0.1);
    color: #60a5fa;
    padding: 8px 20px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 24px;
    border: 1px solid rgba(59, 130, 246, 0.2);
}

.hero-section h1 {
    font-size: 48px;
    font-weight: 800;
    color: white;
    margin-bottom: 20px;
}

.hero-section p {
    color: #94a3b8;
    font-size: 18px;
    max-width: 700px;
    margin: 0 auto;
}

/* Faculty Nav */
.faculty-nav {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin-top: -40px;
    margin-bottom: 60px;
    flex-wrap: wrap;
    position: relative;
    z-index: 10;
}

.nav-item {
    background: white;
    padding: 16px 28px;
    border-radius: 20px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
    border: 1px solid transparent;
}

.nav-item:hover {
    transform: translateY(-5px);
    border-color: #3b82f6;
    color: #3b82f6;
}

.nav-item.active {
    background: #3b82f6;
    color: white;
    box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
}

/* Faculty Detail */
.faculty-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 40px;
}

.faculty-icon {
    width: 64px;
    height: 64px;
    background: #3b82f6;
    color: white;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}

.faculty-header h2 {
    font-size: 32px;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
}

.dept-section { margin-bottom: 60px; }

.dept-title {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 32px;
}

.dept-title .line {
    width: 4px;
    height: 24px;
    background: #e2e8f0;
    border-radius: 2px;
}

.dept-title h3 {
    font-size: 22px;
    font-weight: 700;
    color: #334155;
    margin: 0;
}

/* Major Card */
.major-card {
    background: white;
    border-radius: 24px;
    padding: 32px;
    height: 100%;
    position: relative;
    overflow: hidden;
    transition: all 0.4s ease;
    border: 1px solid #f1f5f9;
    display: flex;
    flex-direction: column;
}

.major-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.06);
    border-color: #3b82f6;
}

.card-glow {
    position: absolute;
    top: -50px;
    right: -50px;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle, rgba(59, 130, 246, 0.05) 0%, transparent 70%);
}

.major-icon {
    font-size: 32px;
    color: #3b82f6;
    margin-bottom: 24px;
}

.major-name {
    font-size: 20px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 12px;
    line-height: 1.4;
}

.major-meta {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    font-size: 13px;
    color: #64748b;
    font-weight: 500;
}

.major-meta span { display: flex; align-items: center; gap: 6px; }

.major-desc {
    font-size: 14px;
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 24px;
    flex: 1;
}

.learn-more {
    border-radius: 12px;
    height: 44px;
    font-weight: 600;
}

/* Initial State */
.initial-state {
    text-align: center;
    padding: 100px 0;
    color: #94a3b8;
}

.pulsating-icon {
    font-size: 64px;
    margin-bottom: 24px;
    animation: pulsate 2s infinite;
}

@keyframes pulsate {
    0% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 0.8; }
    100% { transform: scale(1); opacity: 0.5; }
}

.animate-fade-up { animation: fadeUp 0.8s ease-out; }
.animate-fade-in { animation: fadeIn 0.6s ease-out; }

@keyframes fadeUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.delay-100 { animation-delay: 0.1s; }

@media (max-width: 768px) {
    .content-limit { padding: 0 24px; }
    .hero-section h1 { font-size: 32px; }
    .nav-item { padding: 12px 20px; font-size: 14px; }
}
</style>
