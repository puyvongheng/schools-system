<template>
        <PageHeader 
            :title="t('activity_logs')" 
            :sub-title="t('monitor_system_changes_and_user_actions')"
        >
            <template #extra>
                <a-button @click="resetFilters">
                    <template #icon><ReloadOutlined /></template>
                    {{ t('reset_filters') }}
                </a-button>
            </template>
        </PageHeader>

        <!-- Filter Area -->
            <a-form layout="vertical" class="user-select-none">
                <a-row :gutter="[16, 16]">
                    <a-col :span="24" :md="6">
                        <a-form-item :label="t('user_email')">
                            <a-input v-model:value="filterForm.email" :placeholder="t('ph_search_email')" allow-clear @change="debouncedSearch" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24" :md="4">
                        <a-form-item :label="t('log_name')">
                            <a-select v-model:value="filterForm.log_name" allow-clear :placeholder="t('all_logs')" @change="handleSearch">
                                <a-select-option v-for="name in logNames" :key="name" :value="name">{{ translateLogName(name) }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24" :md="4">
                        <a-form-item :label="t('event')">
                            <a-select v-model:value="filterForm.event" allow-clear :placeholder="t('all_events')" @change="handleSearch">
                                <a-select-option v-for="ev in events" :key="ev" :value="ev">{{ translateEvent(ev) }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24" :md="10">
                        <a-form-item :label="t('date_range')">
                            <a-range-picker v-model:value="dateRange" style="width: 100%" @change="handleDateChange" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-collapse ghost expand-icon-position="right">
                    <a-collapse-panel key="advanced" :header="t('advanced_filters')">
                        <a-row :gutter="16">
                            <a-col :span="24" :md="8">
                                <a-form-item :label="t('subject_type')">
                                    <a-input v-model:value="filterForm.subject_type" :placeholder="t('subject_type_placeholder')" allow-clear @change="debouncedSearch" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="24" :md="8">
                                <a-form-item :label="t('causer_type')">
                                    <a-input v-model:value="filterForm.causer_type" :placeholder="t('causer_type_placeholder')" allow-clear @change="debouncedSearch" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-collapse-panel>
                </a-collapse>
            </a-form>

        <!-- Table Area -->
            <a-table
                :columns="columns"
                :data-source="activities.data"
                :pagination="paginationConfig"
                :loading="loading"
                @change="handleTableChange"
                size="small"
                :scroll="{ x: 'max-content' }"
            >
                <template #bodyCell="{ column, text, record }">
                    <!-- Log Name -->
                    <template v-if="column.key === 'log_name'">
                        <a-tag :color="getLogColor(text)">{{ translateLogName(text) }}</a-tag>
                    </template>

                    <!-- Event -->
                    <template v-if="column.key === 'event'">
                        <a-tag :color="getEventColor(text)">{{ translateEvent(text) }}</a-tag>
                    </template>

                    <!-- Causer -->
                    <template v-if="column.key === 'causer_name'">
                        <Link v-if="record.causer_id" :href="`/users/${record.causer_id}`" class="text-inherit text-decoration-none hover:text-blue-600">
                            <AvatarTable 
                                :avatar="record.causer_avatar" 
                                :name="text === 'System' ? t('system') || 'ប្រព័ន្ធ' : text" 
                                :subtitle="record.causer_email" 
                            />
                        </Link>

                        <AvatarTable 
                            v-else
                            :avatar="record.causer_avatar" 
                            :name="text === 'System' ? t('system') || 'ប្រព័ន្ធ' : text" 
                            :subtitle="record.causer_email" 
                        />
                    </template>

                    <!-- Subject Info -->
                    <template v-if="column.key === 'subject_type'">

                    <Link v-if="record.subject_id" :href="`/users/${record.subject_id}`"
                        class="text-inherit text-decoration-none hover:text-blue-600">
                        <AvatarTable :avatar="record.subject_avatar" :name="translateSubjectType(text)" :subtitle="record.subject_email" />
                    </Link>


                        <div class="d-flex align-items-center gap-1">
                            <span class="small text-muted">{{ translateSubjectType(text) }}</span>
                            <span class="fw-bold">#{{ record.subject_id }}</span>
                        </div>
                    </template>

                    <!-- Description & Details -->
                    <template v-if="column.key === 'description'">
                        <div class="d-flex flex-column gap-1">
                            <span>{{ text }}</span>
                            <a-popover :title="t('change_details')" trigger="hover" v-if="hasProperties(record.properties)">
                                <template #content>
                                    <pre class="json-preview">{{ JSON.stringify(record.properties, null, 2) }}</pre>
                                </template>
                                <a-button type="link" size="small" class="p-0 text-start">
                                    <template #icon><InfoCircleOutlined /></template>
                                    {{ t('view_changes') }}
                                </a-button>
                            </a-popover>
                        </div>
                    </template>

                    <!-- Action -->
                    <template v-if="column.key === 'action'">
                        <a-popconfirm
                            :title="t('msg_delete_activity_confirm')"
                            @confirm="deleteActivity(record.id)"
                        >
                            <a-button type="text" danger shape="circle" size="small">
                                <template #icon><DeleteOutlined /></template>
                            </a-button>
                        </a-popconfirm>
                    </template>
                </template>
            </a-table>
</template>

<script setup>
    import { ref, watch, computed } from 'vue';
    import { useI18n } from 'vue-i18n';
    import { router, Link } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import AvatarTable from '@/Pages/components/AvatarTable.vue';
    import { 
        SearchOutlined, 
        ReloadOutlined, 
        DeleteOutlined,
        InfoCircleOutlined,
        FilterOutlined
    } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';
    import debounce from 'lodash/debounce';

    const props = defineProps({
        activities: Object,
        filters: Object,
        logNames: Array,
        events: Array
    });

    const { t } = useI18n();
    const loading = ref(false);

    const translateEvent = (event) => {
        if (!event) return '';
        const lowerEvent = event.toLowerCase();
        switch (lowerEvent) {
            case 'login': return t('event_login') || 'ចូលប្រើប្រាស់';
            case 'logout': return t('event_logout') || 'ចាកចេញ';
            case 'created': return t('event_created') || 'បានបង្កើត';
            case 'updated': return t('event_updated') || 'បានកែប្រែ';
            case 'deleted': return t('event_deleted') || 'បានលុប';
            default: return event.toUpperCase();
        }
    };

    const translateLogName = (name) => {
        if (!name) return '';
        const lowerName = name.toLowerCase();
        switch (lowerName) {
            case 'user_management': return t('log_user_management') || 'គ្រប់គ្រងអ្នកប្រើប្រាស់';
            case 'user_login': return t('log_user_login') || 'ការចូលប្រើប្រាស់';
            case 'default': return t('log_default') || 'លំនាំដើម';
            case 'academic_years': return t('academic_years') || 'ឆ្នាំសិក្សា';
            case 'semesters': return t('semesters') || 'ឆមាស';
            case 'subjects': return t('subjects') || 'មុខវិជ្ជា';
            case 'roles': return t('roles') || 'តួនាទី';
            case 'permissions': return t('permissions') || 'សិទ្ធិ';
            case 'curriculums': return t('curriculum') || 'កម្មវិធីសិក្សា';
            case 'teachers': return t('teachers') || 'គ្រូ';
            case 'students': return t('students') || 'សិស្ស';
            default: return name;
        }
    };

    const translateSubjectType = (type) => {
        if (!type) return '';
        const lowerType = type.toLowerCase();
        switch (lowerType) {
            case 'user': return t('user_label') || 'អ្នកប្រើប្រាស់';
            case 'student': return t('student') || 'សិស្ស';
            case 'teacher': return t('teacher_label') || 'គ្រូបង្រៀន';
            case 'role': return t('role') || 'តួនាទី';
            case 'permission': return t('permission') || 'សិទ្ធិ';
            case 'subject': return t('subject') || 'មុខវិជ្ជា';
            default: return type;
        }
    };

    const filterForm = ref({
        email: props.filters.email || '',
        event: props.filters.event || null,
        log_name: props.filters.log_name || null,
        subject_type: props.filters.subject_type || '',
        causer_type: props.filters.causer_type || '',
    });

    const dateRange = ref(
        props.filters.date_range 
            ? [dayjs(props.filters.date_range[0]), dayjs(props.filters.date_range[1])] 
            : []
    );

    const columns = [
        { title: t('date_time'), dataIndex: 'created_at', key: 'created_at', width: '160px' },
        { title: t('log_name'), dataIndex: 'log_name', key: 'log_name', width: '120px' },
        { title: t('event'), dataIndex: 'event', key: 'event', width: '100px' },
        { title: t('causer'), dataIndex: 'causer_name', key: 'causer_name' },
        { title: t('subject'), dataIndex: 'subject_type', key: 'subject_type' },
        { title: t('description'), dataIndex: 'description', key: 'description', width: '300px' },
        { title: '', key: 'action', width: '60px', align: 'center' },
    ];

    const paginationConfig = computed(() => ({
        total: props.activities.total,
        current: props.activities.current_page,
        pageSize: props.activities.per_page,
        showSizeChanger: false,
    }));

    const handleSearch = () => {
        loading.value = true;
        const params = { ...filterForm.value };
        if (dateRange.value?.length === 2) {
            params.date_range = [
                dateRange.value[0].startOf('day').format('Y-m-d H:i:s'),
                dateRange.value[1].endOf('day').format('Y-m-d H:i:s')
            ];
        }

        router.get(route('system.activities.index'), params, {
            preserveState: true,
            replace: true,
            onFinish: () => loading.value = false
        });
    };

    const debouncedSearch = debounce(handleSearch, 500);

    const handleDateChange = (dates) => {
        dateRange.value = dates;
        handleSearch();
    };

    const handleTableChange = (pagination) => {
        loading.value = true;
        router.get(route('system.activities.index'), {
            ...props.filters,
            page: pagination.current
        }, {
            preserveState: true,
            onFinish: () => loading.value = false
        });
    };

    const resetFilters = () => {
        filterForm.value = { email: '', event: null, log_name: null, subject_type: '', causer_type: '' };
        dateRange.value = [];
        handleSearch();
    };

    const deleteActivity = (id) => {
        router.delete(route('activities.destroy', id), {
            preserveScroll: true
        });
    };

    const hasProperties = (props) => {
        return props && Object.keys(props).length > 0;
    };

    const getLogColor = (name) => {
        const colors = { 'user_management': 'blue', 'user_login': 'cyan', 'default': 'orange' };
        return colors[name] || 'blue';
    };

    const getEventColor = (event) => {
        const colors = { 
            'login': 'success', 
            'logout': 'warning', 
            'created': 'processing', 
            'updated': 'warning', 
            'deleted': 'error' 
        };
        return colors[event] || 'default';
    };
</script>

<style scoped>
    .json-preview {
        background: #1e1e1e;
        color: #dcdcdc;
        padding: 12px;
        border-radius: 6px;
        font-family: 'Consolas', monospace;
        font-size: 11px;
        max-width: 400px;
        max-height: 300px;
        overflow: auto;
        margin: 0;
    }

    .extra-small {
        font-size: 10px;
    }
</style>






