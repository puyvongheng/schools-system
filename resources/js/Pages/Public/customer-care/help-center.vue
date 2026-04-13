<template>
    <div class="container py-5">
        <!-- LANGUAGE SWITCHER -->
        <div class="text-end mb-3">
            <button class="btn btn-outline-primary btn-sm me-2" @click="lang = 'en'">EN</button>
            <button class="btn btn-outline-primary btn-sm" @click="lang = 'kh'">KH</button>
        </div>
        <!-- Title Section -->
        <div class="text-center mb-5">
            <h1 class="fw-bold">{{ t.title }}</h1>
            <p class="text-secondary fs-5">{{ t.subtitle }}</p>
        </div>
        <!-- Accordion -->
        <div class="accordion modern-accordion" id="helpAccordion">
            <div v-for="(item, index) in t.faq" :key="index" class="accordion-item mb-4 shadow-sm border-0 rounded-4">
                <h2 class="accordion-header">
                    <button class="accordion-button fw-semibold rounded-4 collapsed" type="button"
                        data-bs-toggle="collapse" :data-bs-target="'#q' + index">
                        {{ item.q }}
                    </button>
                </h2>
                <div :id="'q' + index" class="accordion-collapse collapse">
                    <div class="accordion-body fs-5 text-secondary">
                        {{ item.a }}
                    </div>
                </div>
            </div>

        </div>

    </div>
</template>
<script setup>
    import { ref, computed } from "vue";

    const lang = ref("en"); // active language

    // New dictionary design (EN + KH inside each item)
    const dict = {

        title: {
            en: "Help Center",
            kh: "មជ្ឈមណ្ឌលជំនួយ"
        },

        subtitle: {
            en: "Find answers to common questions",
            kh: "ស្វែងរកចម្លើយសម្រាប់សំណួរដែលគេសួរញឹកញាប់"
        },

        faq: [
            {
                qe: "How do I track my order?",
                qk: "តើខ្ញុំអាចតាមដានការបញ្ជាទិញបានដូចម្តេច?",
                ae: "You can track your order in the 'My Orders' section of your account dashboard.",
                ak: "អ្នកអាចតាមដានការបញ្ជាទិញនៅក្នុងផ្នែក 'ការបញ្ជាទិញរបស់ខ្ញុំ' ក្នុងគណនីរបស់អ្នក។"
            },
            {
                qe: "How do I return a product?",
                qk: "តើខ្ញុំអាចត្រឡប់ទំនិញបានដូចម្តេច?",
                ae: "Visit the 'Returns' page and follow the instructions to submit a return request.",
                ak: "ចូលទៅកាន់ទំព័រ 'ការត្រឡប់ទំនិញ' ហើយអនុវត្តតាមជំហានដើម្បីដាក់ស្នើការត្រឡប់។"
            },
            {
                qe: "What payment methods are accepted?",
                qk: "តើមានវិធីបង់ប្រាក់អ្វីខ្លះ?",
                ae: "We accept Visa, MasterCard, JCB, COD, PayPal, and more.",
                ak: "យើងទទួល Visa, MasterCard, JCB, COD, PayPal និងផ្សេងៗទៀត។"
            },
            {
                qe: "How do I contact customer support?",
                qk: "ធ្វើដូចម្តេចដើម្បីទាក់ទងមជ្ឈមណ្ឌលបម្រើអតិថិជន?",
                ae: "You can contact us through the Contact Us page or email our support team.",
                ak: "អ្នកអាចទាក់ទងយើងតាមទំព័រ Contact Us ឬអ៊ីមែលជូនក្រុមគាំទ្រ។"
            },

            {
                qe: "Why is my order delayed?",
                qk: "ហេតុអ្វីបានជាការបញ្ជាទិញខ្ញុំយឺត?",
                ae: "Delays may occur due to shipping issues or public holidays.",
                ak: "ការយឺតអាចបណ្តាលមកពីការដឹកជញ្ជូន ឬថ្ងៃឈប់សម្រាក។"
            }
            
        ]
    };

    // Computed dictionary
    const t = computed(() => ({
        title: dict.title[lang.value],
        subtitle: dict.subtitle[lang.value],
        faq: dict.faq.map((item) => ({
            q: lang.value === "en" ? item.qe : item.qk,
            a: lang.value === "en" ? item.ae : item.ak
        }))
    }));
</script>
