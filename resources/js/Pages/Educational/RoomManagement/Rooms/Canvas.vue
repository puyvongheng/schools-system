<template>
    <AuthenticatedLayout>

        <BreadcrumbHeader :routes="breadcrumb" />
        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h1 class="text-xl font-bold">Design Room: {{ room.name }}</h1>
                    <div class="text-sm text-gray-500">Size: {{ room.width }} x {{ room.height }}</div>
                </div>

                <div class="flex items-center gap-3">
                    <a-select v-model:value="selectedType" class="w-48" placeholder="Select item type">
                        <a-select-option v-for="t in itemTypes" :key="t.id" :value="t.id">
                            <div class="flex items-center gap-2">
                                <img v-if="t.icon" :src="t.icon" class="option-icon" style=" width: 24px;
    height: 24px;
    object-fit: contain;" />
                                <span>{{ t.name }}</span>
                            </div>
                        </a-select-option>
                    </a-select>

                    <a-button @click="mode = 'place'" :type="mode === 'place' ? 'primary' : 'default'">Place</a-button>
                    <a-button @click="mode = 'move'" :type="mode === 'move' ? 'primary' : 'default'">Move</a-button>
                    <a-button @click="refresh">Refresh</a-button>

                    <a-button type="primary"
                        @click="router.get('/educational/room-management/item-types', { open_create: 1 })">
                        + Add Item Type
                    </a-button>

                </div>
            </div>

            <div class="flex gap-6">
                <div class="canvas" :style="{ width: canvasWidth + 'px' }" ref="canvasRef">
                    <div class="grid"
                        :style="{ gridTemplateColumns: 'repeat(' + room.width + ', var(--cell-size))', gridTemplateRows: 'repeat(' + room.height + ', var(--cell-size))' }">
                        <template v-for="y in room.height" :key="'row-'+y">
                            <template v-for="x in room.width" :key="'cell-'+x+'-'+y">
                                <div class="cell" @click="onCellClick(x - 1, y - 1)">
                                    <div class="cell-coord">{{ x - 1 }},{{ y - 1 }}</div>
                                </div>
                            </template>
                        </template>

                        <div v-for="it in items" :key="it.id" class="item" :style="itemStyle(it)" :class="{
                            'item-selected': selectedItem && selectedItem.id === it.id,
                            'item-dragging': isDragging && selectedItem && selectedItem.id === it.id
                        }" @click.stop="selectItem(it)" @contextmenu.prevent="onItemRightClick($event, it)"
                            @mousedown.stop="startDrag($event, it)" @mouseup.stop="endDrag">
                            <div class="item-content">

                                <img v-if="it.icon" :src="it.icon" class="item-icon" style="width: 40px;
    height: 40px;
    object-fit: contain;
    pointer-events: none;" />


                                <div class="item-code">{{ it.code ?? it.type_name }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="contextMenu.visible" class="context-menu"
                    :style="{ left: contextMenu.x + 'px', top: contextMenu.y + 'px' }">
                    <a-button type="text" block @click="contextMenuAction('move')">Move</a-button>
                    <a-button type="text" block @click="contextMenuAction('edit')">Edit</a-button>
                    <a-button type="text" block @click="contextMenuAction('duplicate')">Duplicate</a-button>
                    <a-popconfirm title="Delete item?" ok-text="Yes" cancel-text="No"
                        @confirm="contextMenuAction('delete')">
                        <a-button type="text" block danger>Delete</a-button>
                    </a-popconfirm>
                </div>

                <div style="width: 320px;">
                    <a-card title="Items in room" class="mb-4">
                        <div v-for="it in items" :key="it.id" class="mb-2 flex justify-between items-center"
                            :class="{ 'bg-blue-100 p-2 rounded': selectedItem && selectedItem.id === it.id }">
                            <div>
                                <div><strong>{{ it.type_name }}</strong></div>
                                <div class="text-sm text-gray-500">pos: {{ it.x }},{{ it.y }} size: {{ it.width }}x{{
                                    it.height }}</div>
                            </div>
                            <div class="flex gap-2">
                                <a-button size="small" @click="startMove(it)">Move</a-button>
                                <a-popconfirm title="Delete item?" ok-text="Yes" cancel-text="No"
                                    @confirm="deleteItem(it.id)">
                                    <a-button size="small" danger>Delete</a-button>
                                </a-popconfirm>
                            </div>
                        </div>
                    </a-card>

                    <a-card title="Selected item" v-if="selectedItem">
                        <div><strong>{{ selectedItem.type_name }}</strong></div>
                        <div class="mt-2">x: <a-input-number v-model:value="selectedItem.x" @change="updateSelected" />
                        </div>
                        <div class="mt-2">y: <a-input-number v-model:value="selectedItem.y" @change="updateSelected" />
                        </div>
                        <div class="mt-2">rotation: <a-input-number v-model:value="selectedItem.rotation"
                                @change="updateSelected" />
                        </div>
                        <div class="mt-3">
                            <a-button type="primary" @click="saveSelected">Save</a-button>
                            <a-button class="ml-2" @click="deselect">Deselect</a-button>
                        </div>
                    </a-card>
                </div>
            </div>
        </div>


    </AuthenticatedLayout>
</template>

<script setup>



    import BreadcrumbHeader from '@/Pages/components/Breadcrumb.vue'



    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref, reactive, onMounted, onUnmounted, nextTick } from 'vue';
    import axios from 'axios';
    import { router } from '@inertiajs/vue3';
    // ASSUMPTION: You have Ant Design Vue installed and configured for message usage
    import { message } from 'ant-design-vue';

    const props = defineProps({
        room: Object,
        items: Array,
        item_types: Array,
    });

    const room = props.room;
    const items = ref(props.items || []);
    const itemTypes = props.item_types || [];

    /* Breadcrumb data */
    const breadcrumb = [
        { breadcrumbName: "Buildings list", url: `/educational/room-management/buildings` },
        { breadcrumbName: "Floors list", goBack: true },
        { breadcrumbName: "Rooms list", goBack: true },
        { breadcrumbName: `Design Room ${room.name}`, goBack: true },
    ]




    const selectedType = ref(null);
    const mode = ref('place');
    const selectedItem = ref(null);

    // Drag State
    const isDragging = ref(false);
    const dragOffset = reactive({ x: 0, y: 0 });
    const dragPosition = reactive({ x: 0, y: 0 });
    const canvasRef = ref(null);
    let longPressTimer = null;

    // Context Menu State
    const contextMenu = reactive({
        visible: false,
        x: 0,
        y: 0,
        targetItem: null,
    });

    // Configuration constants
    const CELL_SIZE = 56;
    const CANVAS_PADDING = 8;
    const LONG_PRESS_DURATION = 500; // 0.5 seconds
    const canvasWidth = room.width * CELL_SIZE;

    // --- Core Item Style Logic ---
    function itemStyle(it) {
        let currentLeft = it.x * CELL_SIZE;
        let currentTop = it.y * CELL_SIZE;
        let currentZIndex = 10;
        let currentCursor = 'pointer';

        if (isDragging.value && selectedItem.value?.id === it.id) {
            currentLeft = dragPosition.x;
            currentTop = dragPosition.y;
            currentZIndex = 30;
            currentCursor = 'grabbing';
        } else if (selectedItem.value?.id === it.id) {
            currentZIndex = 20;
            currentCursor = mode.value === 'move' ? 'grab' : 'pointer';
        }

        const w = it.width * CELL_SIZE;
        const h = it.height * CELL_SIZE;

        return {
            position: 'absolute',
            left: currentLeft + 'px',
            top: currentTop + 'px',
            width: w + 'px',
            height: h + 'px',
            transform: `rotate(${it.rotation || 0}deg)`,
            zIndex: currentZIndex,
            border: '1px solid #ccc',
            background: '#fffbea',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            cursor: currentCursor,
            transition: isDragging.value ? 'none' : 'left 0.2s ease-out, top 0.2s ease-out, border 0.1s ease, box-shadow 0.1s ease',
        };
    }

    // --- Drag and Drop / Long Press Logic ---

    function startDrag(event, it) {
        event.preventDefault();

        // 1. Start Long Press Timer (ចុចអោយយូរ)
        longPressTimer = setTimeout(() => {
            handleLongPress(it);
        }, LONG_PRESS_DURATION);

        // 2. If already in move mode, initiate immediate drag
        if (mode.value === 'move') {
            clearTimeout(longPressTimer);
            selectedItem.value = { ...it };
            startContinuousDrag(event, it);
        }
    }

    function handleLongPress(it) {
        // Only select the item if it wasn't already selected (a quick click is handled by @click)
        if (!selectedItem.value || selectedItem.value.id !== it.id) {
            selectItem(it);
            message.info(`Item '${it.type_name}' selected (Long Press).`);
        }
    }

    function startContinuousDrag(event, it) {
        isDragging.value = true;

        if (!canvasRef.value) return;

        const itemRect = event.currentTarget.getBoundingClientRect();

        dragOffset.x = event.clientX - itemRect.left;
        dragOffset.y = event.clientY - itemRect.top;

        dragPosition.x = it.x * CELL_SIZE;
        dragPosition.y = it.y * CELL_SIZE;

        document.addEventListener('mousemove', handleDrag);
        document.addEventListener('mouseup', endDrag);
    }

    function handleDrag(event) {
        if (!isDragging.value || !selectedItem.value || !canvasRef.value) return;

        const canvasRect = canvasRef.value.getBoundingClientRect();

        let newX = event.clientX - canvasRect.left - CANVAS_PADDING - dragOffset.x;
        let newY = event.clientY - canvasRect.top - CANVAS_PADDING - dragOffset.y;

        const maxLeft = room.width * CELL_SIZE - selectedItem.value.width * CELL_SIZE;
        const maxTop = room.height * CELL_SIZE - selectedItem.value.height * CELL_SIZE;

        dragPosition.x = Math.max(0, Math.min(newX, maxLeft));
        dragPosition.y = Math.max(0, Math.min(newY, maxTop));
    }

    function endDrag() {
        // Stop any pending long press timer
        clearTimeout(longPressTimer);

        if (isDragging.value && selectedItem.value) {
            isDragging.value = false;

            // 1. Calculate the final snapped grid coordinate
            const centerPixelX = dragPosition.x + selectedItem.value.width * CELL_SIZE / 2;
            const centerPixelY = dragPosition.y + selectedItem.value.height * CELL_SIZE / 2;

            const finalGridX = Math.round(centerPixelX / CELL_SIZE - selectedItem.value.width / 2);
            const finalGridY = Math.round(centerPixelY / CELL_SIZE - selectedItem.value.height / 2);

            const clampedX = Math.max(0, Math.min(finalGridX, room.width - selectedItem.value.width));
            const clampedY = Math.max(0, Math.min(finalGridY, room.height - selectedItem.value.height));

            const hasMoved = selectedItem.value.x !== clampedX || selectedItem.value.y !== clampedY;

            selectedItem.value.x = clampedX;
            selectedItem.value.y = clampedY;

            updateLocalItem(selectedItem.value);

            document.removeEventListener('mousemove', handleDrag);
            document.removeEventListener('mouseup', endDrag);

            if (hasMoved) {
                autoSaveMove();
            } else {
                deselect();
            }
        }
    }


    // --- Interaction Logic (Move by Click and Place) ---

    async function onCellClick(x, y) {
        if (contextMenu.visible) {
            contextMenu.visible = false;
            return;
        }

        // Move by Click (btnckih)
        if (mode.value === 'move' && selectedItem.value) {
            // Check if the item fits at the click position
            if (x >= 0 && x + selectedItem.value.width <= room.width &&
                y >= 0 && y + selectedItem.value.height <= room.height) {

                selectedItem.value.x = x;
                selectedItem.value.y = y;
                updateLocalItem(selectedItem.value);
                autoSaveMove();
            } else {
                message.warning('Item does not fit at this position.');
            }
        }

        // Placement mode
        else if (mode.value === 'place' && selectedType.value) {
            const itemType = itemTypes.find(t => t.id === selectedType.value);
            const payload = {
                room_id: room.id,
                item_type_id: selectedType.value,
                x, y,
                width: itemType?.width || 1,
                height: itemType?.height || 1,
                rotation: 0,
            };
            try {
                const res = await axios.post('/educational/room-management/room-items', payload);
                const newItem = {
                    ...res.data,
                    type_name: itemType?.name ?? 'Item',
                    icon: itemType?.icon,
                    width: payload.width,
                    height: payload.height
                };
                items.value.push(newItem);
                message.success(`Item '${newItem.type_name}' placed successfully!`);
            } catch (error) {
                message.error('Failed to place new item.');
            }
        }
    }


    // --- CRUD/Utility Functions ---

    /**
     * Duplicates the selected item.
     */
    async function duplicateItem(it) {
        contextMenu.visible = false;

        const itemType = itemTypes.find(t => t.id === it.item_type_id);

        const payload = {
            room_id: room.id,
            item_type_id: it.item_type_id,
            x: Math.min(it.x + 1, room.width - it.width), // Offset new item by 1 cell
            y: Math.min(it.y + 1, room.height - it.height),
            width: it.width,
            height: it.height,
            rotation: it.rotation,
            code: `${it.code}-copy`
        };

        try {
            const res = await axios.post('/educational/room-management/room-items', payload);
            const newItem = {
                ...res.data,
                type_name: itemType?.name ?? 'Item',
                icon: itemType?.icon,
                width: payload.width,
                height: payload.height
            };
            items.value.push(newItem);
            message.success(`Item '${it.type_name}' duplicated.`);
            selectItem(newItem);
        } catch (error) {
            message.error('Failed to duplicate item.');
        }
    }


    /**
     * Auto-saves position after drag or click-move.
     */
    async function autoSaveMove() {
        if (!selectedItem.value) return;

        try {
            const payload = {
                x: selectedItem.value.x,
                y: selectedItem.value.y,
                width: selectedItem.value.width,
                height: selectedItem.value.height,
                rotation: selectedItem.value.rotation,
            };

            await axios.put(`/educational/room-management/room-items/${selectedItem.value.id}`, payload);

            message.success(`Item '${selectedItem.value.type_name}' moved to (${selectedItem.value.x}, ${selectedItem.value.y}) and **saved**.`);

        } catch (error) {
            console.error("Auto-save failed:", error);
            message.error(`Failed to save move for '${selectedItem.value.type_name}'.`);
        }

        deselect();
    }

    /**
     * Saves item details (from right panel inputs) manually.
     */
    async function saveSelected() {
        if (!selectedItem.value) return;

        try {
            const res = await axios.put(`/educational/room-management/room-items/${selectedItem.value.id}`, selectedItem.value);

            const idx = items.value.findIndex(i => i.id === selectedItem.value.id);
            const itemType = itemTypes.find(t => t.id === selectedItem.value.item_type_id);
            if (idx !== -1) {
                items.value[idx] = {
                    ...res.data,
                    type_name: itemType?.name ?? 'Item',
                    icon: itemType?.icon,
                };
            }
            message.success(`Item '${selectedItem.value.type_name}' details saved manually.`);
        } catch (error) {
            message.error(`Failed to save item details.`);
        }

        deselect();
    }


    function selectItem(it) {
        if (isDragging.value) return;
        selectedItem.value = { ...it };
        mode.value = 'place';
    }

    function deselect() {
        selectedItem.value = null;
        mode.value = 'place';
    }

    function startMove(it) {
        selectedItem.value = { ...it };
        mode.value = 'move';
        contextMenu.visible = false;
    }

    function updateLocalItem(updatedItem) {
        const idx = items.value.findIndex(i => i.id === updatedItem.id);
        if (idx !== -1) {
            items.value[idx] = { ...items.value[idx], ...updatedItem };
        }
    }

    function updateSelected() {
        if (selectedItem.value) {
            updateLocalItem(selectedItem.value);
        }
    }

    async function deleteItem(id) {
        try {
            await axios.delete(`/educational/room-management/room-items/${id}`);
            items.value = items.value.filter(i => i.id !== id);
            if (selectedItem.value && selectedItem.value.id === id) selectedItem.value = null;
            contextMenu.visible = false;
            message.success('Item deleted successfully.');
        } catch (error) {
            message.error('Failed to delete item.');
        }
    }

    function refresh() {
        router.reload();
    }

    // --- Context Menu Handlers ---

    function onItemRightClick(event, it) {
        contextMenu.targetItem = it;
        contextMenu.x = event.clientX;
        contextMenu.y = event.clientY;
        contextMenu.visible = true;
        selectedItem.value = { ...it };
    }

    function contextMenuAction(action) {
        const it = contextMenu.targetItem;
        if (!it) return;

        if (action === 'move') {
            startMove(it);
        } else if (action === 'edit') {
            selectedItem.value = { ...it };
            mode.value = 'place';
        } else if (action === 'duplicate') {
            duplicateItem(it);
        } else if (action === 'delete') {
            // Note: Popconfirm handles deletion confirmation before calling deleteItem
            // We need to ensure the logic here is clean if the popconfirm confirms
            deleteItem(it.id);
        }
    }

    function handleGlobalClick() {
        if (contextMenu.visible) {
            nextTick(() => {
                contextMenu.visible = false;
            });
        }
    }

    onMounted(() => {
        items.value = (props.items || []).map(i => {
            const itemType = itemTypes.find(t => t.id === i.item_type_id);
            return {
                ...i,
                type_name: itemType?.name ?? 'Item',
                icon: itemType?.icon,
                width: i.width || itemType?.width || 1,
                height: i.height || itemType?.height || 1,
            }
        });

        document.addEventListener('click', handleGlobalClick);
    });

    onUnmounted(() => {
        document.removeEventListener('click', handleGlobalClick);
        document.removeEventListener('mousemove', handleDrag);
        document.removeEventListener('mouseup', endDrag);
        if (longPressTimer) clearTimeout(longPressTimer);
    });
</script>

<style scoped>
    .canvas {
        position: relative;
        border: 1px dashed #e5e7eb;
        padding: 8px;
        /* CANVAS_PADDING */
    }

    .grid {
        position: relative;
        display: grid;
        gap: 2px;
        background: #f8fafc;
        --cell-size: 56px;
        width: max-content;
        user-select: none;
        /* Disable text selection */
    }

    .cell {
        width: var(--cell-size);
        height: var(--cell-size);
        background: #fff;
        border: 1px dashed #eef2f7;
        display: flex;
        align-items: flex-start;
        justify-content: flex-start;
        font-size: 10px;
        color: #9ca3af;
        position: relative;
        cursor: crosshair;
    }

    .cell:hover {
        background-color: #f1f5f9;
    }

    .cell-coord {
        padding: 2px;
    }

    .item {
        box-sizing: border-box;
        transition: left 0.2s ease-out, top 0.2s ease-out, border 0.1s ease, box-shadow 0.1s ease, z-index 0s;
        user-select: none;
        /* Disable text selection on the item */
    }

    .item-selected {
        border: 2px solid #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.5);
        z-index: 20 !important;
    }

    .item-dragging {
        cursor: grabbing !important;
        opacity: 0.85;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        border: 2px solid #ef4444 !important;
        transition: none !important;
    }

    .item-content {
        font-size: 12px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .item-code {
        font-weight: 600;
    }

    .context-menu {
        position: fixed;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        z-index: 50;
        padding: 4px 0;
        min-width: 120px;
    }

    .context-menu button {
        text-align: left;
        padding: 8px 12px;
        height: auto;
    }

    .context-menu button:hover {
        background-color: #f3f4f6;
    }
</style>