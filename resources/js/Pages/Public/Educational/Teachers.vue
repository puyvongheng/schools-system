<template>
    <Head title="គណៈអភិបាល និងបុគ្គលិកសិក្សា | Academic Leadership & Faculty" />

    <Master>
        <div class="teachers-page">
            <!-- Header -->
            <div class="header-section">
                <div class="content-limit">
                    <div class="pre-title">Academic Leadership</div>
                    <h1>គណៈអភិបាល និងបុគ្គលិកសិក្សា</h1>
                    <p>ធនធានមនុស្សដែលមានសមត្ថភាព និងបទពិសោធន៍ខ្ពស់ គឺជាគ្រឹះនៃភាពជោគជ័យរបស់សាកលវិទ្យាល័យ។</p>
                </div>
                <div class="header-bg-blob"></div>
            </div>

            <div class="main-content content-limit">
                <!-- Hierarchical Sections -->
                <div v-for="(group, position) in groupedTeachers" :key="position" class="position-group">
                    <div class="group-header" data-aos="fade-right">
                        <div class="position-badge">{{ formatPosition(position) }}</div>
                        <div class="line"></div>
                    </div>

                    <div class="teachers-grid">
                        <div 
                            v-for="(teacher, index) in group" 
                            :key="teacher.id" 
                            class="teacher-card-wrapper"
                            data-aos="fade-up"
                            :data-aos-delay="index * 100"
                        >
                            <div class="teacher-card" :class="position">
                                <div class="card-inner">
                                    <div class="avatar-container">
                                        <div class="avatar-glow"></div>
                                        <img 
                                            v-if="teacher.user_information?.avatar" 
                                            :src="'/storage/' + teacher.user_information.avatar" 
                                            class="avatar-img" 
                                        />
                                        <div v-else class="avatar-placeholder">
                                            <UserOutlined />
                                        </div>
                                    </div>
                                    
                                    <div class="teacher-info">
                                        <h3 class="name">
                                            {{ teacher.user_information?.last_name || '' }} {{ teacher.user_information?.first_name || '' }}
                                        </h3>
                                        <div class="position-label">{{ formatPosition(position) }}</div>
                                        
                                        <div class="subjects-list" v-if="teacher.subjects?.length">
                                            <span v-for="sub in teacher.subjects.slice(0, 3)" :key="sub.id" class="subject-tag">
                                                {{ sub.name }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="card-footer">
                                        <a-button type="link" class="profile-link">មើលប្រវត្តិរូប</a-button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="Object.keys(groupedTeachers).length === 0" class="empty-state">
                    <a-empty description="មិនទាន់មានទិន្នន័យបុគ្គលិកសិក្សានៅឡើយទេ" />
                </div>
            </div>
        </div>
        <Footer />
    </Master>
</template>

<script setup>
import { onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import { UserOutlined } from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

const props = defineProps({
    groupedTeachers: Object
})

const formatPosition = (pos) => {
    const map = {
        'principal': 'សាកលវិទ្យាធិការ (Principal)',
        'vice_principal': 'សាកលវិទ្យាធិការរង (Vice Principal)',
        'head_of_department': 'ប្រធានដេប៉ាតឺម៉ង់ (Head of Department)',
        'teacher': 'សាស្ត្រាចារ្យ (Faculty Member)'
    }
    return map[pos] || pos
}

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.teachers-page {
    background: #fdfdfd;
    min-height: 100vh;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-bottom: 120px;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
}

/* Header */
.header-section {
    background: #ffffff;
    padding: 80px 0 60px;
    text-align: center;
    position: relative;
    border-bottom: 1px solid #f1f5f9;
}

.header-bg-blob {
    position: absolute;
    top: -50px;
    left: 50%;
    transform: translateX(-50%);
    width: 600px;
    height: 300px;
    background: radial-gradient(circle, rgba(59, 130, 246, 0.05) 0%, transparent 70%);
    z-index: 0;
}

.pre-title {
    font-size: 14px;
    font-weight: 700;
    color: #3b82f6;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.header-section h1 {
    font-size: 42px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 16px;
}

.header-section p {
    color: #64748b;
    font-size: 18px;
    max-width: 800px;
    margin: 0 auto;
}

/* Hierarchy Structure */
.position-group { margin-top: 80px; }

.group-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 48px;
}

.position-badge {
    background: #1e293b;
    color: white;
    padding: 10px 24px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 16px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.group-header .line {
    flex: 1;
    height: 1px;
    background: linear-gradient(to right, #e2e8f0, transparent);
}

/* Teacher Grid */
.teachers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 32px;
}

.teacher-card {
    background: white;
    border-radius: 32px;
    padding: 32px;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid #f1f5f9;
    position: relative;
    overflow: hidden;
    text-align: center;
}

.teacher-card:hover {
    transform: translateY(-12px);
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.08);
    border-color: #3b82f6;
}

/* Position Colors Variations */
.teacher-card.principal { background: linear-gradient(135deg, #ffffff, #f0f9ff); border-color: #bae6fd; }
.teacher-card.vice_principal { background: linear-gradient(135deg, #ffffff, #f5f3ff); border-color: #ddd6fe; }

.avatar-container {
    width: 140px;
    height: 140px;
    margin: 0 auto 24px;
    position: relative;
    border-radius: 50%;
    padding: 8px;
    background: white;
}

.avatar-glow {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    opacity: 0.1;
    filter: blur(8px);
}

.avatar-img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    position: relative;
    z-index: 1;
    border: 3px solid white;
}

.avatar-placeholder {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    color: #cbd5e1;
}

.name {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 8px;
}

.position-label {
    font-size: 13px;
    font-weight: 700;
    color: #3b82f6;
    text-transform: uppercase;
    margin-bottom: 20px;
    letter-spacing: 1px;
}

.subjects-list {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 24px;
}

.subject-tag {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    background: #f8fafc;
    padding: 4px 12px;
    border-radius: 8px;
    border: 1px solid #f1f5f9;
}

.card-footer {
    border-top: 1px solid #f1f5f9;
    padding-top: 20px;
}

.profile-link {
    font-weight: 700;
    color: #475569;
}

.teacher-card:hover .profile-link { color: #3b82f6; }

@media (max-width: 768px) {
    .content-limit { padding: 0 24px; }
    .header-section h1 { font-size: 28px; }
    .teachers-grid { grid-template-columns: 1fr; }
}
</style>

