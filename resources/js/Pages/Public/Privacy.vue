<template>
 <Head>
        <title>គោលការណ៍ឯកជនភាព | Privacy Policy - National Meanchey University</title>
        
        <meta name="description" content="គោលការណ៍ឯកជនភាព និងការការពារទិន្នន័យផ្ទាល់ខ្លួនរបស់អ្នកប្រើប្រាស់នៅលើប្រព័ន្ធបច្ចេកវិទ្យារបស់សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)។" />
        
        <meta name="robots" content="noindex, follow" />
    </Head>
    

    <Master>
        <div class="min-h-screen bg-slate-50 dark:bg-antdark transition-colors duration-300">
            <!-- Hero Section -->
            <section class="bg-antdark dark:bg-antdark pt-32 pb-44 text-center px-6">
                <div class="max-w-4xl mx-auto">
                    <a-typography-title :level="1" class="!text-4xl md:!text-5xl !text-white !mb-6">
                        គោលការណ៍ឯកជនភាព
                    </a-typography-title>
                    <a-typography-paragraph class="text-lg md:text-xl text-slate-400 leading-relaxed">
                        ការការពារទិន្នន័យ និងឯកជនភាពរបស់អ្នក គឺជាអាទិភាពខ្ពស់បំផុតរបស់យើង។
                    </a-typography-paragraph>
                </div>
            </section>

            <!-- Main Content -->
            <div class="max-w-4xl mx-auto px-6 -mt-24 pb-24">
                <div class="bg-white dark:bg-antdark p-8 md:p-16 border dark:border-slate-800 shadow-2xl" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                    <div class="text-sm text-slate-400 mb-12 flex items-center gap-2">
                        <span class="w-2 h-2 bg-[#2d9bd9]" :style="{ borderRadius: token.borderRadius + 'px' }"></span>
                        <a-typography-text class="!text-sm !text-slate-400">កាលបរិច្ឆេទកែប្រែចុងក្រោយ៖ ខែកុម្ភៈ ២០២៦</a-typography-text>
                    </div>
                    
                    <div class="space-y-12">
                        <div class="policy-section">
                            <a-typography-title :level="2" class="!text-2xl dark:!text-white !mb-5 flex items-center gap-3">
                                <span class="text-[#2d9bd9]">១.</span> ការប្រមូលព័ត៌មាន
                            </a-typography-title>
                            <a-typography-paragraph class="text-lg leading-relaxed text-slate-600 dark:text-slate-400 mb-6">
                                យើងប្រមូលព័ត៌មានចាំបាច់មួយចំនួន ដើម្បីផ្តល់សេវាកម្មអប់រំ និងការចុះឈ្មោះសិក្សា រួមមាន៖
                            </a-typography-paragraph>
                            <ul class="space-y-4">
                                <li v-for="item in [
                                    'ព័ត៌មានផ្ទាល់ខ្លួន (ឈ្មោះ អ៊ីមែល លេខទូរស័ព្ទ)',
                                    'ព័ត៌មានសិក្សា និងសញ្ញាបត្រ',
                                    'ទិន្នន័យបច្ចេកទេស (អាសយដ្ឋាន IP, ប្រភេទកម្មវិធីរុករក)'
                                ]" :key="item" class="flex items-start gap-4 text-slate-600 dark:text-slate-400">
                                    <span class="w-2 h-2 bg-[#2d9bd9] mt-2.5 shrink-0" :style="{ borderRadius: token.borderRadius + 'px' }"></span>
                                    <a-typography-text class="!text-slate-600 dark:!text-slate-400">{{ item }}</a-typography-text>
                                </li>
                            </ul>
                        </div>

                        <div class="policy-section">
                            <a-typography-title :level="2" class="!text-2xl dark:!text-white !mb-5 flex items-center gap-3">
                                <span class="text-[#2d9bd9]">២.</span> គោលបំណងនៃការប្រើប្រាស់
                            </a-typography-title>
                            <a-typography-paragraph class="text-lg leading-relaxed text-slate-600 dark:text-slate-400 mb-6">
                                ទិន្នន័យដែលប្រមូលបាន ត្រូវបានប្រើប្រាស់សម្រាប់៖
                            </a-typography-paragraph>
                            <ul class="space-y-4">
                                <li v-for="item in [
                                    'ដំណើរការការចុះឈ្មោះសិក្សា និងការគ្រប់គ្រងនិស្សិត',
                                    'ការផ្ញើព័ត៌មានថ្មីៗ និងព្រឹត្តិការណ៍សាកលវិទ្យាល័យ',
                                    'ការកែលម្អសេវាកម្ម និងសុវត្ថិភាពប្រព័ន្ធ'
                                ]" :key="item" class="flex items-start gap-4 text-slate-600 dark:text-slate-400">
                                    <span class="w-2 h-2 bg-[#2d9bd9] mt-2.5 shrink-0" :style="{ borderRadius: token.borderRadius + 'px' }"></span>
                                    <a-typography-text class="!text-slate-600 dark:!text-slate-400">{{ item }}</a-typography-text>
                                </li>
                            </ul>
                        </div>

                        <div class="policy-section">
                            <a-typography-title :level="2" class="!text-2xl dark:!text-white !mb-5 flex items-center gap-3">
                                <span class="text-[#2d9bd9]">៣.</span> ការការពារទិន្នន័យ
                            </a-typography-title>
                            <a-typography-paragraph class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                យើងប្រើប្រាស់បច្ចេកវិទ្យាសុវត្ថិភាពទំនើបបំផុត ដើម្បីការពារទិន្នន័យរបស់អ្នកពីការចូលប្រើប្រាស់ដោយគ្មានការអនុញ្ញាត ការកែប្រែ ឬការបាត់បង់។ រាល់ការបញ្ជូនទិន្នន័យរសើប ត្រូវបានធ្វើឡើងតាមរយៈបណ្តាញសុវត្ថិភាព (SSL/TLS)។
                            </a-typography-paragraph>
                        </div>

                        <div class="policy-section">
                            <a-typography-title :level="2" class="!text-2xl dark:!text-white !mb-5 flex items-center gap-3">
                                <span class="text-[#2d9bd9]">៤.</span> សិទ្ធិរបស់អ្នក
                            </a-typography-title>
                            <a-typography-paragraph class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                អ្នកមានសិទ្ធិក្នុងការស្នើសុំពិនិត្យ កែតម្រូវ ឬលុបព័ត៌មានផ្ទាល់ខ្លួនរបស់អ្នកពីប្រព័ន្ធរបស់យើងគ្រប់ពេលវេលា ដោយគ្រាន់តែទាក់ទងមកកាន់ការិយាល័យបច្ចេកវិទ្យាព័ត៌មានរបស់យើង។
                            </a-typography-paragraph>
                        </div>

                        <div class="p-8 bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/5 mt-12" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                            <a-typography-title :level="3" class="!text-xl dark:!text-white !mb-3">មានសំណួរ?</a-typography-title>
                            <a-typography-paragraph class="text-slate-600 dark:text-slate-400">
                                ប្រសិនបើអ្នកមានចម្ងល់អំពីគោលការណ៍ឯកជនភាពនេះ សូមទាក់ទងមកអ៊ីមែល៖ 
                                <a-typography-text class="!text-[#2d9bd9] !ml-1">privacy@nmu.edu.kh</a-typography-text>
                            </a-typography-paragraph>
                        </div>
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
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

onMounted(() => {
})
</script>

<style scoped>
/* Scoped styles removed in favor of Tailwind utility classes */
</style>







