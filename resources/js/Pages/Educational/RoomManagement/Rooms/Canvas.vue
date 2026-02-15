<template>
    <AuthenticatedLayout :header-title="`រចនាប្លង់បន្ទប់៖ ${room.name}`">
        <div class="canvas-page">
            <!-- Toolbar -->
            <div class="toolbar-glass">
                <div class="toolbar-section">
                    <a-button type="text" @click="() => router.visit(`/educational/room-management/floors/${room.floor_id}/rooms`)" class="back-btn">
                        <template #icon><ArrowLeftOutlined /></template>
                    </a-button>
                    <div class="room-title">
                        <h2>{{ room.name }}</h2>
                        <span>{{ room.width }} x {{ room.height }} Grid</span>
                    </div>
                </div>

                <div class="toolbar-divider"></div>

                <div class="toolbar-section">
                    <a-radio-group v-model:value="mode" button-style="solid" class="mode-switcher">
                        <a-radio-button value="place">
                            <PlusOutlined /> ដាក់បរិក្ខារ
                        </a-radio-button>
                        <a-radio-button value="move">
                            <DragOutlined /> ផ្លាស់ទី
                        </a-radio-button>
                    </a-radio-group>

                    <a-select v-model:value="selectedType" placeholder="ជ្រើសរើសប្រភេទបរិក្ខារ" class="type-selector" :disabled="mode !== 'place'">
                        <a-select-option v-for="t in itemTypes" :key="t.id" :value="t.id">
                            <span class="flex items-center gap-2">
                                <span v-if="!t.icon?.startsWith('http')">{{ t.icon || '📦' }}</span>
                                <img v-else :src="t.icon" class="w-4 h-4 object-contain" />
                                {{ t.name }}
                            </span>
                        </a-select-option>
                    </a-select>
                </div>

                <div class="toolbar-section">
                    <a-button @click="refresh" class="action-btn">
                        <template #icon><ReloadOutlined /></template> ធ្វើឱ្យស្រស់
                    </a-button>
                    <a-button type="primary" @click="() => router.visit('/educational/room-management/item-types')" class="action-btn">
                        <template #icon><SettingOutlined /></template> ប្រភេទបរិក្ខារ
                    </a-button>
                </div>
            </div>

            <div class="main-layout">
                <!-- Canvas Area -->
                <div class="canvas-container" ref="canvasContainer">
                    <div class="canvas-wrapper" :style="canvasWrapperStyle">
                        <div class="canvas-grid" :style="gridStyle" ref="canvasRef">
                            <!-- Background Grid Cells -->
                            <template v-for="y in room.height" :key="'row-'+y">
                                <template v-for="x in room.width" :key="'cell-'+x+'-'+y">
                                    <div class="grid-cell" @click="onCellClick(x-1, y-1)">
                                        <span class="coord">{{ x-1 }},{{ y-1 }}</span>
                                    </div>
                                </template>
                            </template>

                            <!-- Items -->
                            <div v-for="it in items" :key="it.id" 
                                class="room-item" 
                                :style="itemStyle(it)"
                                :class="{ 
                                    'is-selected': selectedItem && selectedItem.id === it.id,
                                    'is-dragging': isDragging && selectedItem && selectedItem.id === it.id
                                }"
                                @mousedown.stop="startDrag($event, it)"
                                @touchstart.stop="startDrag($event, it)"
                                @contextmenu.prevent="onItemRightClick($event, it)"
                            >
                                <div class="item-inner">
                                    <div class="item-icon">
                                        <img v-if="it.icon && it.icon.startsWith('http')" :src="it.icon" />
                                        <span v-else>{{ it.icon || '📦' }}</span>
                                    </div>
                                    <div class="item-label">{{ it.code || it.type_name }}</div>
                                </div>
                                <div v-if="selectedItem && selectedItem.id === it.id" class="selection-indicator"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Control Panel (Glassmorphism) -->
                <div class="side-panel-glass">
                    <div class="panel-header">
                        <h3>ព័ត៌មានលម្អិត</h3>
                    </div>

                    <div v-if="selectedItem" class="item-details animate-fade-in">
                        <div class="detail-card">
                            <div class="card-header">
                                <div class="icon-circle">
                                    <span v-if="!selectedItem.icon?.startsWith('http')">{{ selectedItem.icon || '📦' }}</span>
                                    <img v-else :src="selectedItem.icon" />
                                </div>
                                <h4>{{ selectedItem.type_name }}</h4>
                            </div>
                            
                            <a-form layout="vertical" class="mt-4">
                                <a-form-item label="លេខកូដសម្គាល់ (Code)">
                                    <a-input v-model:value="selectedItem.code" @change="updateSelected" placeholder="ឧ. CH-001" />
                                </a-form-item>
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <a-form-item label="ទីតាំង X">
                                        <a-input-number v-model:value="selectedItem.x" :min="0" :max="room.width" @change="updateSelected" class="w-full" />
                                    </a-form-item>
                                    <a-form-item label="ទីតាំង Y">
                                        <a-input-number v-model:value="selectedItem.y" :min="0" :max="room.height" @change="updateSelected" class="w-full" />
                                    </a-form-item>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <a-form-item label="ទទឹង">
                                        <a-input-number v-model:value="selectedItem.width" :min="1" @change="updateSelected" class="w-full" />
                                    </a-form-item>
                                    <a-form-item label="កម្ពស់">
                                        <a-input-number v-model:value="selectedItem.height" :min="1" @change="updateSelected" class="w-full" />
                                    </a-form-item>
                                </div>

                                <a-form-item label="មុំបង្វិល (Rotation)">
                                    <a-slider v-model:value="selectedItem.rotation" :min="0" :max="359" @change="updateSelected" />
                                </a-form-item>

                                <div class="action-buttons">
                                    <a-button type="primary" block @click="saveSelected">រក្សាទុកការផ្លាស់ប្តូរ</a-button>
                                    <div class="flex gap-2">
                                        <a-button danger block @click="deleteItem(selectedItem.id)">លុបចេញ</a-button>
                                        <a-button block @click="deselect">បោះបង់</a-button>
                                    </div>
                                </div>
                            </a-form>
                        </div>
                    </div>

                    <div v-else class="empty-selection">
                        <div class="empty-icon"><CompassOutlined /></div>
                        <p>សូមជ្រើសរើសបរិក្ខារណាមួយដើម្បីកែសម្រួល</p>
                    </div>

                    <!-- Room Stats -->
                    <div class="inventory-stats">
                        <div class="stat-row">
                            <span>សរុបបរិក្ខារ៖</span>
                            <strong>{{ items.length }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Context Menu -->
            <div v-if="contextMenu.visible" class="context-menu-glass" :style="{ left: contextMenu.x + 'px', top: contextMenu.y + 'px' }">
                <div class="menu-item" @click="contextMenuAction('duplicate')">
                    <CopyOutlined /> ថតចម្លង (Duplicate)
                </div>
                <div class="menu-item" @click="contextMenuAction('move')">
                    <DragOutlined /> ផ្លាស់ទី (Move)
                </div>
                <div class="menu-divider"></div>
                <div class="menu-item danger" @click="contextMenuAction('delete')">
                    <DeleteOutlined /> លុបចេញ
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, nextTick } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { 
    ArrowLeftOutlined, 
    PlusOutlined, 
    DragOutlined, 
    ReloadOutlined, 
    SettingOutlined,
    CompassOutlined,
    CopyOutlined,
    DeleteOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    room: Object,
    items: Array,
    item_types: Array
})

// Core State
const items = ref(props.items || [])
const itemTypes = props.item_types || []
const selectedType = ref(itemTypes[0]?.id || null)
const mode = ref('place')
const selectedItem = ref(null)

// Dragging Logic
const isDragging = ref(false)
const dragOffset = reactive({ x: 0, y: 0 })
const dragPosition = reactive({ x: 0, y: 0 })
const canvasRef = ref(null)
const canvasContainer = ref(null)

// Context Menu
const contextMenu = reactive({
    visible: false,
    x: 0,
    y: 0,
    targetItem: null
})

// Config
const CELL_SIZE = 64
const LONG_PRESS_DURATION = 500
let longPressTimer = null

// Styles
const gridStyle = computed(() => ({
    display: 'grid',
    gridTemplateColumns: `repeat(${props.room.width}, ${CELL_SIZE}px)`,
    gridTemplateRows: `repeat(${props.room.height}, ${CELL_SIZE}px)`,
    width: `${props.room.width * CELL_SIZE}px`,
    height: `${props.room.height * CELL_SIZE}px`
}))

const canvasWrapperStyle = computed(() => ({
    padding: '40px',
    minWidth: 'min-content'
}))

// --- Item Logic ---
const itemStyle = (it) => {
    let left = it.x * CELL_SIZE
    let top = it.y * CELL_SIZE
    let zIndex = 1

    if (selectedItem.value?.id === it.id) {
        zIndex = 100
        if (isDragging.value) {
            left = dragPosition.x
            top = dragPosition.y
        }
    }

    return {
        left: `${left}px`,
        top: `${top}px`,
        width: `${it.width * CELL_SIZE - 2}px`,
        height: `${it.height * CELL_SIZE - 2}px`,
        transform: `rotate(${it.rotation || 0}deg)`,
        zIndex
    }
}

// --- Interaction Handlers ---
const onCellClick = async (x, y) => {
    if (contextMenu.visible) return (contextMenu.visible = false)

    if (mode.value === 'place' && selectedType.value) {
        const type = itemTypes.find(t => t.id === selectedType.value)
        // Check bounds
        if (x + (type.width || 1) > props.room.width || y + (type.height || 1) > props.room.height) {
            return message.warning('មិនអាចដាក់នៅតំបន់នេះបានទេ')
        }

        try {
            const res = await axios.post('/educational/room-management/room-items', {
                room_id: props.room.id,
                item_type_id: selectedType.value,
                x, y,
                width: type.width || 1,
                height: type.height || 1,
                rotation: 0
            })
            
            const newItem = {
                ...res.data,
                type_name: type.name,
                icon: type.icon,
                width: type.width || 1,
                height: type.height || 1
            }
            items.value.push(newItem)
            message.success('បានដាក់បរិក្ខាររួចរាល់')
        } catch (e) {
            message.error('បិរាជ័យក្នុងការដាក់បរិក្ខារ')
        }
    } else if (mode.value === 'move' && selectedItem.value) {
        // Simple click-to-move
        if (x + selectedItem.value.width <= props.room.width && y + selectedItem.value.height <= props.room.height) {
            selectedItem.value.x = x
            selectedItem.value.y = y
            updateLocalItem(selectedItem.value)
            await autoSaveMove()
        }
    }
}

const startDrag = (event, it) => {
    // Prevent default to stop scrolling on mobile while dragging
    if (event.type === 'touchstart') {
        // Handle multi-touch or just the first finger
        const touch = event.touches[0];
        initiateDrag(touch.clientX, touch.clientY, it, event.currentTarget);
    } else {
        if (event.button !== 0) return; // Only left click for mouse
        initiateDrag(event.clientX, event.clientY, it, event.currentTarget);
    }
}

const initiateDrag = (clientX, clientY, it, target) => {
    contextMenu.visible = false;
    
    // Auto-select and enable Move mode immediately for 'Easy Touch'
    selectedItem.value = { ...it };
    mode.value = 'move';
    isDragging.value = true;
    
    const rect = target.getBoundingClientRect();
    dragOffset.x = clientX - rect.left;
    dragOffset.y = clientY - rect.top;
    
    dragPosition.x = it.x * CELL_SIZE;
    dragPosition.y = it.y * CELL_SIZE;

    // Unified event listeners
    document.addEventListener('mousemove', handlePointerMove);
    document.addEventListener('mouseup', handlePointerUp);
    document.addEventListener('touchmove', handlePointerMove, { passive: false });
    document.addEventListener('touchend', handlePointerUp);
}

const handlePointerMove = (event) => {
    if (!isDragging.value || !canvasRef.value) return;
    
    // Support both mouse and touch
    const clientX = event.type.startsWith('touch') ? event.touches[0].clientX : event.clientX;
    const clientY = event.type.startsWith('touch') ? event.touches[0].clientY : event.clientY;

    // Prevent scrolling on touch devices
    if (event.type === 'touchmove') event.preventDefault();

    const rect = canvasRef.value.getBoundingClientRect();
    let x = clientX - rect.left - dragOffset.x;
    let y = clientY - rect.top - dragOffset.y;

    // Clamping to grid boundaries
    const maxX = (props.room.width - selectedItem.value.width) * CELL_SIZE;
    const maxY = (props.room.height - selectedItem.value.height) * CELL_SIZE;
    
    dragPosition.x = Math.max(0, Math.min(x, maxX));
    dragPosition.y = Math.max(0, Math.min(y, maxY));
}

const handlePointerUp = async () => {
    if (!isDragging.value) return;
    isDragging.value = false;
    
    document.removeEventListener('mousemove', handlePointerMove);
    document.removeEventListener('mouseup', handlePointerUp);
    document.removeEventListener('touchmove', handlePointerMove);
    document.removeEventListener('touchend', handlePointerUp);

    // Snap to grid
    const gridX = Math.round(dragPosition.x / CELL_SIZE);
    const gridY = Math.round(dragPosition.y / CELL_SIZE);
    
    if (selectedItem.value.x !== gridX || selectedItem.value.y !== gridY) {
        selectedItem.value.x = gridX;
        selectedItem.value.y = gridY;
        updateLocalItem(selectedItem.value);
        await autoSaveMove();
        message.success(`បានប្តូរទីតាំងទៅ (${gridX}, ${gridY})`);
    }
}

const autoSaveMove = async () => {
    if (!selectedItem.value) return
    try {
        await axios.put(`/educational/room-management/room-items/${selectedItem.value.id}`, {
            x: selectedItem.value.x,
            y: selectedItem.value.y,
            rotation: selectedItem.value.rotation,
            width: selectedItem.value.width,
            height: selectedItem.value.height,
            code: selectedItem.value.code
        })
    } catch (e) {
        message.error('មិនអាចរក្សាទុកទីតាំងបានទេ')
    }
}

const saveSelected = async () => {
    if (!selectedItem.value) return
    try {
        await axios.put(`/educational/room-management/room-items/${selectedItem.value.id}`, selectedItem.value)
        updateLocalItem(selectedItem.value)
        message.success('បានរក្សាទុកទិន្នន័យ')
    } catch (e) {
        message.error('ការរក្សាទុកបរាជ័យ')
    }
}

const deleteItem = async (id) => {
    try {
        await axios.delete(`/educational/room-management/room-items/${id}`)
        items.value = items.value.filter(i => i.id !== id)
        if (selectedItem.value?.id === id) selectedItem.value = null
        message.success('បានលុបចេញ')
    } catch (e) {
        message.error('ការលុបបរាជ័យ')
    }
}

const duplicateItem = async (it) => {
    const type = itemTypes.find(t => t.id === it.item_type_id)
    try {
        const res = await axios.post('/educational/room-management/room-items', {
            room_id: props.room.id,
            item_type_id: it.item_type_id,
            x: Math.min(it.x + 1, props.room.width - it.width),
            y: Math.min(it.y, props.room.height - it.height),
            width: it.width,
            height: it.height,
            rotation: it.rotation,
            code: it.code ? `${it.code}-COPY` : null
        })
        const newItem = { ...res.data, type_name: type?.name, icon: type?.icon }
        items.value.push(newItem)
        message.success('បានថតចម្លងរួចរាល់')
    } catch (e) {
        message.error('ការថតចម្លងបរាជ័យ')
    }
}

// --- Helpers ---
const selectItem = (it) => {
    selectedItem.value = { ...it }
}

const deselect = () => {
    selectedItem.value = null
}

const updateLocalItem = (it) => {
    const idx = items.value.findIndex(i => i.id === it.id)
    if (idx !== -1) items.value[idx] = { ...items.value[idx], ...it }
}

const updateSelected = () => {
    if (selectedItem.value) updateLocalItem(selectedItem.value)
}

const onItemRightClick = (event, it) => {
    contextMenu.visible = true
    contextMenu.x = event.clientX
    contextMenu.y = event.clientY
    contextMenu.targetItem = it
    selectItem(it)
}

const contextMenuAction = (action) => {
    const it = contextMenu.targetItem
    contextMenu.visible = false
    if (!it) return
    if (action === 'duplicate') duplicateItem(it)
    else if (action === 'move') mode.value = 'move'
    else if (action === 'delete') deleteItem(it.id)
}

const refresh = () => router.reload()

// Global Click closer for context menu
const onGlobalClick = () => {
    if (contextMenu.visible) contextMenu.visible = false
}

onMounted(() => {
    window.addEventListener('click', onGlobalClick)
})

onUnmounted(() => {
    window.removeEventListener('click', onGlobalClick)
    if (longPressTimer) clearTimeout(longPressTimer)
})
</script>

<style scoped>
.canvas-page {
    height: calc(100vh - 64px);
    display: flex;
    flex-direction: column;
    background: #0f172a; /* Slate 900 */
    overflow: hidden;
    position: relative;
}

/* Toolbar Glass */
.toolbar-glass {
    height: 70px;
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    padding: 0 24px;
    gap: 20px;
    z-index: 1000;
}

.toolbar-section { display: flex; align-items: center; gap: 16px; }
.toolbar-divider { width: 1px; height: 30px; background: rgba(255, 255, 255, 0.1); }

.room-title h2 { color: white; margin: 0; font-size: 16px; font-weight: 700; }
.room-title span { color: #94a3b8; font-size: 11px; }

.back-btn { color: #94a3b8; border-radius: 50%; width: 40px; height: 40px; }
.back-btn:hover { background: rgba(255, 255, 255, 0.1); color: white; }

.type-selector { width: 220px; }

.main-layout {
    flex: 1;
    display: flex;
    position: relative;
    overflow: hidden;
}

/* Canvas Area */
.canvas-container {
    flex: 1;
    overflow: auto;
    background-image: 
        radial-gradient(circle, rgba(255,255,255,0.05) 1px, transparent 1px);
    background-size: 32px 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.canvas-grid {
    background: rgba(15, 23, 42, 0.8);
    position: relative;
    box-shadow: 0 0 100px rgba(0,0,0,0.5);
    border: 1px solid rgba(255,255,255,0.05);
}

.grid-cell {
    border: 0.5px solid rgba(255,255,255,0.02);
    position: relative;
    transition: background 0.2s;
}

.grid-cell:hover {
    background: rgba(59, 130, 246, 0.05);
}

.coord {
    position: absolute;
    top: 2px;
    left: 4px;
    font-size: 8px;
    color: rgba(255, 255, 255, 0.1);
    pointer-events: none;
}

/* Items */
.room-item {
    position: absolute;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.95);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    cursor: grab;
    user-select: none;
    transition: box-shadow 0.2s, transform 0.2s;
}

.room-item.is-selected {
    box-shadow: 0 0 0 3px #3b82f6, 0 10px 15px -3px rgba(0, 0, 0, 0.2);
}

.room-item.is-dragging {
    cursor: grabbing;
    opacity: 0.8;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);
    z-index: 1000 !important;
}

.item-inner {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 4px;
}

.item-icon { font-size: 24px; margin-bottom: 2px; }
.item-icon img { width: 32px; height: 32px; object-fit: contain; }
.item-label { font-size: 10px; font-weight: 700; color: #1e293b; overflow: hidden; text-overflow: ellipsis; max-width: 90%; }

/* Side Panel Glass */
.side-panel-glass {
    width: 360px;
    background: rgba(15, 23, 42, 0.8);
    backdrop-filter: blur(40px);
    border-left: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    flex-direction: column;
    padding: 24px;
    z-index: 50;
    color: white;
}

.panel-header h3 { color: white; font-weight: 700; margin-bottom: 24px; font-size: 18px; }

.detail-card {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 20px;
    padding: 20px;
}

.card-header { display: flex; align-items: center; gap: 16px; margin-bottom: 20px; }
.icon-circle {
    width: 48px; height: 48px; background: white; border-radius: 12px;
    display: flex; align-items: center; justify-content: center; font-size: 24px;
}
.icon-circle img { width: 32px; height: 32px; }
.card-header h4 { margin: 0; color: white; font-size: 16px; }

.empty-selection {
    flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
    color: #475569; text-align: center;
}
.empty-icon { font-size: 48px; margin-bottom: 16px; opacity: 0.2; }

.action-buttons { margin-top: 24px; display: flex; flex-direction: column; gap: 12px; }

.inventory-stats { margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.05); }
.stat-row { display: flex; justify-content: space-between; font-size: 14px; color: #94a3b8; }

/* Context Menu */
.context-menu-glass {
    position: fixed;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    border-radius: 12px;
    padding: 8px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    z-index: 2000;
    min-width: 180px;
}

.menu-item {
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    cursor: pointer;
    display: flex; align-items: center; gap: 10px;
}

.menu-item:hover { background: #eff6ff; color: #2563eb; }
.menu-item.danger { color: #ef4444; }
.menu-item.danger:hover { background: #fef2f2; }

.menu-divider { height: 1px; background: #f1f5f9; margin: 4px 0; }

.animate-fade-in { animation: fadeIn 0.3s ease-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

/* Ant Override */
:deep(.ant-form-item-label > label) { color: #94a3b8 !important; font-size: 12px !important; }
:deep(.ant-input), :deep(.ant-input-number), :deep(.ant-select-selector) {
    background: rgba(255, 255, 255, 0.05) !important;
    border-color: rgba(255, 255, 255, 0.1) !important;
    color: white !important;
}
</style>