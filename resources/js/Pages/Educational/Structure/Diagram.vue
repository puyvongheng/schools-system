<template>
    <AuthenticatedLayout header-title="Structure Visualizer">
        <div class="visualizer-container">
            <a-page-header class="responsive-header" style="padding: 0 0 24px 0;">
                <template #title>
                    <span class="gradient-text">Academic Structure Visualizer</span>
                </template>
                <template #subTitle>
                    Explore the hierarchy of Faculties, Departments, and Majors
                </template>
                <template #extra>
                    <a-space>
                        <a-button type="primary" @click="expandAll">Expand All</a-button>
                        <a-button @click="collapseAll">Collapse All</a-button>
                        <a-divider type="vertical" />
                        <a-button-group>
                            <a-button @click="zoomOut"><MinusOutlined /></a-button>
                            <a-button @click="resetZoom">Reset</a-button>
                            <a-button @click="zoomIn"><PlusOutlined /></a-button>
                        </a-button-group>
                    </a-space>
                </template>
            </a-page-header>


            <a-card size="small" class="mb-4">
                <a-row :gutter="16">
                    <a-col :span="6">
                        <a-select
                            v-model:value="filters.academic_year_id"
                            placeholder="Select Academic Year"
                            class="w-full"
                            allow-clear
                            @change="handleYearChange"
                        >
                            <a-select-option v-for="year in dropdowns.academicYears" :key="year.id" :value="year.id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </a-col>
                    <a-col :span="6">
                        <a-select
                            v-model:value="filters.semester_id"
                            placeholder="Select Semester"
                            class="w-full"
                            allow-clear
                            :disabled="!filters.academic_year_id"
                            @change="reload"
                        >
                            <a-select-option v-for="sem in dropdowns.semesters" :key="sem.id" :value="sem.id">
                                {{ sem.name }}
                            </a-select-option>
                        </a-select>
                    </a-col>
                </a-row>
            </a-card>

            <div class="diagram-viewport" ref="diagramViewport">

                <div class="structure-tree" ref="diagramTree">
                    <!-- Global Start Node -->

                    <div class="node-root">
                        <div class="node-card university-card">
                            <div class="node-icon"><BankOutlined /></div>
                            <div class="node-label">University Structure</div>
                        </div>
                    </div>

                    <div class="faculties-container">
                        <div v-for="faculty in faculties" :key="faculty.id" class="faculty-branch">
                            <div class="node-connector vertical"></div>
                            
                            <!-- Faculty Node -->
                            <div class="node-card faculty-card" @click="toggleNode(faculty, 'faculty')">
                                <div class="node-header">
                                    <span class="node-type">Faculty</span>
                                    <span class="node-status">{{ faculty.departments?.length || 0 }} Depts</span>
                                </div>
                                <div class="node-name">{{ faculty.name }}</div>
                                <div class="node-footer">
                                    <DownOutlined v-if="!isCollapsed(faculty.id, 'faculty')" />
                                    <RightOutlined v-else />
                                </div>
                            </div>

                            <!-- Departments Container -->
                            <div v-if="!isCollapsed(faculty.id, 'faculty')" class="departments-container">
                                <div v-for="dept in faculty.departments" :key="dept.id" class="dept-branch">
                                    <div class="node-connector horizontal"></div>
                                    
                                    <!-- Department Node -->
                                    <div class="node-card dept-card" @click="toggleNode(dept, 'dept')">
                                        <div class="node-header">
                                            <span class="node-type">Department</span>
                                            <span class="node-status">{{ dept.majors?.length || 0 }} Majors</span>
                                        </div>
                                        <div class="node-name">{{ dept.name }}</div>
                                        <div class="node-footer">
                                            <DownOutlined v-if="!isCollapsed(dept.id, 'dept')" />
                                            <RightOutlined v-else />
                                        </div>
                                    </div>

                                    <!-- Majors Container -->
                                    <div v-if="!isCollapsed(dept.id, 'dept')" class="majors-container">
                                        <div v-for="major in dept.majors" :key="major.id" class="major-item">
                                            <div class="node-connector horizontal thin"></div>
                                            <a-popover placement="right" trigger="hover">
                                                <template #content>
                                                    <div class="major-details" v-if="major">
                                                        <h4>{{ major.name }}</h4>
                                                        <a-divider style="margin: 8px 0" />
                                                        <div class="detail-section">
                                                            <strong>Degree Levels:</strong>
                                                            <div class="tag-group">
                                                                <a-tag v-for="mdl in (major.majorDegreeLevels || [])" :key="mdl.id" color="blue">
                                                                    {{ mdl.degreeLevel?.name }}
                                                                </a-tag>
                                                                <span v-if="!major.majorDegreeLevels?.length" class="empty-text">None</span>
                                                            </div>

                                                        </div>
                                                        <div class="detail-section">
                                                            <strong>Subjects:</strong>
                                                            <div class="tag-group">
                                                                <a-tag v-for="s in (major.subjects || []).slice(0, 5)" :key="s.id" color="green">
                                                                    {{ s.name }}
                                                                </a-tag>
                                                                <span v-if="major.subjects?.length > 5" class="more-text">+{{ major.subjects.length - 5 }} more</span>
                                                                <span v-if="!major.subjects?.length" class="empty-text">None</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>
                                                <div class="node-card major-card">
                                                    <div class="major-icon"><ExperimentOutlined /></div>
                                                    <div class="major-name">{{ major.name }}</div>
                                                </div>
                                            </a-popover>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    BankOutlined, 
    DownOutlined, 
    RightOutlined, 
    ExperimentOutlined,
    GlobalOutlined,
    PlusOutlined,
    MinusOutlined,
    FullscreenOutlined
} from '@ant-design/icons-vue'

import Panzoom from '@panzoom/panzoom'

const props = defineProps({
    faculties: Array,
    dropdowns: Object,
    filters: Object
})

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null
})

const reload = () => {
    router.get(route('structure-diagram.index'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

const handleYearChange = () => {
    filters.semester_id = null
    reload()
}


const collapsedNodes = reactive(new Set())
const diagramViewport = ref(null)
const diagramTree = ref(null)
let panzoomInstance = null

const isCollapsed = (id, type) => collapsedNodes.has(`${type}_${id}`)

const toggleNode = (node, type) => {
    const key = `${type}_${node.id}`
    if (collapsedNodes.has(key)) {
        collapsedNodes.delete(key)
    } else {
        collapsedNodes.add(key)
    }
}

const expandAll = () => {
    collapsedNodes.clear()
}

const collapseAll = () => {
    props.faculties.forEach(f => {
        collapsedNodes.add(`faculty_${f.id}`)
        f.departments?.forEach(d => {
            collapsedNodes.add(`dept_${d.id}`)
        })
    })
}

const zoomIn = () => panzoomInstance?.zoomIn()
const zoomOut = () => panzoomInstance?.zoomOut()
const resetZoom = () => panzoomInstance?.reset()

onMounted(() => {
    if (diagramTree.value) {
        panzoomInstance = Panzoom(diagramTree.value, {
            maxScale: 3,
            minScale: 0.1,
            canvas: true,
            contain: 'outside'
        })
        
        // Enabling mouse wheel zoom
        diagramViewport.value.addEventListener('wheel', (event) => {
            if (!event.ctrlKey) return 
            event.preventDefault()
            panzoomInstance.zoomWithWheel(event)
        }, { passive: false })

    }
})

</script>

<style scoped>
.visualizer-container {
    padding: 24px;
    background: #f0f2f5;
    min-height: calc(100vh - 64px);
}

.gradient-text {
    background: linear-gradient(45deg, #1890ff, #722ed1);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 800;
}

.diagram-viewport {
    height: 75vh;
    width: 100%;
    overflow: hidden;
    background: #ffffff;
    background-image: radial-gradient(#d1d1d1 1px, transparent 1px);
    background-size: 40px 40px;
    border-radius: 12px;
    box-shadow: inset 0 2px 10px rgba(0,0,0,0.05);
    position: relative;
    cursor: grab;
    border: 1px solid #e8e8e8;
}

.diagram-viewport:active {
    cursor: grabbing;
}

.structure-tree {
    display: inline-block;
    padding: 100px;
    min-width: 100%;
    transform-origin: 0 0;
}


/* Node Styles */
.node-card {
    background: white;
    border: 1px solid #e8e8e8;
    border-radius: 8px;
    padding: 12px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    cursor: pointer;
    min-width: 220px;
    position: relative;
    z-index: 10;
}

.node-card:hover {
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    transform: translateY(-2px);
    border-color: #1890ff;
}

.node-header {
    display: flex;
    justify-content: space-between;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #8c8c8c;
    margin-bottom: 4px;
}

.node-type {
    font-weight: 600;
}

.node-name {
    font-weight: 700;
    font-size: 14px;
    color: #262626;
    margin: 8px 0;
}

.node-footer {
    text-align: center;
    color: #bfbfbf;
    font-size: 12px;
}

/* Specific Cards */
.university-card {
    background: linear-gradient(135deg, #001529 0%, #003a8c 100%);
    color: white;
    text-align: center;
    border: none;
    margin-bottom: 40px;
}
.university-card .node-label { font-weight: 700; font-size: 16px; margin-top: 8px; }
.university-card .node-icon { font-size: 24px; }

.faculty-card { border-left: 4px solid #1890ff; }
.dept-card { border-left: 4px solid #722ed1; }

.major-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 16px;
    min-width: 180px;
    border-radius: 30px;
    background: #f9f0ff;
    border: 1px solid #d3adf7;
    cursor: default;
}
.major-card:hover { transform: scale(1.05); }
.major-icon { color: #722ed1; font-size: 16px; }
.major-name { font-weight: 600; font-size: 13px; color: #531dab; }

/* Connectors */
.faculties-container {
    display: flex;
    gap: 40px;
    padding-top: 40px;
}

.faculty-branch {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
}

.node-connector.vertical {
    position: absolute;
    top: -40px;
    left: 50%;
    width: 2px;
    height: 40px;
    background: #d9d9d9;
}

.departments-container {
    padding-top: 30px;
    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
}

.dept-branch {
    display: flex;
    align-items: flex-start;
    gap: 30px;
    position: relative;
    padding-left: 20px;
}

.node-connector.horizontal {
    position: absolute;
    left: 0;
    top: 25px;
    width: 20px;
    height: 2px;
    background: #d9d9d9;
}

.node-connector.horizontal.thin {
    width: 30px;
    top: 50%;
}

.majors-container {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    padding-top: 10px;
}

.major-item {
    position: relative;
    padding-left: 30px;
}

/* Hover Content */
.major-details {
    max-width: 250px;
}
.major-details h4 { margin: 0; color: #1890ff; }
.detail-section { margin-top: 12px; }
.tag-group { margin-top: 8px; display: flex; flex-wrap: wrap; gap: 4px; }
.empty-text { color: #bfbfbf; font-style: italic; font-size: 12px; }
.more-text { font-size: 11px; color: #8c8c8c; }

/* Responsive adjustments */
@media (max-width: 1200px) {
    .faculties-container { flex-direction: column; align-items: flex-start; }
    .node-connector.vertical { left: 0; width: 2px; height: 100%; top: -40px; }
    .faculty-branch { padding-left: 40px; align-items: flex-start; }
}

@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>
