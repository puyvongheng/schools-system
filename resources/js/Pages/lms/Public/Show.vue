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
        <div class="container py-4 pb-5">
            <!-- BREADCRUMB & BACK -->
            <div class="d-flex align-items-center justify-content-between mb-5">
                <Link :href="route('lms.public.index')" class="d-flex align-items-center gap-2 text-secondary text-decoration-none fw-black small text-uppercase tracking-widest hover-text-warning transition-colors">
                    <ArrowLeftOutlined /> {{ t('back_to_library') }}
                </Link>
                <div class="d-flex align-items-center gap-2">
                    <a-button type="text" shape="circle" class="d-flex align-items-center justify-content-center text-muted hover-bg-warning-subtle hover-text-warning" style="width: 40px; height: 40px;">
                        <ShareAltOutlined />
                    </a-button>
                    <a-button type="text" shape="circle" class="d-flex align-items-center justify-content-center text-muted hover-bg-danger-subtle hover-text-danger" style="width: 40px; height: 40px;">
                        <HeartOutlined />
                    </a-button>
                </div>
            </div>

            <div class="row g-5">
                <!-- SIDEBAR: COVER & QUICK ACTIONS -->
                <div class="col-12 col-lg-4">
                    <div class="sticky-top" style="top: 2rem;">
                        <div class="position-relative group mb-4">
                            <div class="shadow-2xl overflow-hidden rounded-4 border border-light bg-light" style="aspect-ratio: 2/3;">
                                <img 
                                    :src="book.cover_image ? '/storage/' + book.cover_image : null" 
                                    class="w-100 h-100 object-cover" 
                                />
                                <div v-if="!book.cover_image" class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-muted opacity-25">
                                    <BookOutlined style="font-size: 5rem;" />
                                </div>
                            </div>
                            
                            <!-- FLOATING BADGE -->
                            <div 
                                class="position-absolute top-0 start-0 m-4 px-3 py-2 rounded-3 shadow-lg border small fw-black text-uppercase tracking-wider"
                                :class="availableCount > 0 ? 'bg-success text-white border-success border-opacity-25' : 'bg-danger text-white border-danger border-opacity-25'"
                                style="backdrop-filter: blur(8px); background-color: rgba(var(--bs-success-rgb), 0.9) !important;"
                            >
                                {{ availableCount > 0 ? t('available') : t('out_of_stock') }}
                            </div>
                        </div>
                        
                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-4 p-2">
                                <div>
                                    <span class="d-block text-uppercase tracking-widest fw-black text-muted small mb-1">{{ t('total_copies') }}</span>
                                    <span class="h2 fw-black text-dark mb-0">{{ book.copies.length }}</span>
                                </div>
                                <div class="vr mx-3 opacity-10" style="height: 40px;"></div>
                                <div class="text-end">
                                    <span class="d-block text-uppercase tracking-widest fw-black text-muted small mb-1">{{ t('available') }}</span>
                                    <span class="h2 fw-black text-success mb-0">{{ availableCount }}</span>
                                </div>
                            </div>
                            
                            <hr class="my-4 opacity-10">

                            <a-form layout="vertical" @finish="handleBorrow" v-if="availableCount > 0">
                                <a-form-item :label="t('scan_to_borrow')" class="mb-4">
                                    <a-input 
                                        v-model:value="borrowForm.barcode" 
                                        :placeholder="t('enter_barcode')" 
                                        size="large" 
                                        class="rounded-3 fw-bold text-warning border-2 border-light hover-border-warning focus-border-warning"
                                        style="font-family: monospace;"
                                    >
                                        <template #prefix><BarcodeOutlined class="text-muted" /></template>
                                    </a-input>
                                </a-form-item>
                                <a-button 
                                    type="primary" 
                                    block 
                                    size="large" 
                                    html-type="submit"
                                    :loading="borrowForm.processing"
                                    class="h-100 py-3 rounded-3 fw-black text-uppercase tracking-widest"
                                >
                                    {{ t('borrow_now') }}
                                </a-button>
                            </a-form>
                            
                            <div v-else class="text-center py-4 px-3 rounded-4 bg-danger bg-opacity-10 border border-danger border-opacity-10">
                                <WarningOutlined class="text-danger display-6 mb-2" />
                                <div class="fw-bold text-danger mb-1">{{ t('all_copies_borrowed') }}</div>
                                <div class="small text-danger opacity-75">{{ t('check_back_later') }}</div>
                            </div>
                        </a-card>
                    </div>
                </div>

                <!-- CONTENT: DETAILS & METADATA -->
                <div class="col-12 col-lg-8">
                    <div class="mb-5">
                        <div class="d-flex align-items-center gap-2 text-warning fw-black small text-uppercase tracking-widest mb-3">
                            <TagsOutlined /> {{ book.category?.name }}
                        </div>
                        <h1 class="display-4 fw-black text-dark lh-sm mb-4 tracking-tight">
                            {{ book.title }}
                        </h1>
                        <div class="d-flex flex-wrap align-items-center gap-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center text-muted" style="width: 48px; height: 48px;">
                                    <BookOutlined class="fs-5" />
                                </div>
                                <div>
                                    <span class="d-block text-uppercase tracking-widest fw-black text-muted mb-0" style="font-size: 10px;">{{ t('author') }}</span>
                                    <span class="fw-bold text-secondary">{{ book.author || t('unknown_author') }}</span>
                                </div>
                            </div>
                            <div v-if="book.isbn" class="vr opacity-10 d-none d-md-block" style="height: 32px;"></div>
                            <div v-if="book.isbn">
                                <span class="d-block text-uppercase tracking-widest fw-black text-muted mb-0" style="font-size: 10px;">ISBN</span>
                                <span class="fw-bold text-secondary text-uppercase" style="font-family: monospace;">{{ book.isbn }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="vstack gap-5">
                        <!-- DESCRIPTION -->
                        <section>
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="bg-warning rounded-pill" style="width: 6px; height: 24px;"></div>
                                <h5 class="fw-black text-dark text-uppercase tracking-widest mb-0">{{ t('description') }}</h5>
                            </div>
                            <div class="p-4 p-md-5 rounded-4 bg-light border border-light">
                                <p class="fs-6 text-muted lh-lg mb-0 fw-medium">
                                    {{ book.description || t('no_description_desc') }}
                                </p>
                            </div>
                        </section>

                        <!-- COPIES & LOCATIONS -->
                        <section>
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-primary rounded-pill" style="width: 6px; height: 24px;"></div>
                                    <h5 class="fw-black text-dark text-uppercase tracking-widest mb-0">{{ t('stock_locations') }}</h5>
                                </div>
                                <span class="badge bg-light text-muted border fw-bold">{{ book.copies.length }} {{ t('copies') }}</span>
                            </div>
                            
                            <a-card class="border-0 shadow-sm rounded-4 overflow-hidden" :body-style="{ padding: 0 }">
                                <a-table 
                                    :columns="locationColumns" 
                                    :dataSource="book.copies" 
                                    :pagination="false"
                                    size="large"
                                >
                                    <template #bodyCell="{ column, record }">
                                        <template v-if="column.key === 'barcode'">
                                            <span class="fw-bold text-dark" style="font-family: monospace;">{{ record.barcode }}</span>
                                        </template>
                                        <template v-if="column.key === 'location'">
                                            <div class="d-flex align-items-center gap-2 small">
                                                <EnvironmentOutlined class="text-warning" />
                                                <span class="fw-bold text-dark">{{ record.location.room }}</span>
                                                <span class="text-muted opacity-25 mx-1">|</span>
                                                <span class="text-secondary">{{ t('shelf') }} {{ record.location.shelf }}</span>
                                                <span class="text-muted opacity-25 mx-1">|</span>
                                                <span class="text-muted">{{ t('floor') }} {{ record.location.floor }}</span>
                                            </div>
                                        </template>
                                        <template v-if="column.key === 'status'">
                                            <a-tag :color="record.status === 'available' ? 'success' : 'error'" class="m-0 border-0 fw-black text-uppercase small px-3 rounded-pill" style="font-size: 9px;">
                                                {{ t(record.status) || record.status }}
                                            </a-tag>
                                        </template>
                                    </template>
                                </a-table>
                            </a-card>
                        </section>

                        <!-- RELATED BOOKS -->
                        <section v-if="related.length">
                            <div class="d-flex align-items-center gap-3 mb-5">
                                <div class="bg-info rounded-pill" style="width: 6px; height: 24px;"></div>
                                <h5 class="fw-black text-dark text-uppercase tracking-widest mb-0">{{ t('related_discoveries') }}</h5>
                            </div>
                            
                            <div class="row g-4">
                                <div v-for="r in related" :key="r.id" class="col-6 col-sm-3">
                                    <div class="group cursor-pointer h-100" @click="router.get(route('lms.public.show', r.id))">
                                        <div class="shadow-sm overflow-hidden rounded-3 mb-3 transition-all duration-300 hover-shadow-lg hover-scale-105 border border-light" style="aspect-ratio: 2/3;">
                                            <img 
                                                :src="r.cover_image ? '/storage/' + r.cover_image : null" 
                                                class="w-100 h-100 object-cover" 
                                            />
                                            <div v-if="!r.cover_image" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center text-muted opacity-25">
                                                <BookOutlined class="fs-1" />
                                            </div>
                                        </div>
                                        <div class="small fw-bold text-dark line-clamp-2 lh-base hover-text-warning transition-colors">
                                            {{ r.title }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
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






