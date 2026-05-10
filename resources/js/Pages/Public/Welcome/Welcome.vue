<template>
    <Head>
        <title>សាកលវិទ្យាល័យជាតិមានជ័យ | National Meanchey University</title>
        <meta name="description" content="សាកលវិទ្យាល័យជាតិមានជ័យ (NMU) គឺជាគ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ។ កសាងអនាគតរបស់អ្នកជាមួយយើង។" />
        <meta name="keywords" content="NMU, សាកលវិទ្យាល័យជាតិមានជ័យ, National Meanchey University, Banteay Meanchey, University Cambodia" />
    </Head>

    <Master>
        <div class="relative overflow-hidden font-['Kantumruy_Pro'] bg-white dark:bg-antdark transition-colors duration-300">
            
            <!-- Dynamic Background Orbs -->
            <div class="absolute top-[-100px] -right-24 w-[500px] h-[500px] rounded-full bg-[#2d9bd9]/10 blur-[100px] pointer-events-none z-0"></div>
            <div class="absolute bottom-[20%] -left-24 w-[400px] h-[400px] rounded-full bg-[#253982]/10 blur-[100px] pointer-events-none z-0"></div>

      
                            <HeroCarousel :slideshows="slideshows" />


            <!-- Features Section -->
            <section class="relative z-10">
                <FeaturesSection />
            </section>

            <!-- News & Updates Section -->
            <section class="relative z-10">
                <NewsSection :posts="posts" />
            </section>

            <!-- Content spacing -->
            <div class="py-12"></div>

            <!-- Standard Footer -->
            <Footer />
        </div>
    </Master>
</template>

<script setup>
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import HeroCarousel from './HeroCarousel.vue'
import FeaturesSection from './FeaturesSection.vue'
import NewsSection from './NewsSection.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { UserOutlined } from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()

defineProps({
    posts: {
        type: Array,
        default: () => []
    },
    slideshows: {
        type: Array,
        default: () => []
    }
})
</script>

<style scoped>
/* Scoped styles migrated to Tailwind */
</style>







