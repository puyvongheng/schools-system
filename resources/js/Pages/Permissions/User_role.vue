
<template>

        <PageHeader
            :title="t('system_users')"
            :sub-title="`${t('manage_accounts_permissions')} (Your Max Level: ${myMaxLevel})`"
        >
            <template #extra v-if="hasPermission('system.users.create')">
                <a-space>
                    <BtnCreate @click="openCreateModal" />
                    <A_log :activities="activities" />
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
                        :last-seen-at="lastSeenOverrides[record.id] || record.last_seen_at"
                      
                    />
                    <!-- <pre> {{record}}</pre> -->
                </template>

        
                <!-- Email Column -->
                <template v-if="column.key === 'email'">
                    <a-typography-paragraph :copyable="{ tooltip: false }" class="mb-0">
                        {{ record.email }}
                    </a-typography-paragraph>
                </template>

                <!-- Verified Status Column -->
                <template v-if="column.key === 'verified'">
                    <a-popconfirm
                        v-if="record.email_verified_at"
                        :title="t('msg_unverify_email_confirm') || 'Are you sure you want to unverify this email?'"
                        @confirm="verifyEmail(record.id)"
                        :ok-text="t('unverify') || 'Unverify'"
                        :cancel-text="t('cancel') || 'Cancel'"
                    >
                        <a-tooltip :title="`Verified at: ${dayjs(record.email_verified_at).format('YYYY-MM-DD HH:mm:ss')}. Click to unverify.`">
                            <a-tag color="success" style="cursor: pointer;" class="m-0">
                                <CheckCircleOutlined style="margin-right: 4px;" /> Verified
                            </a-tag>
                        </a-tooltip>
                    </a-popconfirm>

                    <a-popconfirm
                        v-else
                        :title="t('msg_verify_email_confirm') || 'Are you sure you want to verify this email?'"
                        @confirm="verifyEmail(record.id)"
                        :ok-text="t('verify') || 'Verify'"
                        :cancel-text="t('cancel') || 'Cancel'"
                    >
                        <a-tooltip :title="t('verify_email') || 'Verify Email'">
                            <a-tag color="error" style="cursor: pointer;" class="m-0">
                                <SafetyCertificateOutlined style="margin-right: 4px;" /> Unverified
                            </a-tag>
                        </a-tooltip>
                    </a-popconfirm>
                </template>

                <!-- Khmer Name Column -->
                <template v-if="column.key === 'khmer_name'">
                    <span class="font-medium text-slate-800">
                        {{ record.last_name || record.first_name ? `${record.last_name || ''} ${record.first_name || ''}`.trim() : '---' }}
                    </span>
                </template>

                <!-- Latin Name Column -->
                <template v-if="column.key === 'latin_name'">
                    <span class="font-medium text-slate-700">
                        {{ record.latin_last_name || record.latin_first_name ? `${record.latin_last_name || ''} ${record.latin_first_name || ''}`.trim() : '---' }}
                    </span>
                </template>

   
                <!-- Roles column -->
                <template v-if="column.key === 'roles'">
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="role in record.roles" :key="role.id">
                            <a-tooltip :title="`ID: ${role.name} | ${t('level') || 'Level'}: ${role.level}`">
                                <div class="flex items-center gap-1 cursor-help">
                                    <span
                                        class="inline-block w-2 h-2 rounded-full"
                                        :style="{ backgroundColor: role.color || '#1890ff' }"
                                    />
                                    {{ role.display_name || role.name }}
                                </div>
                            </a-tooltip>



    </template>

    <a-typography-text
        v-if="!record.roles?.length"
        type="secondary"
        class="text-xs italic"
    >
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
                    
                            <a-tag v-if="record.faculty_name" color="orange">
                        {{ record.faculty_name }}
                    </a-tag>

                     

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
              
                    <a-button v-else type="dashed" shape="circle" size="small" class="text-secondary border-dashed" @click="openAssignModal(record)">
                        <PlusOutlined style="font-size: 10px;" />
                    </a-button>
                </template>

                <!-- Created date -->
                <template v-if="column.key === 'created_at'">
                    <a-typography-text class="!text-xs">{{ dayjs(text).format('DD MMM YYYY') }}</a-typography-text>
                </template>
                

                <!-- Actions -->
                <template v-if="column.key === 'action'">
                    <a-space v-if="hasPermission('system.users.edit')">
                        <template v-if="canManageUser(record)">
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

                            <BtnView @click="viewUser(record.id)"/>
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
                        </template>
                        <template v-else>
                            <a-tooltip title="អ្នកមិនមានសិទ្ធិកែប្រែគណនីដែលមាន Level ធំជាងខ្លួនទេ (Insufficient level to manage this user)">
                                <LockOutlined style="color: #ff4d4f; font-size: 16px;" />
                            </a-tooltip>
                        </template>
                    </a-space>
                </template>

            </template>
        </a-table>

        <!-- ── Create User Drawer ── -->
        <a-drawer v-model:open="createModalVisible" placement="right"
            :confirmLoading="createForm.processing" :width=" 'min(100vw, 920px)' ">
            <template #title>
                <div>
                    <h4 class="mb-1 text-primary fw-bold">{{ t('create_new_user') }}</h4>
                    <p class="mb-0 text-muted small fw-normal">{{ t('fill_in_details_and_assign_initial_roles') || 'Provide user account details and select starting permissions.' }}</p>
                </div>
            </template>

                    <template #extra>
            <a-space>
                <a-button  @click="createModalVisible = false">{{ t('cancel') || 'Cancel' }}</a-button>
                <a-button type="primary" @click="submitCreate"> {{ t('save_changes') || 'Save Changes' }}</a-button>
            </a-space>
                </template>


        
            <a-form layout="vertical" class="px-2">
                <a-row :gutter="16">
             
                    <a-col :span="12">
                        <a-form-item :label="t('email')" required>
                            <a-input v-model:value="createForm.email" placeholder="example@mail.com" size="large" />
                            <small class="text-danger" v-if="createForm.errors.email">{{ createForm.errors.email }}</small>
                        </a-form-item>
                    </a-col>

                          <a-col :span="12">
                        <a-form-item :label="t('password')" required>
                            <a-input-password v-model:value="createForm.password" :placeholder="t('ph_password_min')" size="large" />
                            <small class="text-danger" v-if="createForm.errors.password">{{ createForm.errors.password }}</small>
                        </a-form-item>
                    </a-col>
                    

                    <a-col :span="12">
                        <a-form-item class="w-full" :label="t('sex') || 'Gender'">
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
                        <a-form-item :label="t('faculty') || 'Faculty'">
                            <a-select v-model:value="createForm.faculty_id" :placeholder="t('select_faculty') || 'Select Faculty'" allow-clear size="large">
                                <a-select-option v-for="fac in faculties" :key="fac.id" :value="fac.id">{{ fac.name }}</a-select-option>
                            </a-select>
                            <small class="text-danger" v-if="createForm.errors.faculty_id">{{ createForm.errors.faculty_id }}</small>
                        </a-form-item>
                    </a-col>
              
                </a-row>

                <a-divider orientation="left">
                    <a-space><SafetyCertificateOutlined class="text-primary" /> <span class="small text-muted fw-bold">{{ t('set_initial_role') }}</span></a-space>
                </a-divider>

                <div class="role-selection-grid" style="max-height: 400px; overflow-y: auto; padding: 4px;">
                    <a-row :gutter="[12, 12]">
                        <a-col :span="12" v-for="role in allRoles" :key="role.id">
                            <a-tooltip :title="lockedTooltip(role)">
                                <a-card 
                                    size="small" 
                                    class="role-option-card transition-all cursor-pointer shadow-sm"
                                    :class="{ 
                                        'border-primary': createForm.roles.includes(role.id),
                                        'opacity-50 cursor-not-allowed': isRoleLocked(role)
                                    }"
                                    @click="!isRoleLocked(role) && toggleRoleInCreate(!createForm.roles.includes(role.id), role.id)"
                                >
                                    <a-row type="flex" justify="space-between" align="middle">
                                        <a-col>
                                            <a-space size="small">
                                          
                                                                                             <Level
                    :level="role.level"
                    class="inline-block"
                />
                           

                <span
                    class="inline-block w-2 h-2 rounded-full"
                    :style="{ backgroundColor: role.color || '#1890ff' }"
                />


                                                <span class="small fw-bold text-dark">
         

                                                    {{ role.display_name || role.name }} <span class="text-muted fw-normal">
                                                 </span></span>
                                            
                                                <a-tag v-if="isRoleLocked(role)" color="red" style="font-size:10px;">
                                                     
                 <Level
                    :level="role.level"
                    class="inline-block"
                />
                                                </a-tag>
                                            </a-space>
                                        </a-col>
                                        <a-col @click.stop>
                                            <a-switch
                                                size="small"
                                                :checked="createForm.roles.includes(role.id)"
                                                @change="(checked) => toggleRoleInCreate(checked, role.id)"
                                                :disabled="isRoleLocked(role)"
                                            />
                                        </a-col>
                                    </a-row>
                                </a-card>
                            </a-tooltip>
                        </a-col>
                    </a-row>
                </div>
            </a-form>
        </a-drawer>

        <!-- ── Edit User Modal ── -->
        <a-modal v-model:open="editModalVisible" 
            :confirmLoading="editForm.processing"
            :title="t('edit_user_account') || 'Edit User Account'"
            @ok="submitEdit"
            @cancel="editModalVisible = false"
            :okText="t('save_changes') || 'Save Changes'"
            :cancelText="t('cancel') || 'Cancel'">
         
            <a-form layout="vertical" class="px-2 pt-4">
                <a-row :gutter="16">
                    <a-col :span="24">
                        <a-form-item :label="t('faculty') || 'Faculty'">
                            <a-select v-model:value="editForm.faculty_id" :placeholder="t('select_faculty') || 'Select Faculty'" allow-clear size="large" style="width: 100%">
                                <a-select-option v-for="fac in faculties" :key="fac.id" :value="fac.id">{{ fac.name }}</a-select-option>
                            </a-select>
                            <small class="text-danger" v-if="editForm.errors.faculty_id">{{ editForm.errors.faculty_id }}</small>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

        <!-- ── Edit Roles Drawer ── -->
        <a-drawer v-model:open="roleModalVisible" placement="right"
            :confirmLoading="roleForm.processing"   :width=" 'min(100vw, 920px)' "
>
            <template #title>
                <a-row type="flex" align="middle" :gutter="16">

                    <a-col v-if="selectedUser">
                        <AvatarTable :avatar="selectedUser.avatar" :name="selectedUser.name"  />
                    </a-col>
                    
                    <a-col v-if="selectedUser">
                        <h5 class="mb-0 fw-bold text-dark">{{ selectedUser.name }}</h5>
                        <p class="mb-0 text-muted small"><MailOutlined class="me-1"/>{{ selectedUser.email }}</p>
                    </a-col>
                </a-row>
            </template>
            <template #extra>
        <a-space>
            <a-button  @click="roleModalVisible = false">{{ t('cancel') || 'Cancel' }}</a-button>
            <a-button type="primary" @click="submitRoles"> {{ t('save_changes') || 'Save Changes' }}</a-button>
        </a-space>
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
                            <a-tooltip :title="lockedTooltip(role)">
                                <a-card 
                                    size="small" 
                                    class="role-card-item transition-all hover-shadow-sm cursor-pointer"
                                    :class="{ 
                                        'border-primary': roleForm.roles.includes(role.id),
                                        'opacity-50 cursor-not-allowed': isRoleLocked(role)
                                    }"
                                    :style="{ backgroundColor: roleForm.roles.includes(role.id) ? 'rgba(24, 144, 255, 0.05)' : '' }"
                                    @click="!isRoleLocked(role) && handleRoleSwitch(!roleForm.roles.includes(role.id), role.id)"
                                >







                                            


                                    <a-row type="flex" justify="space-between" align="middle">
                                        <a-col>
                                             
                                            
                                            


                                            <a-space size="small">
                                          
                                                                                             <Level
                    :level="role.level"
                    class="inline-block"
                />
                           

                <span
                    class="inline-block w-2 h-2 rounded-full"
                    :style="{ backgroundColor: role.color || '#1890ff' }"
                />


                                                <span class="small fw-bold text-dark">
         

                                                    {{ role.display_name || role.name }} <span class="text-muted fw-normal">
                                                 </span></span>
                                            
                                                <a-tag v-if="isRoleLocked(role)" color="red" style="font-size:10px;">
                                                     
                 <Level
                    :level="role.level"
                    class="inline-block"
                />
                                                </a-tag>
                                            </a-space>

                                            





                                        </a-col>
                                        <a-col @click.stop>
                                            <a-switch
                                                :checked="roleForm.roles.includes(role.id)"
                                                @change="(checked) => handleRoleSwitch(checked, role.id)"
                                                :disabled="isRoleLocked(role)"
                                            />
                                        </a-col>
                                    </a-row>
                                </a-card>
                            </a-tooltip>
                        </a-col>
                    </a-row>
                </div>
            </div>
        </a-drawer>


        
     <UserInformationForm 
    :open="showUserInfoDrawer" 
    :user-information-id="userInfoMode === 'update' ? selectedUserInfoId : null" 
    :user-id="userInfoMode === 'create' ? selectedUserInfoId : null"
    :mode="userInfoMode"
    @cancel="showUserInfoDrawer = false" 
    @updatesuccess="updatesuccess" 
/>
<a-modal v-model:open="assignModalVisible" :title="t('assign_profile') || 'Assign Profile'" @ok="submitAssign" :confirmLoading="assignForm.processing">
    <a-form layout="vertical">
        <a-form-item :label="t('select_profile_type') || 'Select Profile Type'">
            <a-radio-group v-model:value="assignForm.type" button-style="solid">
                <a-radio-button value="teacher">{{ t('assign_teacher') || 'Assign as Teacher' }}</a-radio-button>
                <a-radio-button value="student">{{ t('assign_student') || 'Assign as Student' }}</a-radio-button>
            </a-radio-group>
        </a-form-item>
        <p class="text-muted text-sm mt-3">
            {{ t('assign_profile_desc') || 'This will automatically generate a profile using the user\'s existing data. If no user information exists, it will be created.' }}
        </p>
    </a-form>
</a-modal>

</template>

<script setup>
    import { ref, computed, onMounted, onUnmounted } from 'vue';
    import { router, useForm, Link, usePage } from '@inertiajs/vue3';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import { useI18n } from 'vue-i18n';
    import { usePermission } from '@/Pages/Permissions/usePermission';
    import A_log from '@/Pages/components/drawerActivity_log.vue'
    import Level from '@/Pages/Permissions/level.vue'
    const { hasPermission } = usePermission();
    const page = usePage();
    // Current user's max role level (shared from backend via HandleInertiaRequests)
    const myMaxLevel = computed(() => Number(page.props.auth?.max_role_level ?? 0));
    // A role is "locked" (cannot be toggled) if its level > the current user's max level
    // This prevents assigning roles above your own level (privilege escalation)
    const isRoleLocked = (role) => Number(role.level ?? 0) > myMaxLevel.value;
    // Locked tooltip message
    const lockedTooltip = (role) => isRoleLocked(role)
        ? `មិនអាចផ្តល់សិទ្ធិធំជាងសិទ្ធិខ្លួនឯងបានទេ (level ${role.level ?? 0}). សិទ្ធិអ្នកត្រឹម level ${myMaxLevel.value} (Insufficient level)` 
        : '';

    // Check if the current user can manage a specific target user based on role levels
    const canManageUser = (targetUser) => {
        if (myMaxLevel.value >= 100) return true; // Admins (level 100) can manage anyone
        const targetMaxLevel = Math.max(0, ...(targetUser.roles?.map(r => Number(r.level ?? 0)) || []));
        return myMaxLevel.value >= targetMaxLevel;
    };

    import dayjs from 'dayjs';
    import relativeTime from 'dayjs/plugin/relativeTime';
    dayjs.extend(relativeTime);
    import { PlusCircleOutlined, EditOutlined, SearchOutlined, IdcardOutlined, LockOutlined, CheckCircleOutlined, SafetyCertificateOutlined, MailOutlined, PlusOutlined } from '@ant-design/icons-vue';
    // Components
    import AvatarTable from '@/Pages/components/AvatarTable.vue';
    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue';

    const props = defineProps({
        users: Object,
        allRoles: Array,
        departments: Array,
        faculties: Array,
        filters: Object,
        activities: Array
    });

    const { t } = useI18n();
    const loading = ref(false);
    const searchInput = ref(null);
    const createModalVisible = ref(false);
    const editModalVisible = ref(false);
    const roleModalVisible = ref(false);
    const showUserInfoDrawer = ref(false);
    const selectedUserInfoId = ref(null);
    const userInfoMode = ref('update');
    const selectedUser = ref(null);

    // ── Real-time Active Users ────────────────────────────────
    const activeUserIds = ref(new Set());
    const lastSeenOverrides = ref({});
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
                    // When they leave, they just went offline. Set their last seen to now.
                    lastSeenOverrides.value[user.id] = new Date().toISOString();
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
        name: '', email: '', password: '', dob: '', sex: 'male', roles: [], faculty_id: null
    });

    const editForm = useForm({
       email: '', password: '', faculty_id: null
    });

    const assignModalVisible = ref(false);
    const assignTargetUser = ref(null);
    const assignForm = useForm({
        type: 'teacher'
    });

    const openAssignModal = (user) => {
        assignTargetUser.value = user;
        assignForm.type = 'teacher';
        assignForm.clearErrors();
        assignModalVisible.value = true;
    };

    const submitAssign = () => {
        assignForm.post(route('users.assignProfile', assignTargetUser.value.id), {
            onSuccess: () => {
                assignModalVisible.value = false;
            }
        });
    };

    const roleForm = useForm({
        roles: []
    });


    // ── Columns definition ──────────────────────────────────────
    const columns = computed(() => [
        {
            title:  'id',
            key: 'index',
            align: 'center',
        },
        {
            title: '',
            key: 'avatar',
            align: 'center',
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
            title: t('verified') || 'Verified',
            key: 'verified',
            align: 'center',
        },
        {
            title: t('name_kh') || 'ឈ្មោះជាខ្មែរ',
            key: 'khmer_name',
        },
        {
            title: t('latin_name') || 'ឈ្មោះឡាតាំង',
            key: 'latin_name',
        },
        {
            title: t('role'),
    width: 150,
            key: 'roles',
            filters: props.allRoles.map(r => ({ text: r.display_name || r.name, value: r.id })),
            filteredValue: props.filters.role_filter
                ? (Array.isArray(props.filters.role_filter) ? props.filters.role_filter : [props.filters.role_filter])
                : null,
            filterMultiple: true,
        },
        {
            title: t('faculty') || 'Faculty',
            key: 'department',
            dataIndex: 'faculty_name',
        },
        {
            title: t('connection') || 'Connection',
            key: 'connection',
            align: 'center',
        },
 
        ...(hasPermission('system.users.edit') ? [{
            title: t('actions'),
            key: 'action',
            align: 'center',
        }] : []),
    ]);

    // ── Pagination ──────────────────────────────────────────────
    const paginationConfig = computed(() => ({
        total: props.users.total,
        current: props.users.current_page,
        pageSize: props.users.per_page,
        showSizeChanger: true,
        pageSizeOptions: ['10', '20', '50', '100'],
        showTotal: (total) => t('total_users', { total }),
    }));

    // ── Search (custom column dropdown) ───────────────────────
    const handleSearchCustom = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(route('users.index'), { 
            ...props.filters, 
            search: selectedKeys[0] ?? null,
            page: 1,
            per_page: props.users.per_page,
        }, { preserveState: true, replace: true });
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(route('users.index'), { 
            ...props.filters, 
            search: null,
            page: 1,
            per_page: props.users.per_page,
        }, { preserveState: true, replace: true });
    };

    // ── Table Change (pagination + built-in role filter + sorter) ──
    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(route('users.index'), {
            page: pagination.current,
            per_page: pagination.pageSize,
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
            }
        });
    };

    const openEditModal = (user) => {
        console.log('ddddddddddddddddddddddddddddddddd')
        selectedUser.value = user;
        editForm.email = user.email;
        editForm.password = '';
        editForm.faculty_id = user.faculty_id || null;
        editForm.clearErrors();
        editModalVisible.value = true;
    };

    const submitEdit = () => {
        editForm.put(route('users.update', selectedUser.value.id), {
            onSuccess: () => {
                editModalVisible.value = false;
            }
        });
    };


    const openRoleModal = async (user) => {
        try{
         console.log('666666666666666666666666666666666')
         selectedUser.value = user;
         roleForm.roles = user.roles.map(r => r.id);
         roleModalVisible.value = true;
        }catch(e){
            console.log(e)
        }
    };


    const submitRoles = () => {
        roleForm.put(route('users.updateRoles', selectedUser.value.id), {
            onSuccess: () => {
                roleModalVisible.value = false;
            }
        });
    };
    const deleteUser = (id) => {
        router.delete(route('users.destroy', id), {
        });
    };
    const viewUser = (id) => {
        router.visit(route('users.show', id));
    };
    const verifyEmail = (id) => {
        router.post(route('users.verifyEmail', id), {}, {
        });
    };
    const openUserInfoDrawer = (id, mode = 'update') => {
        selectedUserInfoId.value = id;
        userInfoMode.value = mode;
        showUserInfoDrawer.value = true;
    };
    const updatesuccess = () => {
        showUserInfoDrawer.value = false;
        router.reload({ preserveScroll: true });
    };

</script>






