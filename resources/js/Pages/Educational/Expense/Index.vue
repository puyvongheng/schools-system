<script setup>
import { ref, reactive, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    DollarCircleOutlined, 
    CalendarOutlined, 
    EditOutlined, 
    DeleteOutlined, 
    TagsOutlined,
    SearchOutlined,
    FilterOutlined,
    PieChartOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import { useI18n } from 'vue-i18n'
import dayjs from 'dayjs'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    expenses: Object,
    categories: Array,
    filters: Object
})

const expenseModal = reactive({ visible: false, editing: false })
const categoryModal = reactive({ visible: false })

const form = useForm({
    id: null,
    title: '',
    amount: 0,
    category_id: null,
    expense_date: dayjs().format('YYYY-MM-DD'),
    description: ''
})

const catForm = useForm({
    id: null,
    name: ''
})

const searchFilter = ref(props.filters.search || '')
const categoryFilter = ref(props.filters.category_id || undefined)

const handleSearch = () => {
    router.get(route('educational.expenses.index'), {
        search: searchFilter.value,
        category_id: categoryFilter.value
    }, {
        preserveState: true,
        preserveScroll: true
    })
}

const showAddExpense = () => {
    form.reset()
    form.id = null
    form.expense_date = dayjs().format('YYYY-MM-DD')
    expenseModal.editing = false
    expenseModal.visible = true
}

const showEditExpense = (record) => {
    form.id = record.id
    form.title = record.title
    form.amount = record.amount
    form.category_id = record.category_id
    form.expense_date = record.expense_date
    form.description = record.description
    expenseModal.editing = true
    expenseModal.visible = true
}

const submitExpense = () => {
    if (expenseModal.editing) {
        form.put(route('educational.expenses.update', form.id), {
            onSuccess: () => {
                expenseModal.visible = false
                message.success(t('msg_expense_updated') || 'Expense updated successfully')
            }
        })
    } else {
        form.post(route('educational.expenses.store'), {
            onSuccess: () => {
                expenseModal.visible = false
                message.success(t('msg_expense_added') || 'Expense recorded successfully')
            }
        })
    }
}

const deleteExpense = (id) => {
    router.delete(route('educational.expenses.destroy', id), {
        onSuccess: () => message.success(t('msg_expense_deleted') || 'Expense deleted')
    })
}

const showCategories = () => {
    categoryModal.visible = true
}

const submitCategory = () => {
    catForm.post(route('educational.expenses.categories.store'), {
        onSuccess: () => {
            catForm.reset()
            message.success(t('msg_category_added') || 'Category created')
        },
        onError: (errors) => {
            if (errors.name) {
                message.error(errors.name)
            } else {
                message.error(t('msg_error_occurred') || 'An error occurred')
            }
        }
    })
}

const deleteCategory = (id) => {
    router.delete(route('educational.expenses.categories.destroy', id), {
        onSuccess: () => message.success(t('msg_category_deleted') || 'Category removed'),
        onError: (err) => message.error(Object.values(err)[0])
    })
}

const columns = [
    { title: t('expense_title') || 'Expense Title', dataIndex: 'title', key: 'title' },
    { title: t('category') || 'Category', key: 'category' },
    { title: t('amount') || 'Amount', key: 'amount', align: 'right' },
    { title: t('date') || 'Date', key: 'date', align: 'center' },
    { title: t('action') || 'Action', key: 'actions', align: 'center', width: 120 },
]

const totalExpenses = computed(() => {
    return props.expenses.data.reduce((sum, item) => sum + parseFloat(item.amount), 0).toFixed(2)
})
</script>

<template>
    <AuthenticatedLayout :header-title="t('expense_management') || 'Expense Management'">
        <PageHeader :title="t('school_expenses') || 'School Expenses'" :sub-title="t('track_daily_expenditures') || 'Track and manage all school daily expenditures'">
            <template #extra>
                <a-space>
                    <a-button @click="showCategories" class="d-flex align-items-center gap-1">
                        <TagsOutlined /> {{ t('manage_categories') || 'Categories' }}
                    </a-button>
                    <a-button type="primary" @click="showAddExpense" class="d-flex align-items-center gap-1">
                        <PlusOutlined /> {{ t('record_expense') || 'Record Expense' }}
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <div class="row g-4 mb-4">
                <!-- STATS SUMMARY -->
                <div class="col-12 col-lg-3">
                    <div class="text-xs text-muted font-bold uppercase tracking-wider mb-3 px-1">{{ t('financial_summary') || 'Financial Summary' }}</div>
                    
                    <a-card class="stats-card border-0 shadow-sm mb-4" :body-style="{ padding: '24px' }">
                        <div class="d-flex align-items-center gap-3 mb-2 text-white opacity-75">
                            <DollarCircleOutlined class="fs-5" />
                            <span class="text-xs font-bold uppercase tracking-wider">{{ t('total_expense_page') || 'Total on this page' }}</span>
                        </div>
                        <div class="text-3xl font-black text-white">${{ totalExpenses }}</div>
                        <div class="mt-4 d-flex align-items-center gap-2 text-xs font-bold text-white opacity-75 uppercase tracking-tight">
                            <PieChartOutlined /> {{ t('tracked_by_categories') || 'Categorized distribution' }}
                        </div>
                    </a-card>

                    <a-card :bordered="false" class="shadow-sm rounded-4" :body-style="{ padding: '20px' }">
                        <div class="text-xs text-muted font-bold uppercase tracking-wider mb-4">{{ t('filters') }}</div>
                        <div class="vstack gap-3">
                            <div>
                                <div class="text-xs font-bold text-muted mb-2 uppercase">{{ t('search') }}</div>
                                <a-input v-model:value="searchFilter" :placeholder="t('search_expenses') || 'Search title...'" @pressEnter="handleSearch" size="large">
                                    <template #prefix><SearchOutlined class="text-muted" /></template>
                                </a-input>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-muted mb-2 uppercase">{{ t('category') }}</div>
                                <a-select v-model:value="categoryFilter" :placeholder="t('all_categories')" class="w-100" allowClear @change="handleSearch" size="large">
                                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                                </a-select>
                            </div>
                            <a-button type="primary" block @click="handleSearch" class="mt-2 rounded-4" size="large">
                                <FilterOutlined /> {{ t('apply_filters') }}
                            </a-button>
                        </div>
                    </a-card>
                </div>

                <!-- EXPENSE TABLE -->
                <div class="col-12 col-lg-9">
                    <div class="text-xs text-muted font-bold uppercase tracking-wider mb-3 px-1">{{ t('expense_records') || 'Expense Records' }}</div>
                    <a-card :bordered="false" :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm rounded-4">
                        <a-table 
                            :dataSource="expenses.data" 
                            :columns="columns" 
                            :pagination="false"
                            size="middle"
                            class="portal-table"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'title'">
                                    <div class="d-flex flex-column py-1">
                                        <span class="font-bold text-heading">{{ record.title }}</span>
                                        <span v-if="record.description" class="text-xs text-muted text-truncate" style="max-width: 300px;">{{ record.description }}</span>
                                    </div>
                                </template>
                                <template v-else-if="column.key === 'category'">
                                    <a-tag color="blue" class="m-0 rounded-pill px-3 font-bold text-xs uppercase">
                                        {{ record.category?.name }}
                                    </a-tag>
                                </template>
                                <template v-else-if="column.key === 'amount'">
                                    <span class="font-black text-danger fs-5">${{ parseFloat(record.amount).toLocaleString() }}</span>
                                </template>
                                <template v-else-if="column.key === 'date'">
                                    <div class="text-xs text-muted font-bold d-flex align-items-center gap-1">
                                        <CalendarOutlined class="text-xs" /> {{ dayjs(record.expense_date).format('DD MMM YYYY') }}
                                    </div>
                                </template>
                                <template v-else-if="column.key === 'actions'">
                                    <a-space>
                                        <BtnEdit @click="showEditExpense(record)" />
                                        <a-popconfirm :title="t('confirm_delete')" @confirm="deleteExpense(record.id)" placement="left">
                                            <BtnDelete />
                                        </a-popconfirm>
                                    </a-space>
                                </template>
                            </template>
                        </a-table>
                        
                        <div class="p-4 d-flex justify-content-end">
                            <a-pagination 
                                v-model:current="expenses.current_page" 
                                :total="expenses.total" 
                                :pageSize="expenses.per_page"
                                @change="(page) => router.get(route('educational.expenses.index'), { ...filters, page })"
                                size="small"
                                show-less-items
                            />
                        </div>
                    </a-card>
                </div>
            </div>
        </div>

        <!-- EXPENSE MODAL -->
        <a-modal 
            v-model:open="expenseModal.visible" 
            :title="expenseModal.editing ? t('edit_expense') : t('record_new_expense')" 
            @ok="submitExpense"
            :confirmLoading="form.processing"
            centered
            width="600px"
        >
            <a-form layout="vertical" class="mt-4">
                <a-form-item :label="t('expense_title')" required>
                    <a-input v-model:value="form.title" :placeholder="t('enter_expense_title')" class="rounded-3" size="large" />
                </a-form-item>
                <div class="row g-3">
                    <div class="col-6">
                        <a-form-item :label="t('amount_usd')" required>
                            <a-input-number v-model:value="form.amount" :min="0" :step="0.01" class="w-100 rounded-3" size="large">
                                <template #prefix>$</template>
                            </a-input-number>
                        </a-form-item>
                    </div>
                    <div class="col-6">
                        <a-form-item :label="t('expense_date')" required>
                            <a-date-picker v-model:value="form.expense_date" valueFormat="YYYY-MM-DD" class="w-100 rounded-3" size="large" />
                        </a-form-item>
                    </div>
                </div>
                <a-form-item :label="t('category')" required>
                    <a-select v-model:value="form.category_id" :placeholder="t('select_category')" class="w-100 rounded-3" size="large">
                        <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item :label="t('description')" class="mb-0">
                    <a-textarea v-model:value="form.description" :rows="3" :placeholder="t('additional_details')" class="rounded-3" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- CATEGORY MANAGEMENT MODAL -->
        <a-modal 
            v-model:open="categoryModal.visible" 
            :title="t('manage_expense_categories') || 'Manage Categories'" 
            :footer="null"
            centered
        >
            <a-form layout="vertical" @finish="submitCategory" class="mb-4">
                <div class="d-flex gap-2 align-items-end">
                    <a-form-item :label="t('new_category_name')" class="flex-grow-1 mb-0">
                        <a-input v-model:value="catForm.name" :placeholder="t('new_category_name')" size="large" />
                        <small class="text-danger" v-if="catForm.errors.name">{{ catForm.errors.name }}</small>
                    </a-form-item>
                    <a-button type="primary" html-type="submit" :loading="catForm.processing" size="large" class="d-flex align-items-center">
                        <PlusOutlined /> {{ t('add') }}
                    </a-button>
                </div>
            </a-form>

            <a-list size="small" bordered class="rounded-3 overflow-hidden">
                <a-list-item v-for="cat in categories" :key="cat.id">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-box" :style="{ background: token.colorFillAlter }">
                            <TagsOutlined />
                        </div>
                        <span class="font-bold text-heading">{{ cat.name }}</span>
                    </div>
                    <template #actions>
                        <a-popconfirm :title="t('confirm_delete')" @confirm="deleteCategory(cat.id)" placement="left">
                            <a-button type="text" danger size="small"><DeleteOutlined /></a-button>
                        </a-popconfirm>
                    </template>
                </a-list-item>
            </a-list>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 16px; }
.rounded-pill { border-radius: 9999px; }

.stats-card { 
    background: linear-gradient(135deg, v-bind('token.colorError'), v-bind('token.colorErrorActive'));
    border-radius: 20px; 
    transition: all 0.3s ease; 
    box-shadow: 0 8px 24px v-bind('token.colorError + "40"');
}

.stats-card:hover { transform: translateY(-4px); }

.portal-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: v-bind('token.colorTextDescription');
    border-bottom: 1px solid v-bind('token.colorBorderSecondary');
}

.icon-box {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: v-bind('token.colorTextDescription');
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>






