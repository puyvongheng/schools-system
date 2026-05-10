<template>
    <div class=" min-vh-screen overflow-hidden position-relative animate-fade-in">
        <!-- Modern Floating Header -->
     <a-row justify="space-between" align="middle">

      <!-- LEFT -->
      <a-space align="center">
        <a-avatar shape="circle" size="large" style="background-color:#1677ff;">
          <layout-outlined />
        </a-avatar>

        <a-space direction="vertical" size="0">
          <a-typography-title :level="5" style="margin:0; text-transform:uppercase;">
            Architecture Canvas
          </a-typography-title>

          <a-typography-text type="secondary" style="font-size:10px; letter-spacing:1px;">
            DIGITAL WORKSPACE • ប្លង់ឌីជីថល
          </a-typography-text>
        </a-space>
      </a-space>

      <!-- RIGHT -->
      <a-space>

        <a-button @click="goRooms">
          <template #icon>
            <table-outlined />
          </template>
          Rooms List
        </a-button>

        <a-button type="primary" @click="savePlanLayout">
          <template #icon>
            <save-outlined />
          </template>
          Save Layout
        </a-button>

      </a-space>

    </a-row>


    

        <!-- Whiteboard Canvas container -->
        <div class="position-relative overflow-hidden w-100" style="height: 100vh;">
            
            <!-- Modern Floating Toolbar -->
            <div class="position-absolute top-50 translate-middle-y start-0 z-3 ms-4">
                <div class="bg-body-secondary bg-opacity-90 backdrop-blur-lg p-2 rounded-4 shadow-xl border border-white border-opacity-10 d-flex flex-column gap-2">
                    <a-tooltip title="Zoom In" placement="right"><a-button shape="circle" size="large" @click="zoom(0.1)" class="border-0 shadow-sm"><plus-outlined /></a-button></a-tooltip>
                    <a-tooltip title="Zoom Out" placement="right"><a-button shape="circle" size="large" @click="zoom(-0.1)" class="border-0 shadow-sm"><minus-outlined /></a-button></a-tooltip>
                    <a-divider class="my-1" />
                    <a-tooltip title="Fit to Screen" placement="right"><a-button shape="circle" size="large" @click="fitToScreen" class="border-0 shadow-sm"><fullscreen-exit-outlined /></a-button></a-tooltip>
                    <a-tooltip title="Toggle Grid Snap" placement="right">
                        <a-button shape="circle" size="large" :type="snapToGrid ? 'primary' : 'default'" @click="snapToGrid = !snapToGrid" class="border-0 shadow-sm"><border-outlined /></a-button>
                    </a-tooltip>
                    <a-tooltip title="Smart Auto Align (តម្រៀបបន្ទប់)" placement="right">
                        <a-button shape="circle" size="large" @click="autoAlign" class="border-0 shadow-sm bg-info text-white">
                            <span style="font-size: 16px">🎯</span>
                        </a-button>
                    </a-tooltip>
                    <a-divider class="my-1" />
                    <div class="small text-center fw-black text-secondary py-1" style="font-size: 9px">{{ Math.round(scale * 100) }}%</div>
                </div>
            </div>

            <!-- Canvas Help Overlay -->
            <div class="position-absolute bottom-0 start-50 translate-middle-x z-3 pb-4">
                <div class="bg-dark bg-opacity-75 text-white px-4 py-2 rounded-pill backdrop-blur-md shadow-2xl border border-white border-opacity-10 small fw-bold" style="font-size: 10px;">
                     🖱️ Click + Drag Background to Pan  •  🖱️ Wheel to Zoom  •  🖱️ Drag Cards to Organize
                </div>
            </div>

            <!-- Main Canvas Arena -->
            <div 
                ref="canvasWrapper"
                class="w-full h-full position-relative"
                :class="draggingRoom ? 'cursor-grabbing' : (isPanning ? 'cursor-grabbing' : 'cursor-grab')"
                @mousedown="handleCanvasMouseDown"
                @wheel.prevent="handleWheel"
                style="overflow: hidden; width: 100%; height: 100%;"
            >
                <!-- Live coordinate HUD when dragging -->
                <transition name="fade">
                    <div v-if="draggingRoom" class="position-absolute z-5 bottom-0 end-0 me-4 mb-4 bg-dark bg-opacity-85 text-white px-3 py-2 rounded-3 small fw-bold font-monospace shadow-lg" style="pointer-events: none; font-size: 11px;">
                        📍 X: {{ draggingRoom.pos_x }} &nbsp; Y: {{ draggingRoom.pos_y }}
                        <br><span class="opacity-50">Room {{ draggingRoom.room_number }}</span>
                    </div>
                </transition>

                <div 
                    ref="canvasInner"
                    class="origin-top-left"
                    :style="{ 
                        transform: `translate(${offset.x}px, ${offset.y}px) scale(${scale})`,
                        width: '8000px', 
                        height: '8000px',
                        backgroundImage: 'radial-gradient(var(--bs-border-color-translucent) 1.5px, transparent 1.5px)',
                        backgroundSize: '40px 40px',
                        backgroundColor: 'var(--bs-body-bg)',
                        position: 'absolute',
                        top: 0,
                        left: 0,
                        transformOrigin: '0 0'
                    }"
                >
                    <div 
                        v-for="room in roomList" 
                        :key="room.id"
                        class="position-absolute"
                        :class="{ 
                            'cursor-move': true,
                            'is-dragging': draggingRoom?.id === room.id
                        }"
                        :style="{ 
                            left: room.pos_x + 'px', 
                            top: room.pos_y + 'px', 
                            width: '200px',
                            zIndex: draggingRoom?.id === room.id ? 1000 : 100,
                            transition: draggingRoom?.id === room.id ? 'none' : 'box-shadow 0.2s ease'
                        }"
                        @mousedown.stop.prevent="startDrag($event, room)"
                    >
                        <!-- Right-Click Context Menu -->
                        <a-dropdown :trigger="['contextmenu']">
                            <!-- Premium Room Card UI -->
                            <div 
                                class="bg-body border-0 rounded-4 shadow-sm position-relative overflow-hidden transition-shadow"
                                :class="{ 
                                    'shadow-lg border border-primary border-opacity-25': draggingRoom?.id === room.id,
                                    'pulse-occupied': room.status === 'occupied'
                                }"
                            >
                                <!-- Top Status Accent Bar -->
                                <div class="position-absolute top-0 start-0 end-0" style="height: 4px;" :style="{ backgroundColor: getStatusColorHex(room.status) }"></div>

                                <div class="p-3">
                                    <!-- Room Title Section -->
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h3 class="h6 fw-black text-body mb-0">Room {{ room.room_number }}</h3>
                                            <span class="badge rounded-pill text-uppercase px-2" style="font-size: 8px;" :style="{ backgroundColor: getStatusColorHex(room.status) + '20', color: getStatusColorHex(room.status) }">
                                                {{ room.status }}
                                            </span>
                                            <!-- Show guest name if occupied -->
                                            <div v-if="room.status === 'occupied' && room.bookings?.length" class="mt-1">
                                                <span class="text-primary fw-black" style="font-size: 11px;">👤 {{ room.bookings[0].guest.full_name }}</span>
                                            </div>
                                        </div>
                                        <div class="bg-body-secondary p-1 rounded-3 small fw-black text-primary" style="font-size: 10px;">${{ room.daily_price }}</div>
                                    </div>

                                    <!-- Detail Row -->
                                    <div class="d-flex align-items-center gap-3 pt-2 border-top border-light border-opacity-10">
                                        <div class="d-flex align-items-center gap-1 text-secondary" style="font-size: 10px;">
                                            <span class="fs-6">🛏️</span> <span class="fw-bold">{{ room.bed_count }} Beds</span>
                                        </div>
                                        <div v-if="room.amenities?.includes('AC')" class="text-info" title="Air Con" style="font-size: 11px;">❄️</div>
                                        <div v-if="room.amenities?.includes('WiFi')" class="text-primary" title="WiFi" style="font-size: 11px;">📶</div>
                                    </div>
                                </div>
                            </div>

                            <template #overlay>
                                <a-menu>
                                    <a-menu-item @click="router.get(route('guesthouse.rooms.show', room.id))">
                                        <template #icon><eye-outlined /></template>
                                        Manage Room
                                    </a-menu-item>
                                    <a-menu-item @click="centerRoom(room)">
                                        <template #icon><aim-outlined /></template>
                                        Focus / Center Room
                                    </a-menu-item>
                                    <a-menu-item @click="showEditModal(room)">
                                        <template #icon><edit-outlined /></template>
                                        Edit Details
                                    </a-menu-item>
                                    <a-menu-divider />
                                    <a-menu-item-group title="Set Status (ប្តូរស្ថានភាព)">
                                        <a-menu-item @click="updateQuickStatus(room, 'available')">
                                            <a-badge status="success" text="Available" />
                                        </a-menu-item>
                                        <a-menu-item @click="updateQuickStatus(room, 'occupied')">
                                            <a-badge status="error" text="Occupied" />
                                        </a-menu-item>
                                        <a-menu-item @click="updateQuickStatus(room, 'cleaning')">
                                            <a-badge status="warning" text="Cleaning" />
                                        </a-menu-item>
                                    </a-menu-item-group>
                                    <a-menu-divider />
                                    <a-menu-item danger @click="deleteRoom(room.id)">
                                        <template #icon><delete-outlined /></template>
                                        Delete Room
                                    </a-menu-item>
                                </a-menu>
                            </template>
                        </a-dropdown>

                        <!-- Modern Alignment Guides -->
                        <div v-if="draggingRoom?.id === room.id" class="position-absolute top-50 start-50 translate-middle pointer-events-none w-100 h-100 z-n1">
                            <div class="position-absolute h-100 border-start border-primary border-opacity-10" style="left: 50%; width: 1px; top: -5000px; bottom: -5000px;"></div>
                            <div class="position-absolute w-100 border-top border-primary border-opacity-10" style="top: 50%; height: 1px; left: -5000px; right: -5000px;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Room Modal -->
        <a-modal v-model:open="modalVisible" title="Edit Room Details" @ok="handleSubmit" width="600px">
            <a-form layout="vertical">
                <div class="row g-3">
                    <div class="col-md-6">
                        <a-form-item label="Room Number">
                            <a-input v-model:value="form.room_number" />
                        </a-form-item>
                    </div>
                    <div class="col-md-6">
                        <a-form-item label="Bed Count">
                            <a-input-number v-model:value="form.bed_count" class="w-100" />
                        </a-form-item>
                    </div>
                    <div class="col-md-4">
                        <a-form-item label="Hourly ($)">
                            <a-input-number v-model:value="form.hourly_price" class="w-100" />
                        </a-form-item>
                    </div>
                    <div class="col-md-4">
                        <a-form-item label="Daily ($)">
                            <a-input-number v-model:value="form.daily_price" class="w-100" />
                        </a-form-item>
                    </div>
                    <div class="col-md-4">
                        <a-form-item label="Monthly ($)">
                            <a-input-number v-model:value="form.monthly_price" class="w-100" />
                        </a-form-item>
                    </div>
                    <div class="col-12">
                        <a-form-item label="Amenities">
                            <a-checkbox-group v-model:value="form.amenities">
                                <a-checkbox value="AC">Air Con</a-checkbox>
                                <a-checkbox value="WiFi">WiFi</a-checkbox>
                                <a-checkbox value="TV">TV</a-checkbox>
                                <a-checkbox value="Fridge">Fridge</a-checkbox>
                                <a-checkbox value="Fan">Fan</a-checkbox>
                            </a-checkbox-group>
                        </a-form-item>
                    </div>
                </div>
            </a-form>
        </a-modal>
    </div>
</template>

<script setup>
import { ref, reactive, watch, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { 
    PlusOutlined, 
    MinusOutlined,
    FullscreenExitOutlined,
    BorderOutlined,
    LayoutOutlined,
    TableOutlined,
    SaveOutlined,
    EyeOutlined,
    AimOutlined,
    DeleteOutlined,
    EditOutlined
} from '@ant-design/icons-vue';
import { message, Modal } from 'ant-design-vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps(['rooms']);

const roomList = ref([...props.rooms]);

// Canvas Scale & Offset
const scale = ref(1);
const offset = reactive({ x: 100, y: 100 });
const isPanning = ref(false);
const snapToGrid = ref(true);

const centerRoom = (room) => {
    scale.value = 1.2; // Zoom in a bit
    // Calculate center of parent container (estimated 100vw/100vh)
    const centerX = window.innerWidth / 2;
    const centerY = window.innerHeight / 2;
    
    offset.x = centerX - (room.pos_x * scale.value) - 100;
    offset.y = centerY - (room.pos_y * scale.value) - 100;
};

const updateQuickStatus = (room, status) => {
    room.status = status;
    router.put(route('guesthouse.rooms.update', room.id), {
        ...room,
        status: status
    }, {
        preserveScroll: true,
        onSuccess: () => message.success(`Room ${room.room_number} status updated to ${status}`)
    });
};

const deleteRoom = (id) => {
    Modal.confirm({
        title: 'Are you sure?',
        content: 'This will permanently delete this room.',
        okText: 'Yes, Delete',
        okType: 'danger',
        onOk: () => {
            router.delete(route('guesthouse.rooms.destroy', id), {
                onSuccess: () => message.success('Room deleted')
            });
        }
    });
};

// Modal Edit Handling
const modalVisible = ref(false);
const editingRoom = ref(null);
const form = useForm({
    room_number: '',
    type: 'standard',
    bed_count: 1,
    hourly_price: 0,
    daily_price: 0,
    monthly_price: 0,
    status: 'available',
    description: '',
    amenities: [],
    free_items: [],
});

const showEditModal = (room) => {
    editingRoom.value = room;
    form.room_number = room.room_number;
    form.type = room.type;
    form.bed_count = room.bed_count;
    form.hourly_price = room.hourly_price;
    form.daily_price = room.daily_price;
    form.monthly_price = room.monthly_price;
    form.status = room.status;
    form.description = room.description;
    form.amenities = room.amenities || [];
    form.free_items = room.free_items || [];
    modalVisible.value = true;
};

const handleSubmit = () => {
    form.put(route('guesthouse.rooms.update', editingRoom.value.id), {
        onSuccess: () => {
            modalVisible.value = false;
            message.success('Room updated');
        }
    });
};

const zoom = (delta) => {
    const newScale = scale.value + delta;
    if (newScale >= 0.1 && newScale <= 3) {
        scale.value = Number(newScale.toFixed(2));
    }
};

const handleWheel = (e) => {
    if (e.ctrlKey) {
        const delta = e.deltaY > 0 ? -0.1 : 0.1;
        zoom(delta);
    } else {
        offset.x -= e.deltaX;
        offset.y -= e.deltaY;
    }
};

const fitToScreen = () => {
    scale.value = 1;
    offset.x = 100;
    offset.y = 100;
};

// Panning Logic
const handleCanvasMouseDown = (e) => {
    // Only pan if we clicked the background layer, NOT a card or its children
    if (e.target !== e.currentTarget) return;
    
    isPanning.value = true;
    const startX = e.clientX - offset.x;
    const startY = e.clientY - offset.y;

    const onMouseMove = (moveEvent) => {
        offset.x = moveEvent.clientX - startX;
        offset.y = moveEvent.clientY - startY;
    };

    const onMouseUp = () => {
        isPanning.value = false;
        document.removeEventListener('mousemove', onMouseMove);
        document.removeEventListener('mouseup', onMouseUp);
    };

    document.addEventListener('mousemove', onMouseMove);
    document.addEventListener('mouseup', onMouseUp);
};

const isSpacePressed = ref(false);

const onKeyDown = (e) => { if (e.code === 'Space') isSpacePressed.value = true; };
const onKeyUp = (e) => { if (e.code === 'Space') isSpacePressed.value = false; };

onMounted(() => {
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('keyup', onKeyUp);
});

// ─── Dragging Logic ───────────────────────────────────────────────────────────
const draggingRoom = ref(null);
const dragOffset = reactive({ x: 0, y: 0 });

/**
 * Convert a mouse clientX/Y into canvas-space coordinates.
 * Formula: canvasPos = (clientPos - panOffset) / zoomScale
 */
const clientToCanvas = (clientX, clientY) => ({
    x: (clientX - offset.x) / scale.value,
    y: (clientY - offset.y) / scale.value
});

const startDrag = (event, room) => {
    // Prevent text selection while dragging
    event.preventDefault();

    draggingRoom.value = room;

    // Record where inside the card the user clicked (to avoid snapping card to corner)
    const canvasPos = clientToCanvas(event.clientX, event.clientY);
    dragOffset.x = canvasPos.x - room.pos_x;
    dragOffset.y = canvasPos.y - room.pos_y;

    document.addEventListener('mousemove', onDrag);
    document.addEventListener('mouseup', stopDrag);
};

const onDrag = (event) => {
    if (!draggingRoom.value) return;

    const canvasPos = clientToCanvas(event.clientX, event.clientY);
    let newX = canvasPos.x - dragOffset.x;
    let newY = canvasPos.y - dragOffset.y;

    // Clamp to canvas bounds (don't go negative)
    newX = Math.max(0, newX);
    newY = Math.max(0, newY);

    if (snapToGrid.value) {
        newX = Math.round(newX / 20) * 20;
        newY = Math.round(newY / 20) * 20;
    }

    draggingRoom.value.pos_x = Math.round(newX);
    draggingRoom.value.pos_y = Math.round(newY);
};

const stopDrag = () => {
    draggingRoom.value = null;
    document.removeEventListener('mousemove', onDrag);
    document.removeEventListener('mouseup', stopDrag);
};

watch(() => props.rooms, (newRooms) => {
    roomList.value = [...newRooms];
}, { deep: true });

const savePlanLayout = () => {
    const rooms = roomList.value.map(r => ({
        id: r.id,
        pos_x: r.pos_x,
        pos_y: r.pos_y
    }));

    router.post(route('guesthouse.rooms.save-layout'), { rooms }, {
        preserveScroll: true,
        onSuccess: () => message.success('Canvas layout saved successfully.')
    });
};

const autoAlign = () => {
    Modal.confirm({
        title: 'Smart Auto Align? (តម្រៀបបន្ទប់ដោយស្វ័យប្រវត្តិ)',
        content: 'This will rearrange all rooms into a clean grid based on their room numbers. Do you want to continue?',
        okText: 'Align Now',
        cancelText: 'Cancel',
        onOk: () => {
            // 1. Sort rooms by number (numeric sort if possible)
            const sorted = [...roomList.value].sort((a, b) => {
                const numA = parseInt(a.room_number) || 0;
                const numB = parseInt(b.room_number) || 0;
                return numA - numB;
            });

            const CARD_WIDTH = 200;
            const CARD_HEIGHT = 120;
            const GAP = 40;
            const COLS = 5;

            sorted.forEach((room, index) => {
                const col = index % COLS;
                const row = Math.floor(index / COLS);
                
                room.pos_x = 100 + (col * (CARD_WIDTH + GAP));
                room.pos_y = 100 + (row * (CARD_HEIGHT + GAP));
            });

            roomList.value = sorted;
            message.success('Rooms aligned successfully! Click Save to apply.');
        }
    });
};

const getStatusColorHex = (status) => {
    const colors = {
        available: '#10b981',
        occupied: '#ef4444',
        cleaning: '#f59e0b',
        maintenance: '#64748b'
    };
    return colors[status] || '#3b82f6';
};
</script>

<style scoped>
.cursor-grab { cursor: grab; }
.cursor-grabbing { cursor: grabbing; }

.is-dragging {
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.25) !important;
    transform: scale(1.03);
    transition: transform 0.05s ease, box-shadow 0.05s ease;
    z-index: 2000 !important;
    cursor: grabbing !important;
}

.pulse-occupied {
    animation: pulse-border 3s infinite;
}

@keyframes pulse-border {
    0% { box-shadow: 0 0 0 0 rgba(13, 110, 253, 0.1); }
    70% { box-shadow: 0 0 0 10px rgba(13, 110, 253, 0); }
    100% { box-shadow: 0 0 0 0 rgba(13, 110, 253, 0); }
}

/* Live coordinate HUD fade animation */
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>






