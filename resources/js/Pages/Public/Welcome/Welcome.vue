<template>
    <Head>
        <!-- 1. ស្នូលសំខាន់សម្រាប់ Google Search (រក្សាកូដហ្ស៊ីនរបស់បង) -->
        <title>សាកលវិទ្យាល័យជាតិមានជ័យ | National Meanchey University</title>
        <meta name="description" content="NMU សាកលវិទ្យាល័យជាតិមានជ័យ គឺជាគ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ។ កសាងអនាគតរបស់អ្នកជាមួយយើង។" />
        <meta name="keywords" content="NMU, សាកលវិទ្យាល័យជាតិមានជ័យ, National Meanchey University, Banteay Meanchey, University Cambodia, រៀននៅបន្ទាយមានជ័យ, មហាវិទ្យាល័យជាតិមានជ័យ, អាហារូបករណ៍ NMU" />
        <link rel="canonical" href="https://nmu.edu.kh" /> <!-- Link ផ្លូវការនៃទំព័រដើម -->

        <!-- 2. សម្រាប់ Facebook & Telegram (Open Graph) -->
        <meta property="og:type" content="website" />
        <meta property="og:site_name" content="National Meanchey University" />
        <meta property="og:title" content="សាកលវិទ្យាល័យជាតិមានជ័យ | National Meanchey University" />
        <meta property="og:description" content="គ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ។ កសាងអនាគតរបស់អ្នកជាមួយយើង។" />
        <meta property="og:url" content="https://nmu.edu.kh" />
        <meta property="og:image" content="https://nmu.edu.kh/images/homepage-share-preview.jpg" /> <!-- រូបថតវីរៈជន ឬទិដ្ឋភាពសាលាដ៏ស្អាត -->
        <meta property="og:locale" content="km_KH" />

        <!-- 3. សម្រាប់ Twitter / X -->
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" content="សាកលវិទ្យាល័យជាតិមានជ័យ | National Meanchey University" />
        <meta name="twitter:description" content="គ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ។ កសាងអនាគតរបស់អ្នកជាមួយយើង។" />
        <meta name="twitter:image" content="https://nmu.edu.kh/images/homepage-share-preview.jpg" />

        <!-- 4. គ្រោងឆ្អឹងទិន្នន័យ (Structured Data / Schema) សម្រាប់បញ្ជាក់អត្តសញ្ញាណសាលាជាមួយ Google -->
        <component is="script" type="application/ld+json">
        {
          "@context": "https://schema.org",
          "@type": "EducationalOrganization",
          "name": "សាកលវិទ្យាល័យជាតិមានជ័យ",
          "alternateName": "National Meanchey University",
          "url": "https://nmu.edu.kh",
          "logo": "https://nmu.edu.kh/images/logo.png",
          "sameAs": [
            "https://www.facebook.com/nmu.edu.kh" <!-- ដាក់ Link Facebook ផ្លូវការរបស់សាលា -->
          ],
          "address": {
            "@type": "PostalAddress",
            "addressLocality": "ក្រុងសិរីសោភ័ណ",
            "addressRegion": "ខេត្តបន្ទាយមានជ័យ",
            "addressCountry": "KH"
          }
        }
        </component>
    </Head>

    <Master>
        <div class="relative overflow-hidden bg-white dark:bg-antdark transition-colors duration-300">
            <!-- Dynamic Background Orbs -->
            <div class="absolute top-[-100px] -right-24 w-[500px] h-[500px] rounded-full bg-[#2d9bd9]/10 blur-[100px] pointer-events-none z-0"></div>
            <div class="absolute bottom-[20%] -left-24 w-[400px] h-[400px] rounded-full bg-[#253982]/10 blur-[100px] pointer-events-none z-0"></div>

            <!-- Async: Slideshow loads after shell renders -->
            <Deferred data="slideshows">
                <template #fallback>
                    <div class="animate-pulse bg-gray-200 dark:bg-gray-700 h-64 w-full flex items-center justify-center text-gray-400">
                        កំពុងផ្ទុកស្លាយ...
                    </div>
                </template>
                <HeroCarousel :slideshows="slideshows" />
            </Deferred>

            <!-- <section class="relative z-10">
                <FeaturesSection />
            </section> -->

            <!-- Async: Posts load after shell renders -->
            <section class="relative z-10">
                <Deferred data="posts">
                    <template #fallback>
                        <div class="text-center py-12 text-gray-400">
                            កំពុងផ្ទុកព័ត៌មាន...
                        </div>
                    </template>
                    <NewsSection :posts="posts" />
                </Deferred>
            </section>

            <div class="py-12"></div>
            <Footer />
        </div>
    </Master>
</template>

<script setup>
import { Head, Deferred } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import HeroCarousel from './HeroCarousel.vue'
import FeaturesSection from './FeaturesSection.vue'
import NewsSection from './NewsSection.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    // Deferred props start as null — must NOT use default: () => []
    posts: { default: null },
    slideshows: { default: null },
})
</script>








