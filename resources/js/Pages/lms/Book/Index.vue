<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    SearchOutlined,
    BookOutlined,
    EditOutlined,
    DeleteOutlined,
    InfoCircleOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    books: Object,
    categories: Array,
    filters: Object
})

const loading = ref(false)
const filters = reactive({
    search: props.filters.search || '',
    category_id: props.filters.category_id || undefined
})

const columns = [
    { title: t('cover') || 'Cover', key: 'cover', width: 90, align: 'center' },
    { title: t('book_details') || 'Book Details', key: 'info' },
    { title: t('isbn') || 'ISBN', dataIndex: 'isbn', width: 140 },
    { title: t('category') || 'Category', key: 'category', width: 150 },
    { title: t('inventory') || 'Inventory', key: 'status', width: 160 },
    { title: t('action') || 'Action', key: 'actions', align: 'center', width: 120, fixed: 'right' },
]

const getAvailableCount = (book) => {
    return book.copies?.filter(c => c.status === 'available').length || 0
}

const handleSearch = () => {
    loading.value = true
    router.get(route('lms.books.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => loading.value = false
    })
}

const handlePageChange = (page) => {
    router.get(route('lms.books.index'), { ...filters, page }, {
        preserveState: true,
        preserveScroll: true
    })
}

const handleDelete = (id) => {
    axios.delete(route('lms.books.destroy', id)).then(() => {
        message.success(t('msg_delete_success') || 'Book deleted')
        router.reload()
    })
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('library_management')">
        <PageHeader :title="t('book_management')">
            <template #extra>
                <a-button type="primary" @click="router.get(route('lms.books.create'))" class="d-flex align-items-center gap-2">
                    <PlusOutlined /> {{ t('add_new_book') }}
                </a-button>
            </template>
        </PageHeader>

        <div class="container-fluid py-4">
            <!-- FILTERS -->
            <a-card class="mb-4 border-0 shadow-sm rounded-4">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="text-uppercase tracking-widest fw-black text-muted small mb-1 px-1">{{ t('search') }}</label>
                        <a-input 
                            v-model:value="filters.search" 
                            :placeholder="t('search_books_placeholder')" 
                            allow-clear 
                            @pressEnter="handleSearch"
                            class="rounded-3 h-100"
                        >
                            <template #prefix><SearchOutlined class="text-muted" /></template>
                        </a-input>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="text-uppercase tracking-widest fw-black text-muted small mb-1 px-1">{{ t('category') }}</label>
                        <a-select 
                            v-model:value="filters.category_id" 
                            class="w-100 h-100"
                            :placeholder="t('select_category')" 
                            allow-clear 
                            @change="handleSearch"
                        >
                            <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                    <div class="col-12 col-md-2 d-flex align-items-end">
                        <a-button @click="handleSearch" :loading="loading" block class="h-100 rounded-3">
                            {{ t('apply_filter') }}
                        </a-button>
                    </div>
                </div>
            </a-card>

            <!-- TABLE -->
            <a-card size="small" :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
                <a-table 
                    :columns="columns" 
                    :dataSource="books.data" 
                    :pagination="false"
                    :loading="loading"
                    size="middle"
                    :scroll="{ x: 'max-content' }"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'cover'">
                            <div class="d-flex justify-content-center py-2 px-1">
                                <a-image 
                                    :width="60" 
                                    :src="record.cover_image ? '/storage/' + record.cover_image : null" 
                                    class="rounded-3 shadow-sm border"
                                >
                                    <template #fallback>
                                        <div class="bg-light d-flex flex-column align-items-center justify-content-center text-muted border rounded-3" style="width: 60px; height: 80px;">
                                            <BookOutlined class="fs-4" />
                                            <span class="fw-black text-uppercase" style="font-size: 8px;">NO COVER</span>
                                        </div>
                                    </template>
                                </a-image>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'info'">
                            <div class="py-2">
                                <div class="fw-bold text-dark text-truncate" style="max-width: 300px;">{{ record.title }}</div>
                                <div class="small text-muted mt-1 d-flex align-items-center gap-2">
                                    <span class="badge bg-light text-muted border fw-black text-uppercase" style="font-size: 9px;">AUTHOR</span>
                                    <span class="fw-medium">{{ record.author || t('unknown') }}</span>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'category'">
                            <a-tag color="blue" class="m-0 border-0 fw-bold px-3 rounded-pill opacity-75">
                                {{ record.category?.name }}
                            </a-tag>
                        </template>

                        <template v-else-if="column.key === 'status'">
                            <div class="py-1" style="min-width: 140px;">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="fw-black text-muted text-uppercase small" style="font-size: 10px;">{{ t('total_copies') }}</span>
                                    <span class="fw-bold text-dark">{{ record.copies?.length || 0 }}</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div 
                                        class="progress-bar bg-success" 
                                        role="progressbar" 
                                        :style="{ width: record.copies?.length ? (getAvailableCount(record) / record.copies.length * 100) + '%' : '0%' }"
                                    ></div>
                                </div>
                                <div class="mt-2 text-end">
                                    <a-tag :color="getAvailableCount(record) > 0 ? 'success' : 'error'" class="m-0 border-0 fw-black text-uppercase px-2" style="font-size: 9px;">
                                        {{ getAvailableCount(record) }} {{ t('available') }}
                                    </a-tag>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'actions'">
                            <div class="d-flex gap-2 justify-content-center py-2 px-1">
                                <BtnEdit @click="router.get(route('lms.books.edit', record.id))" size="small" />
                                <a-popconfirm :title="t('confirm_delete')" @confirm="handleDelete(record.id)" placement="left">
                                    <BtnDelete size="small" />
                                </a-popconfirm>
                            </div>
                        </template>
                    </template>
                </a-table>

                <div class="p-3 bg-light border-top d-flex justify-content-end">
                    <a-pagination 
                        v-model:current="books.current_page" 
                        :total="books.total" 
                        :pageSize="books.per_page"
                        @change="handlePageChange"
                        show-less-items
                        size="small"
                        class="modern-library-pagination"
                    />
                </div>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 16px; }
.modern-library-pagination :deep(.ant-pagination-item) { border-radius: 8px; border: none; background: #fff; }
.modern-library-pagination :deep(.ant-pagination-item-active) { background: #1890ff; }
.modern-library-pagination :deep(.ant-pagination-item-active a) { color: white !important; }
</style>






