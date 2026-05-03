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
    <AuthenticatedLayout :header-title="t('library_management') || 'Library Management'">
        <PageHeader :title="t('book_management') || 'Book Management'">
            <template #extra>
                <a-button type="primary" @click="router.get(route('lms.books.create'))" class="flex items-center gap-1">
                    <PlusOutlined /> {{ t('add_new_book') || 'Add New Book' }}
                </a-button>
            </template>
        </PageHeader>

        <!-- FILTERS -->
        <a-card class="mb-4 border-0 shadow-sm" :body-style="{ padding: '16px' }">
            <div class="flex flex-wrap gap-4">
                <div class="flex flex-col gap-1">
                    <span class="text-[10px] text-gray-400 uppercase font-bold px-1">{{ t('search') }}</span>
                    <a-input 
                        v-model:value="filters.search" 
                        :placeholder="t('search_books_placeholder') || 'Title, author, or ISBN...'" 
                        style="width: 320px" 
                        allow-clear 
                        @pressEnter="handleSearch"
                        class="rounded-4"
                    >
                        <template #prefix><SearchOutlined class="text-gray-300" /></template>
                    </a-input>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[10px] text-gray-400 uppercase font-bold px-1">{{ t('category') }}</span>
                    <a-select 
                        v-model:value="filters.category_id" 
                        style="width: 220px" 
                        :placeholder="t('select_category')" 
                        allow-clear 
                        @change="handleSearch"
                        class="rounded-4"
                    >
                        <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.name }}
                        </a-select-option>
                    </a-select>
                </div>
                <div class="flex items-end">
                    <a-button @click="handleSearch" :loading="loading" class="rounded-4">
                        {{ t('apply_filter') || 'Apply' }}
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
                bordered
                :scroll="{ x: 'max-content' }"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'cover'">
                        <div class="flex justify-center p-1">
                            <a-image 
                                :width="60" 
                                :src="record.cover_image ? '/storage/' + record.cover_image : null" 
                                class="rounded-4 shadow-sm border border-gray-100"
                            >
                                <template #fallback>
                                    <div class="w-[60px] h-[80px] bg-gray-50 flex flex-col items-center justify-center text-gray-300 border border-gray-100 rounded-4">
                                        <BookOutlined style="font-size: 24px" />
                                        <span class="text-[8px] mt-1 font-bold uppercase">NO COVER</span>
                                    </div>
                                </template>
                            </a-image>
                        </div>
                    </template>

                    <template v-else-if="column.key === 'info'">
                        <div class="flex flex-col py-1">
                            <span class="font-bold text-gray-800 text-sm leading-tight">{{ record.title }}</span>
                            <span class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                <span class="bg-gray-100 px-1 rounded text-[10px] font-black uppercase text-gray-400">AUTHOR</span>
                                {{ record.author || t('unknown') }}
                            </span>
                        </div>
                    </template>

                    <template v-else-if="column.key === 'category'">
                        <a-tag :color="token.colorPrimary" class="m-0 border-none font-bold px-3 py-0.5 rounded-pill opacity-90">
                            {{ record.category?.name }}
                        </a-tag>
                    </template>

                    <template v-else-if="column.key === 'status'">
                        <div class="flex flex-col gap-1">
                            <div class="text-[10px] text-gray-400 font-bold uppercase flex items-center justify-between">
                                <span>{{ t('total_copies') || 'Total' }}</span>
                                <span class="text-gray-600">{{ record.copies?.length || 0 }}</span>
                            </div>
                            <div class="w-full bg-gray-100 h-1.5 rounded-full overflow-hidden flex">
                                <div 
                                    class="h-full transition-all bg-green-500" 
                                    :style="{ width: record.copies?.length ? (getAvailableCount(record) / record.copies.length * 100) + '%' : '0%' }"
                                />
                            </div>
                            <div class="flex justify-between items-center mt-1">
                                <a-tag :color="getAvailableCount(record) > 0 ? 'success' : 'error'" class="m-0 border-none font-black text-[9px] px-1.5 leading-tight uppercase">
                                    {{ getAvailableCount(record) }} {{ t('available') }}
                                </a-tag>
                            </div>
                        </div>
                    </template>

                    <template v-else-if="column.key === 'actions'">
                        <div class="flex gap-2 justify-center">
                            <BtnEdit @click="router.get(route('lms.books.edit', record.id))" size="small" />
                            <a-popconfirm :title="t('confirm_delete') || 'Delete this book?'" @confirm="handleDelete(record.id)" placement="left">
                                <BtnDelete size="small" />
                            </a-popconfirm>
                        </div>
                    </template>
                </template>
            </a-table>

            <div class="p-4 bg-gray-50/50 flex justify-end">
                <a-pagination 
                    v-model:current="books.current_page" 
                    :total="books.total" 
                    :pageSize="books.per_page"
                    @change="handlePageChange"
                    show-less-items
                    size="small"
                />
            </div>
        </a-card>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
.rounded-pill { border-radius: 50px; }
</style>
