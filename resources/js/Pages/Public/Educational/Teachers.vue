<template>
    <Head title="គណៈអភិបាល និងបុគ្គលិកសិក្សា | Academic Leadership & Faculty" />

    <Master>
        <div class="min-h-screen bg-slate-50 dark:bg-antdark font-['Kantumruy_Pro'] transition-colors duration-300 pb-24">
            
            <!-- Header Section -->
            <section class="relative bg-white dark:bg-antdark pt-32 pb-20 px-6 border-b dark:border-slate-800 overflow-hidden text-center">
                <div class="absolute top-[-100px] left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-[#2d9bd9]/5 dark:bg-[#2d9bd9]/10 blur-[120px] pointer-events-none"></div>
                
                <div class="max-w-4xl mx-auto relative z-10">
                    <div class="text-sm font-black text-[#2d9bd9] uppercase tracking-[0.2em] mb-4" data-aos="fade-down">
                        Academic Leadership
                    </div>
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-slate-900 dark:text-white mb-6" data-aos="fade-up">
                        គណៈអភិបាល និងបុគ្គលិកសិក្សា
                    </h1>
                    <p class="text-lg md:text-xl text-slate-500 dark:text-slate-400 leading-relaxed max-w-2xl mx-auto" data-aos="fade-up" data-aos-delay="100">
                        ធនធានមនុស្សដែលមានសមត្ថភាព និងបទពិសោធន៍ខ្ពស់ គឺជាគ្រឹះនៃភាពជោគជ័យរបស់សាកលវិទ្យាល័យ។
                    </p>
                </div>
            </section>

            <div class="max-w-7xl mx-auto px-6">
                <!-- Hierarchical Sections -->
                <div v-for="(group, position) in groupedTeachers" :key="position" class="mt-20">
                    <div class="flex items-center gap-6 mb-12" data-aos="fade-right">
                        <div class="px-8 py-3.5 rounded-2xl bg-antdark dark:bg-white text-white dark:text-slate-950 font-black text-lg shadow-xl shadow-slate-900/10 dark:shadow-white/5">
                            {{ formatPosition(position) }}
                        </div>
                        <div class="flex-1 h-px bg-gradient-to-r from-slate-200 dark:from-slate-800 to-transparent"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                        <div v-for="(teacher, index) in group" :key="teacher.id" 
                            class="group relative" data-aos="fade-up" :data-aos-delay="index * 100">
                            
                            <div class="h-full bg-white dark:bg-antdark rounded-[2.5rem] p-8 border dark:border-slate-800 transition-all duration-500 hover:-translate-y-3 hover:shadow-2xl hover:shadow-slate-200 dark:hover:shadow-black hover:border-[#2d9bd9]/50 flex flex-col items-center text-center overflow-hidden"
                                :class="{
                                    'bg-gradient-to-br from-white to-blue-50/50 dark:from-slate-900 dark:to-blue-900/10 border-blue-100 dark:border-blue-900/30': position === 'principal',
                                    'bg-gradient-to-br from-white to-purple-50/50 dark:from-slate-900 dark:to-purple-900/10 border-purple-100 dark:border-purple-900/30': position === 'vice_principal'
                                }">
                                
                                <!-- Avatar Container -->
                                <div class="relative w-36 h-36 mb-8 group-hover:scale-105 transition-transform duration-500">
                                    <div class="absolute inset-0 rounded-full bg-gradient-to-br from-[#2d9bd9] to-[#253982] opacity-10 blur-xl group-hover:opacity-20 transition-opacity"></div>
                                    <div class="relative w-full h-full rounded-full p-1.5 bg-white dark:bg-slate-800 shadow-xl overflow-hidden border dark:border-slate-700">
                                        <img v-if="teacher.user_information?.avatar" 
                                            :src="'/storage/' + teacher.user_information.avatar" 
                                            class="w-full h-full rounded-full object-cover" />
                                        <div v-else class="w-full h-full rounded-full bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-5xl text-slate-300 dark:text-slate-600">
                                            <UserOutlined />
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex-1 w-full">
                                    <h3 class="text-xl font-black text-slate-900 dark:text-white mb-2 group-hover:text-[#2d9bd9] transition-colors">
                                        {{ teacher.user_information?.last_name || '' }} {{ teacher.user_information?.first_name || '' }}
                                    </h3>
                                    <div class="text-[11px] font-black text-[#2d9bd9] dark:text-[#2d9bd9] uppercase tracking-widest mb-6 px-4 py-1.5 rounded-full bg-blue-50 dark:bg-blue-900/20 inline-block">
                                        {{ formatPositionLabel(position) }}
                                    </div>
                                    
                                    <div v-if="teacher.subjects?.length" class="flex justify-center flex-wrap gap-2 mb-8">
                                        <span v-for="sub in teacher.subjects.slice(0, 3)" :key="sub.id" 
                                            class="px-3 py-1 rounded-lg bg-slate-50 dark:bg-white/5 border dark:border-white/5 text-[11px] font-bold text-slate-500 dark:text-slate-400">
                                            {{ sub.name }}
                                        </span>
                                    </div>
                                </div>

                                <div class="w-full pt-6 border-t dark:border-slate-800">
                                    <Btn 
                                        type="link"
                                        shape="round"
                                        text="មើលប្រវត្តិរូប"
                                        class="!text-sm !font-black !text-slate-400 hover:!text-[#2d9bd9] dark:hover:!text-[#2d9bd9] transition-colors mx-auto"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="Object.keys(groupedTeachers).length === 0" class="py-32 flex flex-col items-center justify-center">
                    <div class="w-24 h-24 rounded-3xl bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-6">
                        <UserOutlined class="text-4xl text-slate-300 dark:text-slate-700" />
                    </div>
                    <h3 class="text-xl font-black text-slate-400 dark:text-slate-600">មិនទាន់មានទិន្នន័យបុគ្គលិកសិក្សានៅឡើយទេ</h3>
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
import Btn from '@/Pages/components/buttons/Btn.vue'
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

const formatPositionLabel = (pos) => {
    const map = {
        'principal': 'Principal',
        'vice_principal': 'Vice Principal',
        'head_of_department': 'Department Head',
        'teacher': 'Faculty'
    }
    return map[pos] || pos
}

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<style scoped>
/* Scoped styles removed in favor of Tailwind utility classes */
</style>







