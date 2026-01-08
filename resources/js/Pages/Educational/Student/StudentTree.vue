<template>
    <div class="artboard-wrapper">

        <div class="background-grid"></div>

        <div class="hud-controls">
            <div class="control-group shadow-xl">
                <button @click="zoomIn" class="hud-btn"><plus-outlined /></button>
                <button @click="resetZoom" class="hud-btn"><expand-outlined /></button>
                <button @click="zoomOut" class="hud-btn"><minus-outlined /></button>
            </div>
            <button @click="loadDemoData" class="text-xs text-blue-500 mt-2 underline cursor-pointer">
                Load Demo Data
            </button>
        </div>

        <div v-if="loading" class="loading-screen">
            <a-spin size="large" tip="Building Blueprint..." />
        </div>

        <div class="panzoom-viewport" ref="parentElement">
            <div class="panzoom-content" ref="panzoomEl">

                <div v-if="!loading && treeData.length === 0" class="empty-message">
                    No Data Found
                </div>

                <div v-else class="tree">
                    <ul>
                        <li>
                            <div class="node-card root-node shadow-2xl">
                                <div class="icon-circle bg-teal-600"><calendar-outlined /></div>
                                <div class="details">
                                    <div class="label">Academic Year</div>
                                    <div class="value">{{ rootName }}</div>
                                </div>
                            </div>

                            <ul v-if="treeData.length">
                                <li v-for="major in treeData" :key="major.key">

                                    <div class="node-card major-node shadow-xl">
                                        <div class="icon-circle bg-amber-500"><bank-outlined /></div>
                                        <div class="details">
                                            <div class="label">Major</div>
                                            <div class="value">{{ major.label }}</div>
                                            <div class="text-[10px] text-gray-400">{{ major.count }} Students</div>
                                        </div>
                                    </div>

                                    <ul v-if="major.children && major.children.length">
                                        <li v-for="yearLevel in major.children" :key="yearLevel.key">

                                            <div class="classroom-group shadow-lg">
                                                <div class="classroom-header">
                                                    <span>{{ yearLevel.label }}</span>
                                                    <span class="badge">{{ yearLevel.count }} Std</span>
                                                </div>

                                                <div class="classroom-body">
                                                    <div v-if="yearLevel.children && yearLevel.children.length"
                                                        class="student-grid">
                                                        <div v-for="student in yearLevel.children" :key="student.key"
                                                            class="student-chip">

                                                            <a-avatar size="small" :src="student.data?.avatar"
                                                                class="bg-indigo-500 flex-shrink-0">
                                                                {{ !student.data?.avatar ? (student.label[0] || 'S') :
                                                                '' }}
                                                            </a-avatar>

                                                            <div class="st-info overflow-hidden">
                                                                <div class="st-name truncate" :title="student.label">
                                                                    {{ student.label.split('(')[0] }}
                                                                </div>
                                                                <div class="st-code">
                                                                    {{ student.data?.code || 'N/A' }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div v-else class="p-4 text-center text-xs text-gray-400">
                                                        Empty Class
                                                    </div>
                                                </div>
                                            </div>

                                        </li>
                                    </ul>

                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>

            </div>
        </div>
    </div>
</template>

<script setup>
    import { ref, onMounted, nextTick } from 'vue';
    import axios from 'axios';
    import Panzoom from '@panzoom/panzoom';
    import { CalendarOutlined, BankOutlined, PlusOutlined, MinusOutlined, ExpandOutlined } from '@ant-design/icons-vue';

    // State
    const loading = ref(false);
    const treeData = ref([]);
    const rootName = ref('Loading...');

    // HTML Refs
    const parentElement = ref(null);
    const panzoomEl = ref(null);
    let panzoomInstance = null;

    // 1. Fetch Data
    const fetchTreeData = async () => {
        loading.value = true;
        try {
            // 🟢 ហៅទៅ API របស់បងផ្ទាល់
            const response = await axios.get('students/tree');

            // 🟢 បញ្ចូលទិន្នន័យចូល State (តាម Structure ដែលបងធ្វើនៅ Laravel)
            if (response.data) {
                rootName.value = response.data.root_name || 'Unknown Year';
                treeData.value = response.data.tree_data || [];
            }

        } catch (error) {
            console.error("Error connecting to API:", error);
            alert("រក API មិនឃើញ! សូមមើលថាបងបានបើក `php artisan serve` ហើយឬនៅ?");
        } finally {
            loading.value = false;

            // រង់ចាំ Vue Render ចប់សិន ចាំដាក់ Zoom
            await nextTick();
            initPanzoom();
        }
    };

    // 2. Demo Data Loading (Based on your JSON)
    const loadDemoData = () => {


        const rawData = {
            "root_name": "2027",
            "tree_data": [
                {
                    "key": "major_1", "label": "អភីIT", "type": "major", "count": 14,
                    "children": [
                        {
                            "key": "major_1_year_3", "label": "Year 3", "type": "level", "count": 3,
                            "children": [
                                { "key": "student_2", "label": "Dara (STU-1675B7)", "type": "student", "isLeaf": true, "data": { "id": 2, "avatar": null, "code": "STU-1675B7" } },
                                { "key": "student_13", "label": "Vibol (STU-E3AFF6)", "type": "student", "isLeaf": true, "data": { "id": 13, "avatar": null, "code": "STU-E3AFF6" } },
                                { "key": "student_14", "label": "Sokha (STU-TEST1)", "type": "student", "isLeaf": true, "data": { "id": 14, "avatar": null, "code": "STU-TEST1" } }
                            ]
                        },
                        {
                            "key": "major_1_year_4", "label": "Year 4", "type": "level", "count": 5,
                            "children": [
                                { "key": "student_21", "label": "Bopha (STU-4ABA27)", "type": "student", "isLeaf": true, "data": { "id": 12, "avatar": null, "code": "STU-4ABA27" } },
                                { "key": "student_3", "label": "Visal (STU-137A94)", "type": "student", "isLeaf": true, "data": { "id": 3, "avatar": null, "code": "STU-137A94" } }
                            ]
                        }
                    ]
                },
                {
                    "key": "major_2", "label": "Network", "type": "major", "count": 1,
                    "children": [
                        {
                            "key": "major_2_year_3", "label": "Year 3", "type": "level", "count": 1,
                            "children": [
                                { "key": "student_8", "label": "Mony (STU-BCC778)", "type": "student", "isLeaf": true, "data": { "id": 8, "avatar": null, "code": "STU-BCC778" } }
                            ]
                        }
                    ]
                }
            ]
        };

        rootName.value = rawData.root_name;
        treeData.value = rawData.tree_data;

        // Re-init panzoom after data change
        nextTick(() => {
            initPanzoom();
        });
    };

    // 3. Panzoom Logic
    const initPanzoom = () => {
        if (!panzoomEl.value || !parentElement.value) return;
        if (panzoomInstance) panzoomInstance.dispose();

        panzoomInstance = Panzoom(panzoomEl.value, {
            maxScale: 3,
            minScale: 0.2,
            startScale: 0.8,
            canvas: true,
        });

        parentElement.value.addEventListener('wheel', (event) => {
            if (!event.shiftKey) {
                panzoomInstance.zoomWithWheel(event);
            }
        }, { passive: false });
    };

    const zoomIn = () => panzoomInstance?.zoomIn();
    const zoomOut = () => panzoomInstance?.zoomOut();
    const resetZoom = () => panzoomInstance?.reset();

    onMounted(() => {
        fetchTreeData();
    });
</script>

<style scoped>

    /* Wrapper */
    .artboard-wrapper {
        position: relative;
        width: 100%;
        height: 85vh;
        overflow: hidden;
        background-color: #f8fafc;
        /* Slate-50 */
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        user-select: none;
        /* Prevent text selection while dragging */
    }

    .background-grid {
        position: absolute;
        inset: 0;
        pointer-events: none;
        background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
        background-size: 20px 20px;
        opacity: 0.6;
    }

    .loading-screen,
    .empty-message {
        position: absolute;
        inset: 0;
        z-index: 50;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.8);
        color: #64748b;
        font-weight: bold;
    }

    /* Panzoom */
    .panzoom-viewport {
        width: 100%;
        height: 100%;
        cursor: grab;
        outline: none;
    }

    .panzoom-viewport:active {
        cursor: grabbing;
    }

    .panzoom-content {
        display: flex;
        justify-content: center;
        padding: 100px;
        width: max-content;
        min-width: 100%;
        transform-origin: center top;
        /* Important for zooming feel */
    }

    /* Tree CSS Logic */
    .tree ul {
        display: flex;
        padding-top: 40px;
        position: relative;
        justify-content: center;
    }

    .tree li {
        float: left;
        text-align: center;
        list-style-type: none;
        position: relative;
        padding: 20px 10px;
        transition: 0.5s;
    }

    /* Connectors (Lines) */
    .tree li::before,
    .tree li::after {
        content: '';
        position: absolute;
        top: 0;
        right: 50%;
        border-top: 2px solid #94a3b8;
        /* Line color */
        width: 50%;
        height: 40px;
    }

    .tree li::after {
        right: auto;
        left: 50%;
        border-left: 2px solid #94a3b8;
    }

    .tree li:only-child::after,
    .tree li:only-child::before {
        display: none;
    }

    .tree li:only-child {
        padding-top: 0;
    }

    .tree li:first-child::before,
    .tree li:last-child::after {
        border: 0 none;
    }

    .tree li:last-child::before {
        border-right: 2px solid #94a3b8;
        border-radius: 0 10px 0 0;
    }

    .tree li:first-child::after {
        border-radius: 10px 0 0 0;
    }

    .tree ul ul::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        border-left: 2px solid #94a3b8;
        width: 0;
        height: 40px;
    }

    /* Cards Styling */
    .node-card {
        background: white;
        padding: 8px 12px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        min-width: 160px;
        position: relative;
        z-index: 2;
        border: 1px solid #e2e8f0;
    }

    .root-node {
        border-top: 4px solid #0d9488;
    }

    /* Teal Top Border */
    .major-node {
        border-top: 4px solid #f59e0b;
    }

    /* Amber Top Border */

    .icon-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .details {
        text-align: left;
    }

    .label {
        font-size: 10px;
        text-transform: uppercase;
        color: #64748b;
    }

    .value {
        font-weight: bold;
        color: #1e293b;
        font-size: 13px;
    }

    /* Classroom Box */
    .classroom-group {
        background: white;
        border-radius: 8px;
        overflow: hidden;
        width: 200px;
        /* Width of the student list box */
        text-align: left;
        border: 1px solid #cbd5e1;
        position: relative;
        z-index: 2;
    }

    .classroom-header {
        background: #334155;
        color: white;
        padding: 6px 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 11px;
        font-weight: bold;
    }

    .badge {
        background: rgba(255, 255, 255, 0.2);
        padding: 1px 5px;
        border-radius: 4px;
        font-size: 9px;
    }

    .classroom-body {
        padding: 6px;
        background: #f1f5f9;
        max-height: 250px;
        /* Scrollable if too many students */
        overflow-y: auto;
    }

    .student-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 5px;
    }

    .student-chip {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        transition: transform 0.1s;
    }

    .student-chip:hover {
        transform: translateX(2px);
        border-color: #94a3b8;
    }

    .st-info {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .st-name {
        font-size: 11px;
        font-weight: 600;
        color: #334155;
    }

    .st-code {
        font-size: 9px;
        color: #94a3b8;
        margin-top: -2px;
    }

    /* Controls */
    .hud-controls {
        position: absolute;
        bottom: 20px;
        right: 20px;
        z-index: 100;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
    }

    .control-group {
        background: white;
        border-radius: 8px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }

    .hud-btn {
        width: 36px;
        height: 36px;
        border: none;
        background: white;
        cursor: pointer;
        border-bottom: 1px solid #f1f5f9;
        color: #64748b;
        transition: 0.2s;
    }

    .hud-btn:hover {
        background: #f0f9ff;
        color: #0ea5e9;
    }
</style>