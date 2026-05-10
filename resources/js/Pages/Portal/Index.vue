<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import ActionCard from '@/Pages/components/ActionCard.vue'
import { Head, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { getMenuData } from '@/Layouts/Common/MenuData'
import { usePermission } from '@/Pages/Permissions/usePermission'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()
const page = usePage()
const { hasRole, hasPermission } = usePermission()

const user = computed(() => page.props.auth?.user)
const isStudent = computed(() => !!user.value?.student)
const isTeacher = computed(() => !!user.value?.teacher)
const isLeader = computed(() => !!user.value?.student?.is_leader)

const rawMenuData = computed(() => getMenuData(t, { 
    isStudent: isStudent.value, 
    isTeacher: isTeacher.value, 
    isLeader: isLeader.value 
}))

const filterMenu = (items) => {
  return items.filter(item => {
    if (item.type === 'divider') return false;
    if (item.visible === false) return false;
    if (item.roles && !hasRole(item.roles)) return false;
    if (item.can && !hasPermission(item.can)) return false;
    return true;
  }).map(item => {
    if (item.children) {
      return { ...item, children: filterMenu(item.children) };
    }
    return item;
  });
}

const menuData = computed(() => filterMenu(rawMenuData.value))

// Categorize items into groups for better visual structure
const groupedMenu = computed(() => {
    const sections = []
    let currentStandalone = []

    menuData.value.forEach(item => {
        if (item.children && item.children.length > 0) {
            if (currentStandalone.length > 0) {
                sections.push({ type: 'standalone', items: currentStandalone })
                currentStandalone = []
            }
            sections.push({ type: 'group', ...item })
        } else {
            currentStandalone.push(item)
        }
    })

    if (currentStandalone.length > 0) {
        sections.push({ type: 'standalone', items: currentStandalone })
    }

    return sections
})

// Color helper
const getBgClass = (index) => {
    const classes = ['bg-primary', 'bg-info', 'bg-success', 'bg-warning', 'bg-secondary']
    return classes[index % classes.length]
}
</script>

<template>
    <Head :title="t('App Portal') || 'App Portal'" />
    <AuthenticatedLayout>
        <div class="portal-container py-8 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto">
                <!-- Header Section -->
                <div class="mb-10 text-center">
                    <a-typography-title :level="1" class="portal-title">
                        {{ t('welcome_portal') || 'Welcome to App Portal' }}
                    </a-typography-title>
                    <a-typography-paragraph type="secondary" class="portal-subtitle">
                        {{ t('portal_desc') || 'Quick access to all your modules and tools.' }}
                    </a-typography-paragraph>
                </div>

                <!-- Sections -->
                <div v-for="(section, sIdx) in groupedMenu" :key="sIdx" class="mb-12">
                    
                    <template v-if="section.type === 'group'">
                     
                                             <br>

                        <div class="section-header mb-6 flex items-center gap-3">
                            <span class="section-dot" :style="{ background: token.colorPrimary }"></span>
                            <a-typography-title :level="4" class="section-title m-0">
                                {{ section.label }}
                            </a-typography-title>
                            <div class="section-line" :style="{ background: token.colorBorderSecondary }"></div>
                        </div>
                        <br>
                        
                        <a-row :gutter="[24, 24]">
                            <a-col 
                                v-for="(item, iIdx) in section.children" 
                                :key="item.key" 
                                :xs="24" :sm="12" :md="8" :lg="6" 
                            >
                                <ActionCard 
                                    :title="item.label"
                                    :icon="item.icon"
                                    :href="item.href"
                                    :bg-class="getBgClass(iIdx)"
                                    size="small"
                                />
                                                        <br>

                            </a-col>
                        </a-row>
                    </template>


                    <template v-else>
                        <a-row :gutter="[24, 24]">
                            <a-col 
                                v-for="(item, iIdx) in section.items" 
                                :key="item.key" 
                                :xs="24" :sm="12" :md="8" :lg="6"
                            >
                                <ActionCard 
                                    :title="item.label"
                                    :icon="item.icon"
                                    :href="item.href"
                                    bg-class="bg-primary"
                                    size="small"
                                />
                                                        <br>

                            </a-col>
                        </a-row>
                    </template>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.portal-container {
    background: v-bind('token.colorBgContainer');
    min-height: calc(100vh - 64px);
}

.portal-title {
    font-weight: 900;
    margin-bottom: 8px !important;
    letter-spacing: -0.02em;
}

.portal-subtitle {
    font-size: 1.1rem;
    max-width: 600px;
    margin: 0 auto 32px !important;
}

.section-header {
    width: 100%;
}

.section-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.section-title {
    white-space: nowrap;
}

.section-line {
    height: 1px;
    flex-grow: 1;
}

:deep(.action-card) {
    height: 100%;
    border: 1px solid v-bind('token.colorBorderSecondary');
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

:deep(.action-card:hover) {
    transform: translateY(-5px);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15);
    border-color: v-bind('token.colorPrimary');
}
</style>






