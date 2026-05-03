<script setup>
import { Link, useForm, router } from '@inertiajs/vue3'
import { computed } from 'vue'
import { theme, message } from 'ant-design-vue'
import { 
    BookOutlined, 
    ArrowLeftOutlined, 
    EnvironmentOutlined, 
    BarcodeOutlined, 
    InfoCircleOutlined,
    CheckCircleOutlined,
    WarningOutlined,
    ShareAltOutlined,
    HeartOutlined,
    StarFilled
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    book: Object,
    related: Array
})

const borrowForm = useForm({
    barcode: ''
})

const availableCount = computed(() => props.book.copies?.filter(c => c.status === 'available').length || 0)

const locationColumns = [
    { title: t('barcode') || 'Barcode', dataIndex: 'barcode', key: 'barcode' },
    { title: t('location') || 'Location', key: 'location' },
    { title: t('status') || 'Status', key: 'status', align: 'center' },
]

const handleBorrow = () => {
    if (!borrowForm.barcode) {
        message.warning(t('msg_enter_barcode') || 'Please enter the book barcode')
        return
    }
    
    borrowForm.post(route('lms.borrows.store'), {
        onSuccess: () => {
            message.success(t('msg_borrow_success') || 'Successfully borrowed')
            borrowForm.reset()
        }
    })
}
</script>

<template>
    <AuthenticatedLayout :header-title="book.title">
        <div class="max-w-[1400px] mx-auto pt-6 px-4 pb-24">
            <!-- BREADCRUMB & BACK -->
            <div class="flex items-center justify-between mb-8">
                <Link :href="route('lms.public.index')" class="flex items-center gap-2 text-gray-400 hover:text-amber-600 transition-colors font-bold text-xs uppercase tracking-widest">
                    <ArrowLeftOutlined /> {{ t('back_to_library') || 'Back to Library' }}
                </Link>
                <div class="flex items-center gap-4">
                    <a-button type="text" class="flex items-center justify-center w-10 h-10 rounded-full hover:bg-amber-50 text-gray-400 hover:text-amber-500">
                        <ShareAltOutlined />
                    </a-button>
                    <a-button type="text" class="flex items-center justify-center w-10 h-10 rounded-full hover:bg-red-50 text-gray-400 hover:text-red-500">
                        <HeartOutlined />
                    </a-button>
                </div>
            </div>

            <a-row :gutter="48">
                <!-- SIDEBAR: COVER & QUICK ACTIONS -->
                <a-col :xs="24" :lg="8">
                    <div class="sticky top-6">
                        <div class="book-cover-stage relative group">
                            <div class="aspect-[2/3] rounded-2xl overflow-hidden shadow-2xl border border-gray-100 bg-gray-50">
                                <img 
                                    :src="book.cover_image ? '/storage/' + book.cover_image : null" 
                                    class="w-full h-full object-cover" 
                                />
                                <div v-if="!book.cover_image" class="w-full h-full flex flex-col items-center justify-center text-gray-200">
                                    <BookOutlined class="text-8xl" />
                                </div>
                            </div>
                            
                            <!-- FLOATING BADGE -->
                            <div 
                                class="absolute top-6 left-6 px-4 py-2 rounded-xl backdrop-blur-md shadow-lg border text-[10px] font-black uppercase tracking-widest"
                                :class="availableCount > 0 ? 'bg-green-500/90 text-white border-green-400/30' : 'bg-red-500/90 text-white border-red-400/30'"
                            >
                                {{ availableCount > 0 ? t('available') : t('out_of_stock') }}
                            </div>
                        </div>
                        
                        <a-card class="mt-8 border-0 shadow-sm rounded-4 overflow-hidden" :body-style="{ padding: '32px' }">
                            <div class="flex justify-between items-center mb-6">
                                <div class="flex flex-col">
                                    <span class="text-[10px] text-gray-400 font-black uppercase tracking-widest">{{ t('total_copies') }}</span>
                                    <span class="text-2xl font-black text-gray-800">{{ book.copies.length }}</span>
                                </div>
                                <div class="h-10 w-px bg-gray-100"></div>
                                <div class="flex flex-col items-end">
                                    <span class="text-[10px] text-gray-400 font-black uppercase tracking-widest">{{ t('available') }}</span>
                                    <span class="text-2xl font-black text-green-600">{{ availableCount }}</span>
                                </div>
                            </div>
                            
                            <a-divider class="my-6" />

                            <a-form layout="vertical" @finish="handleBorrow" v-if="availableCount > 0">
                                <a-form-item :label="t('scan_to_borrow') || 'Scan Barcode to Borrow'" class="mb-4">
                                    <a-input 
                                        v-model:value="borrowForm.barcode" 
                                        :placeholder="t('enter_barcode')" 
                                        size="large" 
                                        class="rounded-4 font-mono font-bold text-amber-600"
                                    >
                                        <template #prefix><BarcodeOutlined class="text-gray-300" /></template>
                                    </a-input>
                                </a-form-item>
                                <a-button 
                                    type="primary" 
                                    block 
                                    size="large" 
                                    html-type="submit"
                                    :loading="borrowForm.processing"
                                    class="h-12 rounded-4 font-black uppercase tracking-widest"
                                >
                                    {{ t('borrow_now') || 'Borrow This Book' }}
                                </a-button>
                            </a-form>
                            
                            <div v-else class="text-center py-4 px-6 bg-red-50 rounded-4 border border-red-100">
                                <WarningOutlined class="text-red-500 text-2xl mb-2" />
                                <div class="text-xs font-bold text-red-800">{{ t('all_copies_borrowed') || 'All copies are currently borrowed' }}</div>
                                <div class="text-[10px] text-red-600 mt-1">{{ t('check_back_later') }}</div>
                            </div>
                        </a-card>
                    </div>
                </a-col>

                <!-- CONTENT: DETAILS & METADATA -->
                <a-col :xs="24" :lg="16">
                    <div class="book-info-header mb-12">
                        <div class="flex items-center gap-2 text-amber-600 font-black text-[10px] uppercase tracking-[0.2em] mb-4">
                            <TagsOutlined /> {{ book.category?.name }}
                        </div>
                        <h1 class="text-5xl font-black text-gray-800 leading-[1.1] mb-4 tracking-tight">
                            {{ book.title }}
                        </h1>
                        <div class="flex items-center gap-4">
                            <div class="flex items-center gap-2">
                                <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-400">
                                    <BookOutlined />
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-[9px] text-gray-400 font-black uppercase tracking-widest">{{ t('author') }}</span>
                                    <span class="text-sm font-bold text-gray-700">{{ book.author || t('unknown_author') }}</span>
                                </div>
                            </div>
                            <div v-if="book.isbn" class="h-8 w-px bg-gray-100 mx-2"></div>
                            <div v-if="book.isbn" class="flex flex-col">
                                <span class="text-[9px] text-gray-400 font-black uppercase tracking-widest">ISBN</span>
                                <span class="text-sm font-mono font-bold text-gray-700">{{ book.isbn }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-16">
                        <!-- DESCRIPTION -->
                        <section>
                            <div class="flex items-center gap-2 mb-6">
                                <div class="w-1.5 h-6 bg-amber-500 rounded-full"></div>
                                <h2 class="text-lg font-black text-gray-800 uppercase tracking-widest">{{ t('description') }}</h2>
                            </div>
                            <div class="bg-gray-50/50 p-8 rounded-2xl border border-gray-100">
                                <p class="text-base text-gray-500 leading-relaxed font-medium">
                                    {{ book.description || t('no_description_desc') || 'No description available for this book at this time.' }}
                                </p>
                            </div>
                        </section>

                        <!-- COPIES & LOCATIONS -->
                        <section>
                            <div class="flex items-center justify-between mb-6">
                                <div class="flex items-center gap-2">
                                    <div class="w-1.5 h-6 bg-blue-500 rounded-full"></div>
                                    <h2 class="text-lg font-black text-gray-800 uppercase tracking-widest">{{ t('stock_locations') || 'Stock & Locations' }}</h2>
                                </div>
                                <div class="text-[10px] text-gray-400 font-bold uppercase">{{ book.copies.length }} {{ t('copies') }}</div>
                            </div>
                            
                            <a-card class="border-0 shadow-sm rounded-4 overflow-hidden" :body-style="{ padding: 0 }">
                                <a-table 
                                    :columns="locationColumns" 
                                    :dataSource="book.copies" 
                                    :pagination="false"
                                    size="middle"
                                >
                                    <template #bodyCell="{ column, record }">
                                        <template v-if="column.key === 'barcode'">
                                            <span class="font-mono font-bold text-gray-600">{{ record.barcode }}</span>
                                        </template>
                                        <template v-if="column.key === 'location'">
                                            <div class="flex items-center gap-2 text-xs">
                                                <EnvironmentOutlined class="text-amber-500" />
                                                <span class="font-bold text-gray-700">{{ record.location.room }}</span>
                                                <span class="text-gray-300">|</span>
                                                <span class="text-gray-500">{{ t('shelf') }} {{ record.location.shelf }}</span>
                                                <span class="text-gray-300">|</span>
                                                <span class="text-gray-400">{{ t('floor') }} {{ record.location.floor }}</span>
                                            </div>
                                        </template>
                                        <template v-if="column.key === 'status'">
                                            <a-tag :color="record.status === 'available' ? 'success' : 'error'" class="m-0 border-none font-black text-[9px] px-2 rounded-pill uppercase">
                                                {{ t(record.status) || record.status }}
                                            </a-tag>
                                        </template>
                                    </template>
                                </a-table>
                            </a-card>
                        </section>

                        <!-- RELATED BOOKS -->
                        <section v-if="related.length">
                            <div class="flex items-center gap-2 mb-8">
                                <div class="w-1.5 h-6 bg-purple-500 rounded-full"></div>
                                <h2 class="text-lg font-black text-gray-800 uppercase tracking-widest">{{ t('related_discoveries') || 'Related Discoveries' }}</h2>
                            </div>
                            
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                                <div v-for="r in related" :key="r.id" 
                                    class="group cursor-pointer"
                                    @click="router.get(route('lms.public.show', r.id))"
                                >
                                    <div class="aspect-[2/3] rounded-xl overflow-hidden shadow-md mb-3 transition-all duration-300 group-hover:shadow-xl group-hover:scale-[1.05]">
                                        <img 
                                            :src="r.cover_image ? '/storage/' + r.cover_image : null" 
                                            class="w-full h-full object-cover" 
                                        />
                                        <div v-if="!r.cover_image" class="w-full h-full bg-gray-50 flex items-center justify-center text-gray-200">
                                            <BookOutlined class="text-4xl" />
                                        </div>
                                    </div>
                                    <div class="text-[11px] font-bold text-gray-800 line-clamp-2 leading-tight group-hover:text-amber-600 transition-colors">
                                        {{ r.title }}
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 16px; }
.book-cover-stage {
    perspective: 1000px;
}
:deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    border-bottom: 1px solid #f1f5f9;
}
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
