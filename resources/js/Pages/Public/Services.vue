<template>
    <Head title="សេវាកម្មនិស្សិត | Student Services - National Meanchey University" />

    <Master>
        <div class="services-page">
            <!-- Hero -->
            <section class="services-hero">
                <div class="content-limit">
                    <div class="hero-text" data-aos="fade-up">
                        <span class="badge">Student Support Center</span>
                        <h1>សេវាកម្ម និងការគាំទ្រនិស្សិត</h1>
                        <p>យើងផ្តល់ជូននូវសេវាកម្មចម្រុះ ដើម្បីជួយសម្រួលដល់ការសិក្សា និងការរស់នៅរបស់និស្សិតក្នុងសាកលវិទ្យាល័យ។</p>
                    </div>
                </div>
            </section>

            <div class="main-content content-limit">
                <a-row :gutter="[32, 32]">
                    <a-col v-for="(service, index) in services" :key="index" :xs="24" :md="12" :lg="8">
                        <div class="service-glass-card" data-aos="zoom-in" :data-aos-delay="index * 100">
                            <div class="card-icon" :class="service.color">
                                <component :is="service.icon" />
                            </div>
                            <h3>{{ service.title }}</h3>
                            <p>{{ service.description }}</p>
                            <a-button type="link" class="more-btn">មើលលម្អិត <ArrowRightOutlined /></a-button>
                        </div>
                    </a-col>
                </a-row>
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
import { 
    ArrowRightOutlined,
    SafetyCertificateOutlined,
    FileSearchOutlined,
    GlobalOutlined,
    CalendarOutlined,
    TeamOutlined,
    ExperimentOutlined
} from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

const services = [
    {
        title: 'ការផ្តល់អាហារូបករណ៍ និងជំនួយ',
        description: 'កម្មវិធីអាហារូបករណ៍សម្រាប់និស្សិតដែលមកពីគ្រួសារខ្វះខាត និងនិស្សិតពូកែ។',
        icon: SafetyCertificateOutlined,
        color: 'blue'
    },
    {
        title: 'អនុស្សរណៈយោគយល់ (MoU)',
        description: 'កិច្ចសហប្រតិបត្តិការជាមួយស្ថាប័ននានា ដើម្បីផ្តល់ឱកាសចុះអនុវត្តការងារ។',
        icon: FileSearchOutlined,
        color: 'purple'
    },
    {
        title: 'ការផ្តល់ជូនសិក្សានៅបរទេស',
        description: 'ឱកាសផ្លាស់ប្តូរការសិក្សា និងអាហារូបករណ៍ទៅបណ្តាប្រទេសនានាក្នុងតំបន់ និងពិភពលោក។',
        icon: GlobalOutlined,
        color: 'green'
    },
    {
        title: 'ព្រឹត្តិការណ៍និស្សិត',
        description: 'កម្មវិធីសិក្ខាសាលា ការប្រកួតប្រជែង និងសកម្មភាពសង្គមផ្សេងៗ។',
        icon: CalendarOutlined,
        color: 'gold'
    },
    {
        title: 'ការប្រឹក្សាយោបល់អាជីព',
        description: 'ជួយតម្រង់ទិសនិស្សិតក្នុងការជ្រើសរើសការងារ និងការរៀបចំខ្លួនចូលទីផ្សារការងារ។',
        icon: TeamOutlined,
        color: 'cyan'
    },
    {
        title: 'មជ្ឈមណ្ឌលស្រាវជ្រាវ',
        description: 'គាំទ្រការបង្កើតថ្មី និងការស្រាវជ្រាវវិទ្យាសាស្ត្ររបស់និស្សិត និងបុគ្គលិក។',
        icon: ExperimentOutlined,
        color: 'red'
    }
]

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.services-page {
    background: #f8fafc;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-bottom: 120px;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
}

.services-hero {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    padding: 120px 0 160px;
    text-align: center;
    color: white;
}

.badge {
    background: rgba(59, 130, 246, 0.1);
    color: #60a5fa;
    padding: 8px 20px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 14px;
    border: 1px solid rgba(59, 130, 246, 0.2);
}

.services-hero h1 {
    font-size: 48px;
    font-weight: 800;
    color: white;
    margin: 24px 0;
}

.services-hero p {
    font-size: 18px;
    color: #94a3b8;
    max-width: 700px;
    margin: 0 auto;
}

.main-content {
    margin-top: -80px;
}

.service-glass-card {
    background: white;
    border-radius: 32px;
    padding: 40px;
    height: 100%;
    transition: all 0.4s ease;
    border: 1px solid #f1f5f9;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
}

.service-glass-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.06);
    border-color: #3b82f6;
}

.card-icon {
    width: 64px;
    height: 64px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    margin-bottom: 24px;
}

.card-icon.blue { background: #eff6ff; color: #3b82f6; }
.card-icon.purple { background: #f5f3ff; color: #8b5cf6; }
.card-icon.green { background: #f0fdf4; color: #22c55e; }
.card-icon.gold { background: #fffbeb; color: #f59e0b; }
.card-icon.cyan { background: #ecfeff; color: #0891b2; }
.card-icon.red { background: #fef2f2; color: #dc2626; }

.service-glass-card h3 {
    font-size: 22px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 16px;
}

.service-glass-card p {
    color: #64748b;
    line-height: 1.8;
    margin-bottom: 24px;
}

.more-btn {
    padding: 0;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
}

@media (max-width: 768px) {
    .content-limit { padding: 0 24px; }
    .services-hero h1 { font-size: 32px; }
}
</style>

