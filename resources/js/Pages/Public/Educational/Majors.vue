<template>
    <Head title="ជំនាញសិក្សា | Our Majors" />
    <Master>
        <div class="relative min-h-screen overflow-hidden bg-white dark:bg-antdark transition-colors duration-300">
            
            <!-- Ambient Background -->
            <div class="absolute inset-0 z-0 pointer-events-none overflow-hidden">
                <div class="absolute top-[-10%] -right-48 w-[700px] h-[700px] rounded-full bg-[#2d9bd9]/10 blur-[120px] dark:bg-[#2d9bd9]/5"></div>
                <div class="absolute bottom-[20%] -left-36 w-[500px] h-[500px] rounded-full bg-[#253982]/5 blur-[120px] dark:bg-[#253982]/3"></div>
                <div class="absolute inset-0 opacity-[0.03] dark:opacity-[0.055]" 
                    style="background-image: linear-gradient(#2d9bd9 1px, transparent 1px), linear-gradient(90deg, #2d9bd9 1px, transparent 1px); background-size: 54px 54px;">
                </div>
            </div>

            <!-- HERO SECTION -->
            <section class="relative z-10 pt-32 pb-20 text-center px-6">
                <div class="max-w-3xl mx-auto">
                    <div class="inline-flex items-center gap-3 px-5 py-2 rounded-full border text-[11px] mb-8 transition-all"
                        :style="{ background: token.colorPrimary + '10', borderColor: token.colorPrimary + '20', color: token.colorPrimary }">
                        <span class="w-2 h-2 rounded-full animate-pulse" :style="{ background: token.colorPrimary }"></span>
                        <a-typography-text :style="{ color: token.colorPrimary }">សាកលវិទ្យាល័យជាតិមានជ័យ</a-typography-text>
                    </div>

                    <a-typography-title :level="1" class="!text-5xl sm:!text-7xl !leading-tight !mb-6 dark:!text-white">
                        ជំនាញសិក្សា
                        <em class="italic bg-gradient-to-r from-[#2d9bd9] to-[#253982] bg-clip-text text-transparent not-italic block sm:inline ml-2">និងមហាវិទ្យាល័យ</em>
                    </a-typography-title>

                    <a-typography-paragraph class="text-lg sm:text-xl text-slate-500 dark:text-slate-400 leading-relaxed mb-10 max-w-2xl mx-auto">
                        ស្វែងរកអាជីព និងអនាគតរបស់អ្នកតាមរយៈ
                        <br class="hidden sm:block" />កម្មវិធីសិក្សាដ៏សម្បូរបែប និងទំនើបកម្ម។
                    </a-typography-paragraph>

                    <!-- Quick stats -->
                    <div class="flex justify-center flex-wrap gap-4">
                        <div v-for="(stat, si) in [
                            { num: faculties?.length ?? 5, label: 'មហាវិទ្យាល័យ' },
                            { num: totalMajors + '+', label: 'ជំនាញសិក្សា' },
                            { num: '៤', label: 'ឆ្នាំរៀន' }
                        ]" :key="si"
                            class="flex items-center gap-3 px-6 py-3 rounded-full bg-slate-100/50 dark:bg-white/5 backdrop-blur-md border border-transparent dark:border-white/5 transition-all hover:scale-105">
                            <a-typography-text class="!text-2xl" :style="{ color: token.colorPrimary }">{{ stat.num }}</a-typography-text>
                            <a-typography-text class="!text-xs !text-slate-500 dark:!text-slate-400">{{ stat.label }}</a-typography-text>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FACULTY TABS -->
            <div class="relative z-20 px-6 mb-12">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-wrap justify-center gap-3">
                        <Btn
                            v-for="(fac, i) in faculties"
                            :key="fac.id"
                            size="large"
                            shape="round"
                            :color="selectedFaculty?.id === fac.id ? token.colorPrimary : ''"
                            :iconName="facIcons[i % facIcons.length]"
                            :text="fac.name"
                            class="!h-auto !py-4 transition-all duration-300 hover:-translate-y-1 active:scale-95"
                            :class="selectedFaculty?.id === fac.id 
                                ? 'shadow-xl shadow-primary/20 scale-105' 
                                : 'bg-white/60 dark:bg-antdark/60 backdrop-blur-md dark:border-slate-800 !text-slate-500 dark:!text-slate-400'"
                            @click="selectFaculty(fac)"
                        />
                    </div>
                </div>
            </div>

            <!-- FACULTY DETAIL -->
            <div class="relative z-10 px-6 pb-24">
                <div class="max-w-7xl mx-auto">
                    <transition name="fade-slide" mode="out-in">
                        <div v-if="selectedFaculty" :key="selectedFaculty.id">
                            
                            <!-- Faculty header -->
                            <div class="flex flex-wrap items-center gap-6 mb-12 pb-8 border-b dark:border-slate-800">
                                <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white shadow-2xl"
                                    :style="{ background: token.colorPrimary }">
                                    <BankOutlined class="text-3xl" />
                                </div>
                                <div class="flex-1">
                                    <a-typography-text class="!text-[11px] !text-slate-400 !mb-1 block">
                                        មហាវិទ្យាល័យ
                                    </a-typography-text>
                                    <a-typography-title :level="2" class="!text-3xl md:!text-4xl dark:!text-white !m-0">
                                        {{ selectedFaculty.name }}
                                    </a-typography-title>
                                </div>
                                <div class="px-6 py-2.5 rounded-full text-sm"
                                    :style="{ background: token.colorPrimary + '15', color: token.colorPrimary }">
                                    <a-typography-text class="!text-sm" :style="{ color: token.colorPrimary }">{{ countMajorsInFaculty(selectedFaculty) }} ជំនាញ</a-typography-text>
                                </div>
                            </div>

                            <!-- Departments -->
                            <div v-for="dept in selectedFaculty.departments" :key="dept.id" class="mb-16 last:mb-0">
                                <!-- Dept label -->
                                <div class="flex items-center gap-4 mb-8">
                                    <div class="w-1 h-8 rounded-full" :style="{ background: token.colorPrimary }"></div>
                                    <a-typography-title :level="3" class="!text-2xl dark:!text-white !m-0">{{ dept.name }}</a-typography-title>
                                    <div class="px-3 py-1 rounded-full bg-slate-100 dark:bg-white/5 text-[11px]">
                                        <a-typography-text class="!text-[11px] !text-slate-500 dark:!text-slate-400">{{ dept.majors?.length ?? 0 }} ជំនាញ</a-typography-text>
                                    </div>
                                </div>

                                <!-- Majors grid -->
                                <div v-if="dept.majors?.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                    <div v-for="(major, mi) in dept.majors" :key="major.id"
                                        class="group relative flex flex-col p-8 rounded-3xl border bg-white/70 dark:bg-antdark/70 backdrop-blur-xl transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:border-[#2d9bd9] dark:hover:border-[#2d9bd9] overflow-hidden"
                                        :style="{ animationDelay: `${mi * 60}ms` }">
                                        
                                        <!-- Top accent bar -->
                                        <div class="absolute top-0 left-0 right-0 h-1 transition-transform duration-500 scale-x-0 group-hover:scale-x-100"
                                            :style="{ background: token.colorPrimary }"></div>

                                        <!-- Icon -->
                                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-6 transition-transform group-hover:scale-110 group-hover:-rotate-6"
                                            :style="{ background: token.colorPrimary + '15' }">
                                            <ReadOutlined class="text-2xl" :style="{ color: token.colorPrimary }" />
                                        </div>

                                        <a-typography-title :level="4" class="!text-xl !text-slate-900 dark:!text-white !mb-4 group-hover:!text-primary transition-colors">
                                            {{ major.name }}
                                        </a-typography-title>

                                        <!-- Meta badges -->
                                        <div class="flex flex-wrap gap-2 mb-6">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-blue-50 dark:bg-blue-900/20 text-[#2d9bd9] dark:text-[#2d9bd9] text-[11px]">
                                                <CalendarOutlined />
                                                <a-typography-text class="!text-[11px] !text-primary">{{ major.duration_years || 4 }} ឆ្នាំ</a-typography-text>
                                            </span>
                                            <span v-if="major.degree_type" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-purple-50 dark:bg-purple-900/20 text-[#253982] dark:text-[#253982] text-[11px]">
                                                <SafetyCertificateOutlined />
                                                <a-typography-text class="!text-[11px] !text-[#253982]">{{ major.degree_type }}</a-typography-text>
                                            </span>
                                        </div>

                                        <a-typography-paragraph class="text-sm leading-relaxed text-slate-500 dark:text-slate-400 mb-8 flex-grow">
                                            {{ major.description || 'កម្មវិធីសិក្សាដែលផ្ដោតលើគុណភាព និងជំនាញបច្ចេកទេសពិតប្រាកដ។' }}
                                        </a-typography-paragraph>

                                        <Btn
                                            block
                                            shape="round"
                                            :iconName="ArrowRightOutlined"
                                            text="ព័ត៌មានលម្អិត"
                                            class="!py-3.5 !h-auto !text-sm"
                                            :style="{ borderColor: token.colorPrimary + '30', color: token.colorPrimary }"
                                        />
                                    </div>
                                </div>

                                <!-- Empty dept -->
                                <div v-else class="flex flex-col items-center justify-center p-12 rounded-3xl border-2 border-dashed border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-white/5">
                                    <InboxOutlined class="text-5xl text-slate-300 dark:text-slate-700 mb-4" />
                                    <a-typography-text class="!text-sm !text-slate-500 dark:!text-slate-400">
                                        មិនទាន់មានជំនាញក្នុងដេប៉ាតឺម៉ង់នេះ
                                    </a-typography-text>
                                </div>
                            </div>

                        </div>

                        <!-- No selection -->
                        <div v-else class="flex flex-col items-center justify-center py-32 rounded-[3rem] border-2 border-dashed border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-white/5">
                            <CompassOutlined class="text-7xl text-slate-200 dark:text-slate-800 mb-8 animate-pulse" />
                            <a-typography-title :level="3" class="!text-2xl !text-slate-900 dark:!text-white !mb-3">ជ្រើសរើសមហាវិទ្យាល័យ</a-typography-title>
                            <a-typography-paragraph class="text-slate-500 dark:text-slate-400 max-w-sm text-center">ចុចលើប្រភេទមហាវិទ្យាល័យខាងលើ ដើម្បីមើលជំនាញសិក្សា</a-typography-paragraph>
                        </div>
                    </transition>
                </div>
            </div>

        </div>
        <Footer />
    </Master>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import {
    BankOutlined, ReadOutlined, CalendarOutlined,
    SafetyCertificateOutlined, CompassOutlined,
    ArrowRightOutlined, InboxOutlined,
    BookOutlined, LaptopOutlined, ExperimentOutlined,
    GlobalOutlined, TeamOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token }    = useToken()

const props = defineProps({ faculties: Array })

const selectedFaculty = ref(props.faculties?.[0] ?? null)

const facIcons = [ BookOutlined, LaptopOutlined, ExperimentOutlined, GlobalOutlined, TeamOutlined ]

const selectFaculty = (fac) => { selectedFaculty.value = fac }

const countMajorsInFaculty = (fac) =>
    (fac?.departments ?? []).reduce((acc, d) => acc + (d.majors?.length ?? 0), 0)

const totalMajors = computed(() =>
    (props.faculties ?? []).reduce((acc, f) => acc + countMajorsInFaculty(f), 0)
)
</script>

<style scoped>
.fade-slide-enter-active { transition: all 0.4s ease-out; }
.fade-slide-leave-active { transition: all 0.3s ease-in; }
.fade-slide-enter-from   { opacity: 0; transform: translateY(20px); }
.fade-slide-leave-to     { opacity: 0; transform: translateY(-20px); }
</style>







