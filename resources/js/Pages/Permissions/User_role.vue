
<style scoped>
.modal-premium-header {
    margin: -24px -24px 24px -24px;
}

.section-title {
    font-size: 0.9rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.role-card {
    background: #fff;
    cursor: pointer;
}

.role-card:hover {
    border-color: #1890ff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.bg-primary-light {
    background-color: #e6f7ff;
}

.extra-small {
    font-size: 0.7rem;
}

:deep(.ant-modal-content) {
    border-radius: 12px;
    overflow: hidden;
    padding: 0;
}

:deep(.ant-modal-close) {
    top: 20px;
    right: 20px;
    color: #1d4ed8;
}

.role-selector-list::-webkit-scrollbar {
    width: 6px;
}

.role-selector-list::-webkit-scrollbar-thumb {
    background: #e2e8f0;
    border-radius: 10px;
}
</style>

<template>
    <AuthenticatedLayout :header-title="t('user_management')">

        <PageHeader
            :title="t('system_users')"
            :sub-title="t('manage_accounts_permissions')"
        >
            <template #extra v-if="hasPermission('system.monitor.edit')">
                <a-space>
                    <BtnCreate @click="openCreateModal" />
                    <BtnActivity @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>

        <a-table
            :data-source="users.data"
            :columns="columns"
            :pagination="paginationConfig"
            :loading="loading"
            @change="handleTableChange"
            row-key="id"
            bordered
            size="small"
            :scroll="{ x: 'max-content' }"
        >
            <!-- Highlight active-filter column title in blue -->
            <template #headerCell="{ column }">
                <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
                <span v-else-if="column.key === 'roles' && filters.role_filter?.length" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <!-- ── Custom Search Dropdown for Name / Email ── -->
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <a-input
                        ref="searchInput"
                        :placeholder="`Search ${column.title}`"
                        :value="selectedKeys[0]"
                        style="width: 200px; margin-bottom: 8px; display: block"
                        @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                        @pressEnter="handleSearchCustom(selectedKeys, confirm, column.dataIndex)"
                    />
                    <a-button
                        type="primary"
                        size="small"
                        style="width: 90px; margin-right: 8px"
                        @click="handleSearchCustom(selectedKeys, confirm, column.dataIndex)"
                    >
                        <template #icon><SearchOutlined /></template>
                        {{ t('search') }}
                    </a-button>
                    <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                        {{ t('reset') }}
                    </a-button>
                </div>
            </template>

            <!-- ── Custom Filter Icon ── -->
            <template #customFilterIcon="{ filtered, column }">
                <search-outlined
                    v-if="column.key === 'name'"
                    :style="{ color: filtered ? '#108ee9' : undefined }"
                />
                <filter-outlined
                    v-else-if="column.key === 'roles'"
                    :style="{ color: filtered ? '#108ee9' : undefined }"
                />
            </template>

            <!-- ── Body Cell Renderer ── -->
            <template #bodyCell="{ text, record, column, index }">

                <!-- Row number -->
                <template v-if="column.key === 'index'">
                    {{ (users.current_page - 1) * users.per_page + index + 1 }}
                </template>

                <!-- Avatar Column -->
                <template v-if="column.key === 'avatar'">
                    <AvatarTable
                        :avatar="record.avatar"
                        :name="record.name"
                        :is-online="activeUserIds.has(record.id)"
                        :last-seen-at="record.last_seen_at"
                      
                    />
                </template>

                <!-- User Name Column -->
                <template v-if="column.key === 'name'">
                    <div>
                        <!-- Highlighted name -->
                        <div class="fw-bold d-flex align-items-center gap-2">
                            <template v-if="filters.search">
                                <template
                                    v-for="(fragment, i) in record.name
                                        .toString()
                                        .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                                    :key="i"
                                >
                                    <mark
                                        v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                                        style="background-color: #ffc069; padding: 0"
                                    >{{ fragment }}</mark>
                                    <template v-else>{{ fragment }}</template>
                                </template>
                            </template>
                            <template v-else>{{ record.name }}</template>

                            <a-tooltip v-if="activeUserIds.has(record.id)" :title="t('user_is_online') || 'User is online'">
                                <a-tag color="success" class="!border-none !bg-emerald-500/10 !text-emerald-600 !px-2 !rounded-full !text-[9px] font-black uppercase tracking-tighter">
                                    <template #icon>
                                        <span class="inline-block w-1 h-1 rounded-full bg-emerald-500 animate-pulse mr-1 mb-0.5"></span>
                                    </template>
                                    Online
                                </a-tag>
                            </a-tooltip>
                        </div>
                        
                        <!-- Last Active Ant Design Tag -->
                        <template v-if="!activeUserIds.has(record.id) && record.last_seen_at">
                            <a-tag :bordered="false" class="!bg-slate-100 dark:!bg-white/5 !text-slate-500 !px-2 !rounded-full !text-[9px] font-medium mt-1">
                          
                                {{ t('active') || 'Active' }} {{ dayjs(record.last_seen_at).fromNow() }}
                                <!-- Reactive key to force update -->
                                <span v-show="false">{{ currentTime }}</span>
                            </a-tag>
                        </template>
                    </div>
                </template>

                <!-- Email Column -->
                <template v-if="column.key === 'email'">
                    <a-typography-text type="secondary" class="text-[12px]">
                        <template v-if="filters.search">
                            <template
                                v-for="(fragment, i) in record.email
                                    .toString()
                                    .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                                :key="i"
                            >
                                <mark
                                    v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                                    style="background-color: #ffc069; padding: 0"
                                >{{ fragment }}</mark>
                                <template v-else>{{ fragment }}</template>
                            </template>
                        </template>
                        <template v-else>{{ record.email }}</template>
                    </a-typography-text>
                </template>

                <!-- Khmer Name -->
                <template v-if="column.key === 'khmer_name'">
                    {{ record.last_name || record.first_name ? `${record.last_name || ''} ${record.first_name || ''}`.trim() : '-' }}
                </template>

                <!-- Latin Name -->
                <template v-if="column.key === 'latin_name'">
                    {{ record.latin_last_name || record.latin_first_name ? `${record.latin_last_name || ''} ${record.latin_first_name || ''}`.trim() : '-' }}
                </template>

                <!-- Gender -->
                <template v-if="column.key === 'gender'">
                    <a-tag v-if="record.gender" :color="record.gender === 'female' ? 'pink' : 'blue'" class="rounded-pill m-0">
                        {{ record.gender.toUpperCase() }}
                    </a-tag>
                    <span v-else>-</span>
                </template>

                <!-- Email Verification Column -->
                <template v-if="column.key === 'email_verified_at'">
                    <a-tooltip v-if="record.email_verified_at" :title="dayjs(record.email_verified_at).format('YYYY-MM-DD HH:mm:ss')">
                        <a-tag color="success" class="rounded-pill">
                            <template #icon><check-circle-outlined /></template>
                            Verified
                        </a-tag>
                    </a-tooltip>
                    <a-tag v-else color="error" class="rounded-pill">
                        <template #icon><close-circle-outlined /></template>
                        Unverified

                  

                    </a-tag>

                                <a-popconfirm
                            v-if="!record.email_verified_at"
                            :title="t('msg_verify_email_confirm') || 'Are you sure you want to verify this email?'"
                            @confirm="verifyEmail(record.id)"
                            :ok-text="t('verify') || 'Verify'"
                            :cancel-text="t('cancel') || 'Cancel'"
                        >
                            <a-tooltip :title="t('verify_email') || 'Verify Email'">
                                <a-button type="text" shape="circle" size="small" class="text-success">
                                    <template #icon><SafetyCertificateOutlined /></template>
                                </a-button>
                            </a-tooltip>
                        </a-popconfirm>

                </template>

                <!-- Roles column -->
                <template v-if="column.key === 'roles'">
                    <div class="d-flex flex-wrap gap-1">
                        <a-tag
                            v-for="role in record.roles"
                            :key="role.id"
                            :color="role.color"
                            class="rounded-pill border-0 d-flex align-items-center"
                        >
                            {{ role.display_name || role.name }}
                        </a-tag>
                        <a-typography-text v-if="!record.roles?.length" type="secondary" class="!text-xs !italic">
                            {{ t('no_role_assigned') }}
                        </a-typography-text>
                    </div>
                </template>
                                <template v-if="column.key === 'department'">


                      <a-tooltip :title="t('edit_account') || 'Edit Account'">
                            <a-button type="text" shape="circle" size="small" @click="openEditModal(record)">
                                                            {{ record.department_name?? '' }}
    <template #icon><EditOutlined /></template>
                            </a-button>
                        </a-tooltip>
                    
                      

                     

                                        </template>


                <!-- Connection Column -->
                <template v-if="column.key === 'connection'">
                    <Link v-if="record.teacher_id" :href="`/teachers/${record.teacher_id}`">
                        <a-tag color="purple" class="rounded-pill m-0 cursor-pointer hover:opacity-80 transition-opacity">
                            Teacher
                        </a-tag>
                    </Link>
                    <Link v-else-if="record.student_id" :href="`/students/${record.student_id}`">
                        <a-tag color="blue" class="rounded-pill m-0 cursor-pointer hover:opacity-80 transition-opacity">
                            Student
                        </a-tag>
                    </Link>
                    <a-typography-text v-else type="secondary" class="!text-xs">
                        Other
                    </a-typography-text>
                </template>

                <!-- Created date -->
                <template v-if="column.key === 'created_at'">
                    <a-typography-text class="!text-xs">{{ dayjs(text).format('DD MMM YYYY') }}</a-typography-text>
                </template>

                <!-- Actions -->
                <template v-if="column.key === 'action'">
                    <a-space v-if="hasPermission('system.monitor.edit')">
                  
                        
                  

                        <a-tooltip :title="record.user_information_id ? t('edit_profile') : t('add_profile')">
                            <a-button type="text" shape="circle" size="small" 
                                @click="record.user_information_id 
                                    ? openUserInfoDrawer(record.user_information_id, 'update') 
                                    : openUserInfoDrawer(record.id, 'create')">
                                <template #icon>
                                    <IdcardOutlined v-if="record.user_information_id" />
                                    <PlusCircleOutlined v-else class="text-success" />
                                </template>
                            </a-button>
                        </a-tooltip>

                 

                       
                        <BtnView   @click="viewUser(record.id)"/>
                        <a-tooltip :title="t('edit_role')">
                            <BtnEdit @click="openRoleModal(record)" />
                        </a-tooltip>

                        <a-popconfirm
                            :title="t('msg_delete_user_confirm')"
                            @confirm="deleteUser(record.id)"
                            :ok-text="t('delete')"
                            :cancel-text="t('cancel')"
                        >
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>

            </template>
        </a-table>

        <!-- ── Create User Drawer ── -->
        <a-drawer v-model:open="createModalVisible" placement="right"
            :confirmLoading="createForm.processing" width="600px">
            <template #title>
                <div>
                    <h4 class="mb-1 text-primary fw-bold">{{ t('create_new_user') }}</h4>
                    <p class="mb-0 text-muted small fw-normal">{{ t('fill_in_details_and_assign_initial_roles') || 'Provide user account details and select starting permissions.' }}</p>
                </div>
            </template>

            <template #footer>
                <div class="d-flex justify-content-end gap-2 px-3 py-2">
                    <a-button size="large" @click="createModalVisible = false">{{ t('cancel') || 'Cancel' }}</a-button>
                    <a-button type="primary" size="large" @click="submitCreate" :loading="createForm.processing" class="px-5">
                        {{ t('create') || 'Create' }}
                    </a-button>
                </div>
            </template>

            <a-form layout="vertical" class="px-2">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('name')" required>
                            <a-input v-model:value="createForm.name" :placeholder="t('ph_full_name')" size="large" />
                            <small class="text-danger" v-if="createForm.errors.name">{{ createForm.errors.name }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('email')" required>
                            <a-input v-model:value="createForm.email" placeholder="example@mail.com" size="large" />
                            <small class="text-danger" v-if="createForm.errors.email">{{ createForm.errors.email }}</small>
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item :label="t('sex') || 'Gender'">
                            <a-radio-group v-model:value="createForm.sex" button-style="solid" class="w-100 d-flex">
                                <a-radio-button value="male" class="flex-fill text-center">{{ t('male') || 'Male' }}</a-radio-button>
                                <a-radio-button value="female" class="flex-fill text-center">{{ t('female') || 'Female' }}</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('dob') || 'Date of Birth'">
                            <a-date-picker v-model:value="createForm.dob" class="w-100" size="large" value-format="YYYY-MM-DD" :placeholder="t('ph_select_date') || 'Select date'" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('department') || 'Department'">
                            <a-select v-model:value="createForm.department_id" :placeholder="t('select_department') || 'Select Department'" allow-clear size="large">
                                <a-select-option v-for="dept in departments" :key="dept.id" :value="dept.id">{{ dept.name }}</a-select-option>
                            </a-select>
                            <small class="text-danger" v-if="createForm.errors.department_id">{{ createForm.errors.department_id }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('password')" required>
                            <a-input-password v-model:value="createForm.password" :placeholder="t('ph_password_min')" size="large" />
                            <small class="text-danger" v-if="createForm.errors.password">{{ createForm.errors.password }}</small>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-divider orientation="left">
                    <a-space><SafetyCertificateOutlined class="text-primary" /> <span class="small text-muted fw-bold">{{ t('set_initial_role') }}</span></a-space>
                </a-divider>

                <div class="role-selection-grid" style="max-height: 400px; overflow-y: auto; padding: 4px;">
                    <a-row :gutter="[12, 12]">
                        <a-col :span="12" v-for="role in allRoles" :key="role.id">
                            <a-card 
                                size="small" 
                                class="role-option-card transition-all cursor-pointer shadow-sm"
                                :class="{ 'border-primary': createForm.roles.includes(role.id) }"
                                @click="toggleRoleInCreate(!createForm.roles.includes(role.id), role.id)"
                            >
                                <a-row type="flex" justify="space-between" align="middle">
                                    <a-col>
                                        <a-space size="small">
                                            <a-avatar size="small" :style="{ backgroundColor: role.color }">
                                                {{ role.name?.charAt(0).toUpperCase() }}
                                            </a-avatar>
                                            <span class="small fw-bold text-dark">{{ role.display_name || role.name }}</span>
                                        </a-space>
                                    </a-col>
                                    <a-col @click.stop>
                                        <a-switch
                                            size="small"
                                            :checked="createForm.roles.includes(role.id)"
                                            @change="(checked) => toggleRoleInCreate(checked, role.id)"
                                        />
                                    </a-col>
                                </a-row>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>
            </a-form>
        </a-drawer>

        <!-- ── Edit User Drawer ── -->
        <a-drawer v-model:open="editModalVisible" placement="right"
            :confirmLoading="editForm.processing" width="600px">
            <template #title>
                <div>
                    <h4 class="mb-1 text-primary fw-bold">{{ t('edit_user_account') || 'Edit User Account' }}</h4>
                    <p class="mb-0 text-muted small fw-normal">{{ t('update_user_basic_info') || 'Update user name, email, and security settings.' }}</p>
                </div>
            </template>

            <template #footer>
                <div class="d-flex justify-content-end gap-2 px-3 py-2">
                    <a-button size="large" @click="editModalVisible = false">{{ t('cancel') || 'Cancel' }}</a-button>
                    <a-button type="primary" size="large" @click="submitEdit" :loading="editForm.processing" class="px-5">
                        {{ t('save_changes') || 'Save Changes' }}
                    </a-button>
                </div>
            </template>

            <a-form layout="vertical" class="px-2">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('name')" required>
                            <a-input v-model:value="editForm.name" :placeholder="t('ph_full_name')" size="large" />
                            <small class="text-danger" v-if="editForm.errors.name">{{ editForm.errors.name }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('email')" required>
                            <a-input v-model:value="editForm.email" placeholder="example@mail.com" size="large" />
                            <small class="text-danger" v-if="editForm.errors.email">{{ editForm.errors.email }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('department') || 'Department'">
                            <a-select v-model:value="editForm.department_id" :placeholder="t('select_department') || 'Select Department'" allow-clear size="large">
                                <a-select-option v-for="dept in departments" :key="dept.id" :value="dept.id">{{ dept.name }}</a-select-option>
                            </a-select>
                            <small class="text-danger" v-if="editForm.errors.department_id">{{ editForm.errors.department_id }}</small>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('password')">
                            <a-input-password v-model:value="editForm.password" :placeholder="t('ph_password_optional') || 'Leave blank to keep current password'" size="large" />
                            <small class="text-danger" v-if="editForm.errors.password">{{ editForm.errors.password }}</small>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-drawer>

        <!-- ── Edit Roles Drawer ── -->
        <a-drawer v-model:open="roleModalVisible" placement="right"
            :confirmLoading="roleForm.processing" width="600px">
            <template #title>
                <a-row type="flex" align="middle" :gutter="16">

                    <a-col v-if="selectedUser">
                        <AvatarTable
                            :avatar="selectedUser.avatar"
                            :name="selectedUser.name"
                          
                        />
                    </a-col>
                    
                    <a-col v-if="selectedUser">
                        <h5 class="mb-0 fw-bold text-dark">{{ selectedUser.name }}</h5>
                        <p class="mb-0 text-muted small"><MailOutlined class="me-1"/>{{ selectedUser.email }}</p>
                    </a-col>
                </a-row>
            </template>

            <template #footer>
                <div class="d-flex justify-content-end gap-2 px-3 py-2">
                    <a-button size="large" @click="roleModalVisible = false">{{ t('cancel') || 'Cancel' }}</a-button>
                    <a-button type="primary" size="large" @click="submitRoles" :loading="roleForm.processing" class="px-5">
                        {{ t('save_changes') || 'Save Changes' }}
                    </a-button>
                </div>
            </template>

            <div class="px-4 pb-4">
                
                <a-row type="flex" justify="space-between" align="middle" class="mb-3">
                    <a-col>
                        <a-typography-paragraph class="!mb-0 !font-bold !uppercase !tracking-wider !text-xs">
                            <SafetyCertificateOutlined class="me-2"/>{{ t('manage_user_roles') }}
                        </a-typography-paragraph>
                    </a-col>
                    <a-col>
                        <a-tag color="processing" class="rounded-pill">{{ roleForm.roles.length }} {{ t('roles_selected') || 'Roles Selected' }}</a-tag>
                    </a-col>
                </a-row>

                <div class="role-selector-list" style="max-height: 550px; overflow-y: auto;">
                    <a-row :gutter="[0, 12]">
                        <a-col :span="24" v-for="role in allRoles" :key="role.id">
                            <a-card 
                                size="small" 
                                class="role-card-item transition-all hover-shadow-sm cursor-pointer"
                                :class="{ 'border-primary': roleForm.roles.includes(role.id) }"
                                :style="{ backgroundColor: roleForm.roles.includes(role.id) ? 'rgba(24, 144, 255, 0.05)' : '' }"
                                @click="handleRoleSwitch(!roleForm.roles.includes(role.id), role.id)"
                            >
                                <a-row type="flex" justify="space-between" align="middle">
                                    <a-col>
                                        <a-space size="middle">
                                            <a-avatar size="large" :style="{ backgroundColor: role.color }" class="shadow-sm">
                                                {{ role.name?.charAt(0).toUpperCase() }}
                                            </a-avatar>
                                            <div class="d-flex flex-column">
                                                <span class="fw-bold text-dark">{{ role.display_name || role.name }}</span>
                                            </div>
                                        </a-space>
                                    </a-col>
                                    <a-col @click.stop>
                                        <a-switch
                                            :checked="roleForm.roles.includes(role.id)"
                                            @change="(checked) => handleRoleSwitch(checked, role.id)"
                                        />
                                    </a-col>
                                </a-row>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>
            </div>
        </a-drawer>


        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('activity_log_user_management')"
            placement="right"
            width="min(100vw, 900px)"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('msg_no_activity_recorded')" />
        </a-drawer>
        
        <a-drawer v-model:open="showUserInfoDrawer" width="min(100vw, 520px)" destroy-on-close>
            <UserInformationForm 
                v-if="showUserInfoDrawer" 
                :user-information-id="userInfoMode === 'update' ? selectedUserInfoId : null" 
                :user-id="userInfoMode === 'create' ? selectedUserInfoId : null"
                :mode="userInfoMode"
                @cancel="showUserInfoDrawer = false" 
                @updatesuccess="updatesuccess" 
            />
        </a-drawer>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed, onMounted, onUnmounted } from 'vue';
    import { router, useForm, Link } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import { message } from 'ant-design-vue';
    import { useI18n } from 'vue-i18n';
    import dayjs from 'dayjs';
    import relativeTime from 'dayjs/plugin/relativeTime';
    dayjs.extend(relativeTime);
    import {
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
        SearchOutlined,
        FilterOutlined,
        CheckCircleOutlined,
        CloseCircleOutlined,
        EyeOutlined,
        UserOutlined,
        SafetyCertificateOutlined,
        ThunderboltOutlined,
        ReadOutlined,
        TeamOutlined,
        GlobalOutlined,
        IdcardOutlined,
        BankOutlined,
        StarOutlined,
        MailOutlined
    } from '@ant-design/icons-vue';

    // Components
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
    import AvatarTable from '@/Pages/components/AvatarTable.vue';
    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue';
    import { usePermission } from '@/Pages/Permissions/usePermission';

    const { hasPermission } = usePermission();

    const props = defineProps({
        users: Object,
        allRoles: Array,
        departments: Array,
        filters: Object,
        activities: Array
    });

    const { t } = useI18n();
    const loading = ref(false);
    const searchInput = ref(null);
    const createModalVisible = ref(false);
    const editModalVisible = ref(false);
    const roleModalVisible = ref(false);
    const activityDrawer = ref(false);
    const selectedUser = ref(null);
    const showUserInfoDrawer = ref(false);
    const selectedUserInfoId = ref(null);
    const userInfoMode = ref('update');

    // ── Real-time Active Users ────────────────────────────────
    const activeUserIds = ref(new Set());
    const currentTime = ref(Date.now());
    let presenceChannel = null;
    let timeTicker = null;

    onMounted(() => {
        if (window.Echo) {
            // Listen to global online status
            presenceChannel = window.Echo.join(`presence.online`)
                .here((users) => {
                    users.forEach(u => activeUserIds.value.add(u.id));
                })
                .joining((user) => {
                    activeUserIds.value.add(user.id);
                })
                .leaving((user) => {
                    activeUserIds.value.delete(user.id);
                });
        }

        // Ticker to force relative time updates every minute
        timeTicker = setInterval(() => {
            currentTime.value = Date.now();
        }, 60000);
    });

    onUnmounted(() => {
        if (presenceChannel) {
            window.Echo.leave(`presence.online`);
        }
        if (timeTicker) clearInterval(timeTicker);
    });

    const createForm = useForm({
        name: '', email: '', password: '', dob: '', sex: 'male', roles: [], department_id: null
    });

    const editForm = useForm({
        name: '', email: '', password: '', department_id: null
    });

    const roleForm = useForm({
        roles: []
    });

    // ── Columns definition ──────────────────────────────────────
    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            width: '60px',
            align: 'center',
        },
        {
            title: '',
            key: 'avatar',
            width: '70px',
            align: 'center',
        },
        {
            title: t('user'),
            key: 'name',
            dataIndex: 'name',
            sorter: true,
            customFilterDropdown: true,
            defaultSortOrder: props.filters.sort_field === 'name'
                ? (props.filters.sort_order === 'asc' ? 'ascend' : 'descend')
                : null,
        },
        {
            title: t('email') || 'Email',
            key: 'email',
            dataIndex: 'email',
            sorter: true,
            customFilterDropdown: true,
            defaultSortOrder: props.filters.sort_field === 'email'
                ? (props.filters.sort_order === 'asc' ? 'ascend' : 'descend')
                : null,
        },
        {
            title: 'Verification',
            key: 'email_verified_at',
            align: 'center',
            width: '130px',
        },
        {
            title: t('khmer_name') || 'ឈ្មោះ',
            key: 'khmer_name',
        },
        {
            title: t('latin_name') || 'ឈ្មោះឡាទីន',
            key: 'latin_name',
        },
        {
            title: t('gender') || 'ភេទ',
            key: 'gender',
            align: 'center',
        },
        {
            title: t('role'),
            key: 'roles',
            filters: props.allRoles.map(r => ({ text: r.display_name || r.name, value: r.id })),
            filteredValue: props.filters.role_filter
                ? (Array.isArray(props.filters.role_filter) ? props.filters.role_filter : [props.filters.role_filter])
                : null,
            filterMultiple: true,
        },
        {
            title: t('department') || 'Department',
            key: 'department',
            dataIndex: 'department_name',
        },
        {
            title: t('connection') || 'Connection',
            key: 'connection',
            align: 'center',
            width: '100px',
        },
        {
            title: t('created_date'),
            dataIndex: 'created_at',
            key: 'created_at',
            sorter: true,
            defaultSortOrder: props.filters.sort_field === 'created_at'
                ? (props.filters.sort_order === 'asc' ? 'ascend' : 'descend')
                : null,
        },
        ...(hasPermission('system.monitor.edit') ? [{
            title: t('actions'),
            key: 'action',
            align: 'center',
            width: '120px',
        }] : []),
    ]);

    // ── Pagination ──────────────────────────────────────────────
    const paginationConfig = computed(() => ({
        total: props.users.total,
        current: props.users.current_page,
        pageSize: props.users.per_page,
        showSizeChanger: false,
        showTotal: (total) => t('total_users', { total }),
    }));

    // ── Search (custom column dropdown) ───────────────────────
    const handleSearchCustom = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(route('users.index'), { 
            ...props.filters, 
            search: selectedKeys[0] ?? null,
            page: 1 
        }, { preserveState: true, replace: true });
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(route('users.index'), { 
            ...props.filters, 
            search: null,
            page: 1 
        }, { preserveState: true, replace: true });
    };

    // ── Table Change (pagination + built-in role filter + sorter) ──
    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(route('users.index'), {
            page: pagination.current,
            search: props.filters.search,
            role_filter: tableFilters.roles ?? null,
            sort_field: sorter.field ?? null,
            sort_order: sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null),
        }, {
            preserveState: true,
            replace: true,
            onStart:  () => loading.value = true,
            onFinish: () => loading.value = false,
        });
    };

    // ── Role toggle helpers ────────────────────────────────────
    const toggleRoleInCreate = (checked, roleId) => {
        if (checked) createForm.roles.push(roleId);
        else createForm.roles = createForm.roles.filter(id => id !== roleId);
    };

    const handleRoleSwitch = (checked, roleId) => {
        if (checked) {
            if (!roleForm.roles.includes(roleId)) roleForm.roles.push(roleId);
        } else {
            roleForm.roles = roleForm.roles.filter(id => id !== roleId);
        }
    };

    // ── Modal methods ──────────────────────────────────────────
    const openCreateModal = () => {
        createForm.reset();
        createModalVisible.value = true;
    };

    const submitCreate = () => {
        createForm.post(route('users.store'), {
            onSuccess: () => {
                createModalVisible.value = false;
                message.success(t('msg_user_created_successfully'));
            }
        });
    };

    const openEditModal = (user) => {
        selectedUser.value = user;
        editForm.name = user.name;
        editForm.email = user.email;
        editForm.password = '';
        editForm.department_id = user.department_id || null;
        editForm.clearErrors();
        editModalVisible.value = true;
    };

    const submitEdit = () => {
        editForm.put(route('users.update', selectedUser.value.id), {
            onSuccess: () => {
                editModalVisible.value = false;
                message.success(t('msg_user_updated_successfully') || 'User updated successfully');
            }
        });
    };

    const openRoleModal = (user) => {
        selectedUser.value = user;
        roleForm.roles = user.roles.map(r => r.id);
        roleModalVisible.value = true;
    };

    const submitRoles = () => {
        roleForm.put(route('users.updateRoles', selectedUser.value.id), {
            onSuccess: () => {
                roleModalVisible.value = false;
                message.success(t('msg_permissions_updated_successfully'));
            }
        });
    };

    const deleteUser = (id) => {
        router.delete(route('users.destroy', id), {
            onSuccess: () => message.success(t('msg_user_deleted_successfully'))
        });
    };

    const viewUser = (id) => {
        router.visit(route('users.show', id));
    };

    const verifyEmail = (id) => {
        router.post(route('users.verifyEmail', id), {}, {
            onSuccess: () => message.success(t('msg_email_verified_successfully') || 'Email verified successfully')
        });
    };

    const getRoleColor = (name) => {
        const colors = { 'Admin': 'blue', 'Super-Admin': 'red', 'Manager': 'purple' };
        return colors[name] || 'orange';
    };

    const openUserInfoDrawer = (id, mode = 'update') => {
        selectedUserInfoId.value = id;
        userInfoMode.value = mode;
        showUserInfoDrawer.value = true;
    };

    const updatesuccess = () => {
        showUserInfoDrawer.value = false;
        message.success(t('msg_profile_updated_successfully') || 'Profile updated successfully');
        router.reload({ preserveScroll: true });
    };


</script>






