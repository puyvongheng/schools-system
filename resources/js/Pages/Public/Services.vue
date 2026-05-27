<template>

    <Head>
        <title>សេវាកម្មនិស្សិត | Student Services - National Meanchey University</title>

        <meta name="description" content="ស្វែងយល់ពីសេវាកម្មគាំទ្រនិស្សិតនៅសាកលវិទ្យាល័យជាតិមានជ័យ (NMU) រួមមាន៖ អាហារូបករណ៍ កន្លែងស្នាក់នៅ ការប្រឹក្សាយោបល់ការងារ បណ្ណាល័យ និងសកម្មភាពនិស្សិត។" />

        <meta name="keywords" content="NMU Student Services, សេវាកម្មនិស្សិត NMU, អាហារូបករណ៍ជាតិមានជ័យ, អន្តេវាសិកដ្ឋាន NMU, គាំទ្រនិស្សិត, ឱកាសការងារនិស្សិត, សាកលវិទ្យាល័យជាតិមានជ័យ សេវាកម្ម, National Meanchey University Services, Scholarships NMU" />

        <meta property="og:type" content="website" />
        <meta property="og:title" content="សេវាកម្មនិស្សិត | Student Services - National Meanchey University" />
        <meta property="og:description" content="ស្វែងយល់ពីសេវាកម្មគាំទ្រនិស្សិត អាហារូបករណ៍ កន្លែងស្នាក់នៅ និងឱកាសការងារនៅសាកលវិទ្យាល័យជាតិមានជ័យ។" />
        <meta property="og:url" content="https://nmu.edu.kh/services" /> <meta property="og:image" content="https://nmu.edu.kh/images/services-preview.jpg" /> </Head>



    
    

    <Master>
        <div class="min-h-screen bg-slate-50 dark:bg-antdark transition-colors duration-300 pb-24">
            <!-- Hero -->
            <section class=" pt-32 pb-44 text-center px-6 overflow-hidden relative">
             
      
                    <a-typography-title :level="1" class="!text-4xl md:!text-6xl  !mb-8">
                        សេវាកម្ម និងការគាំទ្រនិស្សិត
                    </a-typography-title>
                    <a-typography-paragraph class="text-lg md:text-xl text-slate-400 max-w-2xl mx-auto leading-relaxed">
                        យើងផ្តល់ជូននូវសេវាកម្មចម្រុះ ដើម្បីជួយសម្រួលដល់ការសិក្សា និងការរស់នៅរបស់និស្សិតក្នុងសាកលវិទ្យាល័យ។
                    </a-typography-paragraph>
            </section>

            <div class="max-w-7xl mx-auto px-6 -mt-24 relative z-20">
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <div v-for="(service, index) in services" :key="index" 
                        class="group bg-white dark:bg-antdark p-10 border dark:border-slate-800 shadow-xl transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:border-[#2d9bd9] dark:hover:border-[#2d9bd9] flex flex-col h-full"
                        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                        
                        <div class="w-16 h-16 flex items-center justify-center text-3xl mb-8 transition-transform group-hover:scale-110 group-hover:-rotate-6"
                            :class="service.colorClasses" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                            <component :is="service.icon" />
                        </div>
                        
                        <a-typography-title :level="3" class="!text-2xl !text-slate-900 dark:!text-white !mb-4 group-hover:!text-primary transition-colors">
                            {{ service.title }}
                        </a-typography-title>
                        
                        <a-typography-paragraph class="text-slate-600 dark:text-slate-400 leading-relaxed mb-8 flex-grow">
                            {{ service.description }}
                        </a-typography-paragraph>
                        
                        <Btn 
                            type="link"
                            shape="round"
                            :iconName="ArrowRightOutlined"
                            text="មើលលម្អិត"
                            class="!p-0 !h-auto !flex !items-center !gap-2 !text-[#2d9bd9] !text-xs transition-all group-hover:gap-4"
                        />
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
import { 
    ArrowRightOutlined,
    SafetyCertificateOutlined,
    FileSearchOutlined,
    GlobalOutlined,
    CalendarOutlined,
    TeamOutlined,
    ExperimentOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const services = [
    {
        title: 'ការផ្តល់អាហារូបករណ៍ និងជំនួយ',
        description: 'កម្មវិធីអាហារូបករណ៍សម្រាប់និស្សិតដែលមកពីគ្រួសារខ្វះខាត និងនិស្សិតពូកែ។',
        icon: SafetyCertificateOutlined,
        colorClasses: 'bg-blue-50 text-[#2d9bd9] dark:bg-blue-900/20 dark:text-[#2d9bd9]'
    },
    {
        title: 'អនុស្សរណៈយោគយល់ (MoU)',
        description: 'កិច្ចសហប្រតិបត្តិការជាមួយស្ថាប័ននានា ដើម្បីផ្តល់ឱកាសចុះអនុវត្តការងារ។',
        icon: FileSearchOutlined,
        colorClasses: 'bg-purple-50 text-[#253982] dark:bg-purple-900/20 dark:text-[#253982]'
    },
    {
        title: 'ការផ្តល់ជូនសិក្សានៅបរទេស',
        description: 'ឱកាសផ្លាស់ប្តូរការសិក្សា និងអាហារូបករណ៍ទៅបណ្តាប្រទេសនានាក្នុងតំបន់ និងពិភពលោក។',
        icon: GlobalOutlined,
        colorClasses: 'bg-emerald-50 text-[#519B06] dark:bg-emerald-900/20 dark:text-[#519B06]'
    },
    {
        title: 'ព្រឹត្តិការណ៍និស្សិត',
        description: 'កម្មវិធីសិក្ខាសាលា ការប្រកួតប្រជែង និងសកម្មភាពសង្គមផ្សេងៗ។',
        icon: CalendarOutlined,
        colorClasses: 'bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-[#F3CC57]'
    },
    {
        title: 'ការប្រឹក្សាយោបល់អាជីព',
        description: 'ជួយតម្រង់ទិសនិស្សិតក្នុងការជ្រើសរើសការងារ និងការរៀបចំខ្លួនចូលទីផ្សារការងារ។',
        icon: TeamOutlined,
        colorClasses: 'bg-cyan-50 text-cyan-600 dark:bg-cyan-900/20 dark:text-cyan-400'
    },
    {
        title: 'មជ្ឈមណ្ឌលស្រាវជ្រាវ',
        description: 'គាំទ្រការបង្កើតថ្មី និងការស្រាវជ្រាវវិទ្យាសាស្ត្ររបស់និស្សិត និងបុគ្គលិក។',
        icon: ExperimentOutlined,
        colorClasses: 'bg-rose-50 text-rose-600 dark:bg-rose-900/20 dark:text-rose-400'
    }
]

onMounted(() => {
})
</script>

<style scoped>
/* Custom overrides if needed */
</style>







