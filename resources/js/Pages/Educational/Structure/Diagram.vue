<template>
    <AuthenticatedLayout header-title="Structure Visualizer">
        <div class="visualizer-container">
            <a-page-header style="padding: 0 0 24px 0;">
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
                    </a-space>
                </template>
            </a-page-header>

            <div class="diagram-scroller" ref="diagramRef">
                <div class="structure-tree">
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
                                                                <a-tag v-if="major.major_degree_level || major.majorDegreeLevel" color="blue">
                                                                    {{ (major.major_degree_level || major.majorDegreeLevel)?.degree_level?.name || (major.major_degree_level || major.majorDegreeLevel)?.degreeLevel?.name }}
                                                                </a-tag>
                                                                <span v-else class="empty-text">None</span>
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
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    BankOutlined, 
    DownOutlined, 
    RightOutlined, 
    ExperimentOutlined,
    GlobalOutlined
} from '@ant-design/icons-vue'
import Panzoom from '@panzoom/panzoom'

const props = defineProps({
    faculties: Array
})

const collapsedNodes = reactive(new Set())
const diagramRef = ref(null)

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

onMounted(() => {
    if (diagramRef.value) {
        // We initialize panzoom on the inner tree if we want zoom functionality
        // But for a hierarchy, a clean scrollable view is often better on web
        // Panzoom(diagramRef.value, {
        //     maxScale: 2,
        //     minScale: 0.5,
        //     contain: 'outside'
        // })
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

.diagram-scroller {
    overflow-x: auto;
    padding: 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
}

.structure-tree {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: fit-content;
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
</style>
