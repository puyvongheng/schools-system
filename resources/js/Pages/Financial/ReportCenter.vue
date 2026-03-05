<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
    BankOutlined,
    FileProtectOutlined,
    ShoppingOutlined,
    ShoppingCartOutlined,
    WalletOutlined,
    TeamOutlined,
    BarChartOutlined,
    RightOutlined,
    DownloadOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    categories: Array
})

const getIcon = (iconName) => {
    const icons = {
        BankOutlined,
        FileProtectOutlined,
        ShoppingOutlined,
        ShoppingCartOutlined,
        WalletOutlined,
        TeamOutlined,
        BarChartOutlined
    }
    return icons[iconName] || BankOutlined
}
</script>

<template>
    <Head title="Financial Report Center" />
    <AuthenticatedLayout header-title="Financial Report Center (មជ្ឈមណ្ឌលរបាយការណ៍ហិរញ្ញវត្ថុ)">
        <div class="py-6 px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900 sm:text-3xl">មជ្ឈមណ្ឌលរបាយការណ៍ (Report Center)</h1>
                    <p class="mt-2 text-sm text-gray-500">ប្រព័ន្ធគ្រប់គ្រងសរុបនូវរបាយការណ៍ហិរញ្ញវត្ថុ ពន្ធដារ និងដំណើការអាជីវកម្ម។</p>
                </div>
                <div class="hidden sm:block">
                    <img src="https://img.icons8.com/fluency/96/business-report.png" alt="Report icon" class="w-20 h-20 opacity-80" />
                </div>
            </div>

            <div v-for="cat in categories" :key="cat.title" class="mb-12">
                <div class="flex items-center gap-3 mb-6 border-b pb-2">
                    <component :is="getIcon(cat.icon)" :style="{ color: cat.color }" class="text-2xl" />
                    <h2 class="text-xl font-bold text-gray-800" style="font-family: 'Moul', sans-serif;">{{ cat.title }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div v-for="report in cat.reports" :key="report.id" class="report-card group bg-white p-5 rounded-2xl shadow-sm border border-gray-100 transition-all hover:shadow-xl hover:scale-105">
                        <div class="flex flex-col h-full justify-between">
                            <div>
                                <div class="flex justify-between items-start mb-3">
                                    <div class="p-2 rounded-lg" :style="{ background: cat.color + '15' }">
                                        <component :is="getIcon(cat.icon)" :style="{ color: cat.color }" class="text-lg" />
                                    </div>
                                    <a-tag color="blue" class="m-0 text-[10px] opacity-0 group-hover:opacity-100 transition-opacity">PRO</a-tag>
                                </div>
                                <h3 class="font-bold text-gray-900 group-hover:text-blue-600 transition-colors line-clamp-2 mb-2 h-10 overflow-hidden leading-tight">
                                    {{ report.name }}
                                </h3>
                                <p class="text-xs text-gray-400 line-clamp-2 h-8">
                                    {{ report.desc }}
                                </p>
                            </div>
                            <div class="mt-4 pt-4 border-t flex justify-between items-center">
                                <Link :href="'/financial/reports/generate/' + report.id" class="text-xs font-semibold flex items-center gap-1 group-hover:translate-x-1 transition-transform" :style="{ color: cat.color }">
                                    ទាញយក (Generate) <RightOutlined class="text-[10px]" />
                                </Link>
                                <DownloadOutlined class="text-gray-300 group-hover:text-blue-500 transition-colors" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.report-card {
    cursor: pointer;
    background: linear-gradient(135deg, #ffffff 0%, #f9fafb 100%);
}
.report-card:hover {
    border-color: #3b82f6;
}
h2 {
    letter-spacing: 0.5px;
}
</style>
