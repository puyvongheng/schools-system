<template>
    <Head title="ទាក់ទងមកយើង | Contact Us - National Meanchey University" />

    <Master>
        <div class="contact-page">
            <!-- Header -->
            <section class="contact-header">
                <div class="content-limit">
                    <div class="header-inner" data-aos="fade-down">
                        <span class="pre-title">Get In Touch</span>
                        <h1>ទាក់ទងមកយើង</h1>
                        <p>យើងរីករាយនឹងឆ្លើយរាល់សំណួររបស់អ្នក។ សូមទាក់ទងមកយើងតាមរយៈព័ត៌មានខាងក្រោម។</p>
                    </div>
                </div>
            </section>

            <div class="main-content content-limit">
                <a-row :gutter="[48, 48]">
                    <!-- Contact Information Cards -->
                    <a-col :xs="24" :lg="10">
                        <div class="contact-info-stack">
                            <div class="info-card" data-aos="fade-right">
                                <div class="icon-box blue"><PhoneOutlined /></div>
                                <div class="info-text">
                                    <h3>លេខទូរស័ព្ទ</h3>
                                    <p>+៨៥៥ ៥៤ ៩៦៧ ១៦៨</p>
                                    <p>+៨៥៥ ១២ ៣៤៥ ៦៧៨</p>
                                </div>
                            </div>

                            <div class="info-card" data-aos="fade-right" data-aos-delay="100">
                                <div class="icon-box purple"><MailOutlined /></div>
                                <div class="info-text">
                                    <h3>អ៊ីមែល</h3>
                                    <p>info@nmu.edu.kh</p>
                                    <p>academic@nmu.edu.kh</p>
                                </div>
                            </div>

                            <div class="info-card" data-aos="fade-right" data-aos-delay="200">
                                <div class="icon-box gold"><EnvironmentOutlined /></div>
                                <div class="info-text">
                                    <h3>ទីតាំង</h3>
                                    <p>ផ្លូវជាតិលេខ៥ ភូមិអូរបីជាន់ សង្កាត់អូរបីជាន់ ក្រុងសិរីសោភ័ណ ខេត្តបន្ទាយមានជ័យ</p>
                                </div>
                            </div>

                            <div class="social-links" data-aos="fade-up">
                                <h3>តាមដានយើងតាមបណ្តាញសង្គម</h3>
                                <div class="social-icons">
                                    <a href="#" class="s-icon facebook"><FacebookFilled /></a>
                                    <a href="#" class="s-icon telegram"><SendOutlined /></a>
                                    <a href="#" class="s-icon youtube"><YoutubeFilled /></a>
                                </div>
                            </div>
                        </div>
                    </a-col>

                    <!-- Contact Form -->
                    <a-col :xs="24" :lg="14">
                        <div class="contact-form-glass shadow-2xl" data-aos="fade-left">
                            <h2 class="form-title">ផ្ញើសារមកយើង</h2>
                            <p class="form-subtitle">បំពេញទម្រង់ខាងក្រោម ដើម្បីផ្ញើសារសាកសួរព័ត៌មាន។</p>

                            <a-form layout="vertical">
                                <a-row :gutter="16">
                                    <a-col :xs="24" :sm="12">
                                        <a-form-item label="នាមត្រកូល និងនាមខ្លួន">
                                            <a-input placeholder="ឧទាហរណ៍៖ សុខ សាន្ត" size="large" />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12">
                                        <a-form-item label="លេខទូរស័ព្ទ">
                                            <a-input placeholder="០១២ ៣៤៥ ៦៧៨" size="large" />
                                        </a-form-item>
                                    </a-col>
                                </a-row>

                                <a-form-item label="អ៊ីមែល (ប្រសិនបើមាន)">
                                    <a-input placeholder="example@mail.com" size="large" />
                                </a-form-item>

                                <a-form-item label="ប្រធានបទ">
                                    <a-select placeholder="ជ្រើសរើសប្រធានបទ" size="large">
                                        <a-select-option value="info">សាកសួរព័ត៌មានទូទៅ</a-select-option>
                                        <a-select-option value="register">ការចុះឈ្មោះសិក្សា</a-select-option>
                                        <a-select-option value="tech">បញ្ហាបច្ចេកទេស</a-select-option>
                                    </a-select>
                                </a-form-item>

                                <a-form-item label="សាររបស់អ្នក">
                                    <a-textarea :rows="5" placeholder="សរសេរសាររបស់អ្នកនៅទីនេះ..." />
                                </a-form-item>

                                <a-button type="primary" size="large" block class="submit-btn" shape="round">
                                    ផ្ញើសារឥឡូវនេះ
                                </a-button>
                            </a-form>
                        </div>
                    </a-col>
                </a-row>
            </div>

            <!-- Map Section -->
            <section class="map-section" data-aos="zoom-in">
                <div class="content-limit">
                    <div class="map-container shadow-xl">
                        <!-- Placeholder for real map -->
                        <div class="map-placeholder">
                            <EnvironmentFilled style="font-size: 64px; color: #ef4444; margin-bottom: 20px" />
                            <h3>Map Visualization</h3>
                            <p>National Meanchey University, Serei Saophoan, Banteay Meanchey</p>
                        </div>
                    </div>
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
    PhoneOutlined, 
    MailOutlined, 
    EnvironmentOutlined,
    FacebookFilled,
    SendOutlined,
    YoutubeFilled,
    EnvironmentFilled
} from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.contact-page {
    background: #f8fafc;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-bottom: 120px;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
}

/* Header */
.contact-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    padding: 120px 0 160px;
    text-align: center;
    color: white;
}

.pre-title {
    font-size: 14px;
    font-weight: 700;
    color: #3b82f6;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 16px;
    display: block;
}

.contact-header h1 {
    font-size: 48px;
    font-weight: 800;
    margin-bottom: 20px;
}

.contact-header p {
    font-size: 18px;
    color: #94a3b8;
    max-width: 600px;
    margin: 0 auto;
}

/* Main Content */
.main-content {
    margin-top: -80px;
    position: relative;
    z-index: 10;
}

.contact-info-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.info-card {
    background: white;
    padding: 32px;
    border-radius: 24px;
    display: flex;
    gap: 24px;
    align-items: flex-start;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
    transition: all 0.3s ease;
}

.info-card:hover {
    transform: translateX(10px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.05);
}

.icon-box {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    flex-shrink: 0;
}

.icon-box.blue { background: #eff6ff; color: #3b82f6; }
.icon-box.purple { background: #f5f3ff; color: #8b5cf6; }
.icon-box.gold { background: #fffbeb; color: #f59e0b; }

.info-text h3 {
    font-size: 18px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
}

.info-text p {
    margin: 0;
    color: #64748b;
    line-height: 1.6;
}

.social-links { margin-top: 40px; }
.social-links h3 { font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 20px; }

.social-icons { display: flex; gap: 16px; }
.s-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: white;
    transition: all 0.3s ease;
}

.s-icon:hover { transform: translateY(-5px); filter: brightness(1.1); }
.s-icon.facebook { background: #1877f2; }
.s-icon.telegram { background: #0088cc; }
.s-icon.youtube { background: #ff0000; }

/* Contact Form */
.contact-form-glass {
    background: white;
    padding: 60px;
    border-radius: 32px;
    border: 1px solid #f1f5f9;
}

.form-title {
    font-size: 32px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 12px;
}

.form-subtitle {
    color: #64748b;
    margin-bottom: 40px;
}

.submit-btn {
    height: 56px;
    font-weight: 700;
    margin-top: 20px;
}

/* Map Section */
.map-section { padding: 100px 0; }
.map-container {
    height: 450px;
    background: #e2e8f0;
    border-radius: 32px;
    overflow: hidden;
}

.map-placeholder {
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    color: #94a3b8;
}

@media (max-width: 768px) {
    .content-limit { padding: 0 24px; }
    .contact-header h1 { font-size: 36px; }
    .contact-form-glass { padding: 32px; }
    .main-content { margin-top: -60px; }
}
</style>
