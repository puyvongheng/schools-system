<template>
    <Head title="គោលការណ៍ឯកជនភាព | Privacy Policy - National Meanchey University" />

    <Master>
        <div class="privacy-page">
            <section class="privacy-hero">
                <div class="content-limit">
                    <h1 data-aos="fade-up">គោលការណ៍ឯកជនភាព</h1>
                    <p data-aos="fade-up" data-aos-delay="100">ការការពារទិន្នន័យ និងឯកជនភាពរបស់អ្នក គឺជាអាទិភាពខ្ពស់បំផុតរបស់យើង។</p>
                </div>
            </section>

            <div class="main-content content-limit">
                <div class="policy-container shadow-2xl" data-aos="fade-up">
                    <div class="last-updated">កាលបរិច្ឆេទកែប្រែចុងក្រោយ៖ ខែកុម្ភៈ ២០២៦</div>
                    
                    <div class="policy-section">
                        <h2>១. ការប្រមូលព័ត៌មាន</h2>
                        <p>យើងប្រមូលព័ត៌មានចាំបាច់មួយចំនួន ដើម្បីផ្តល់សេវាកម្មអប់រំ និងការចុះឈ្មោះសិក្សា រួមមាន៖</p>
                        <ul>
                            <li>ព័ត៌មានផ្ទាល់ខ្លួន (ឈ្មោះ អ៊ីមែល លេខទូរស័ព្ទ)</li>
                            <li>ព័ត៌មានសិក្សា និងសញ្ញាបត្រ</li>
                            <li>ទិន្នន័យបច្ចេកទេស (អាសយដ្ឋាន IP, ប្រភេទកម្មវិធីរុករក)</li>
                        </ul>
                    </div>

                    <div class="policy-section">
                        <h2>២. គោលបំណងនៃការប្រើប្រាស់</h2>
                        <p>ទិន្នន័យដែលប្រមូលបាន ត្រូវបានប្រើប្រាស់សម្រាប់៖</p>
                        <ul>
                            <li>ដំណើរការការចុះឈ្មោះសិក្សា និងការគ្រប់គ្រងនិស្សិត</li>
                            <li>ការផ្ញើព័ត៌មានថ្មីៗ និងព្រឹត្តិការណ៍សាកលវិទ្យាល័យ</li>
                            <li>ការកែលម្អសេវាកម្ម និងសុវត្ថិភាពប្រព័ន្ធ</li>
                        </ul>
                    </div>

                    <div class="policy-section">
                        <h2>៣. ការការពារទិន្នន័យ</h2>
                        <p>យើងប្រើប្រាស់បច្ចេកវិទ្យាសុវត្ថិភាពទំនើបបំផុត ដើម្បីការពារទិន្នន័យរបស់អ្នកពីការចូលប្រើប្រាស់ដោយគ្មានការអនុញ្ញាត ការកែប្រែ ឬការបាត់បង់។ រាល់ការបញ្ជូនទិន្នន័យរសើប ត្រូវបានធ្វើឡើងតាមរយៈបណ្តាញសុវត្ថិភាព (SSL/TLS)។</p>
                    </div>

                    <div class="policy-section">
                        <h2>៤. សិទ្ធិរបស់អ្នក</h2>
                        <p>អ្នកមានសិទ្ធិក្នុងការស្នើសុំពិនិត្យ កែតម្រូវ ឬលុបព័ត៌មានផ្ទាល់ខ្លួនរបស់អ្នកពីប្រព័ន្ធរបស់យើងគ្រប់ពេលវេលា ដោយគ្រាន់តែទាក់ទងមកកាន់ការិយាល័យបច្ចេកវិទ្យាព័ត៌មានរបស់យើង។</p>
                    </div>

                    <div class="contact-box">
                        <h3>មានសំណួរ?</h3>
                        <p>ប្រសិនបើអ្នកមានចម្ងល់អំពីគោលការណ៍ឯកជនភាពនេះ សូមទាក់ទងមកអ៊ីមែល៖ <strong>privacy@nmu.edu.kh</strong></p>
                    </div>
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
import AOS from 'aos'
import 'aos/dist/aos.css'

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.privacy-page {
    background: #f8fafc;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-bottom: 120px;
}

.content-limit {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 40px;
}

.privacy-hero {
    background: #1e293b;
    padding: 100px 0 140px;
    text-align: center;
    color: white;
}

.privacy-hero h1 { font-size: 42px; font-weight: 800; color: white; margin-bottom: 16px; }
.privacy-hero p { font-size: 18px; color: #94a3b8; }

.main-content { margin-top: -80px; }

.policy-container {
    background: white;
    padding: 64px;
    border-radius: 32px;
    border: 1px solid #f1f5f9;
}

.last-updated {
    font-size: 14px;
    color: #94a3b8;
    margin-bottom: 48px;
    font-weight: 600;
}

.policy-section { margin-bottom: 48px; }

.policy-section h2 {
    font-size: 24px;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 20px;
}

.policy-section p {
    font-size: 17px;
    line-height: 1.8;
    color: #475569;
    margin-bottom: 16px;
}

.policy-section ul {
    list-style: none;
    padding: 0;
}

.policy-section li {
    padding-left: 24px;
    position: relative;
    margin-bottom: 12px;
    color: #475569;
    font-size: 16px;
}

.policy-section li::before {
    content: '';
    position: absolute;
    left: 0;
    top: 10px;
    width: 6px;
    height: 6px;
    background: #3b82f6;
    border-radius: 50%;
}

.contact-box {
    background: #f8fafc;
    padding: 32px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
}

.contact-box h3 { font-size: 20px; font-weight: 700; margin-bottom: 12px; }

@media (max-width: 768px) {
    .policy-container { padding: 32px; }
    .content-limit { padding: 0 24px; }
}
</style>

