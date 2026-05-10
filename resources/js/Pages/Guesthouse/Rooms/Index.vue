<template>
    <AuthenticatedLayout :header-title="t('guesthouse.title')">
        <PageHeader :title="t('guesthouse.title')">
            <template #title>{{ t('guesthouse.title') }}</template>
            <template #subTitle>{{ t('guesthouse.subtitle') }}</template>
            <template #extra>
                <a-space size="small">
                    <a-button @click="router.get(route('guesthouse.whiteboard'))">
                        <template #icon><layout-outlined /></template>
                        {{ t('guesthouse.actions.whiteboard') }}
                    </a-button>
                    <a-button @click="router.get(route('guesthouse.bookings.index'))">
                        <template #icon><login-outlined /></template>
                        Check-ins
                    </a-button>
                    <a-radio-group v-model:value="viewType" button-style="solid">
                        <a-radio-button value="table"><table-outlined /></a-radio-button>
                        <a-radio-button value="grid"><appstore-outlined /></a-radio-button>
                    </a-radio-group>
                    <BtnCreate @click="showModal()">
                        <template #default>{{ t('guesthouse.actions.add') }}</template>
                    </BtnCreate>
                </a-space>
            </template>
        </PageHeader>

        <!-- Grid View -->
        <div v-if="viewType === 'grid'">
            <draggable
                v-model="roomList"
                @end="handleReorder"
                item-key="id"
                handle=".drag-handle"
                tag="a-row"
                :component-data="{ gutter: [24, 24], class: 'mb-5' }"
            >
                <template #item="{ element }">
                    <a-col :xs="24" :md="12" :lg="8" :xl="6">
                        <a-card class="shadow-sm border-0 rounded-4 hover:shadow-md transition-all position-relative h-100 overflow-hidden">
                            <!-- Status top bar -->
                            <div class="position-absolute top-0 start-0 end-0" style="height: 3px;"
                                 :style="{ backgroundColor: getStatusColorHex(element.status) }"></div>
                            <template #extra>
                                <div class="drag-handle cursor-move text-secondary p-1"><drag-outlined /></div>
                            </template>
                            <template #title>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-3 bg-body-secondary d-flex align-items-center justify-content-center fw-black text-body"
                                         style="width: 32px; height: 32px; font-size: 14px;">
                                        {{ element.room_number }}
                                    </div>
                                    <a-tag :color="getTypeColor(element.type)" class="rounded-pill border-0 px-3">
                                        {{ t('guesthouse.types.' + element.type) }}
                                    </a-tag>
                                </div>
                            </template>

                            <div class="d-flex flex-column gap-2 mb-3">
                                <div class="d-flex justify-content-between small">
                                    <span class="text-secondary fw-bold text-uppercase" style="font-size: 9px;">Pricing:</span>
                                    <span class="fw-black text-body">${{ element.daily_price }}/day</span>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span class="text-secondary fw-bold text-uppercase" style="font-size: 9px;">{{ t('guesthouse.fields.status') }}:</span>
                                    <a-badge :status="getStatusBadge(element.status)" :text="t('guesthouse.status.' + element.status)" class="fw-bold" />
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span class="text-secondary fw-bold text-uppercase" style="font-size: 9px;">{{ t('guesthouse.fields.bed_count') }}:</span>
                                    <span class="fw-bold text-body">{{ element.bed_count }} {{ t('guesthouse.fields.bed_count') }}</span>
                                </div>
                                <!-- Amenity tags -->
                                <div v-if="element.amenities?.length" class="d-flex flex-wrap gap-1 mt-1">
                                    <span v-for="a in getAmenityObjects(element.amenities)" :key="a.name"
                                          class="badge rounded-pill bg-body-secondary text-secondary small"
                                          style="font-size: 9px;">
                                        {{ a.icon }} {{ a.name }}
                                    </span>
                                </div>
                            </div>

                            <hr class="opacity-10 my-3">
                            <div class="d-flex gap-2 justify-content-between align-items-center">
                                <div class="d-flex gap-2">
                                    <a-button v-if="element.status === 'available'" size="small" type="primary" class="rounded-pill px-3 fw-black" @click="showCheckInModal(element)">
                                        {{ t('guesthouse.fields.checkin') }}
                                    </a-button>
                                    <a-button size="small" type="link" @click="viewDetail(element.id)" class="text-decoration-none fw-bold">{{ t('guesthouse.actions.manage') }}</a-button>
                                    <BtnEdit size="small" @click="showModal(element)"/>
                                </div>
                                <a-popconfirm title="Delete this room?" @confirm="deleteRoom(element.id)">
                                    <BtnDelete size="small"/>
                                </a-popconfirm>
                            </div>
                        </a-card>
                    </a-col>
                </template>
            </draggable>
        </div>

        <!-- Table View -->
        <a-card v-else class="shadow-sm border-0 rounded-4 overflow-hidden">
            <a-table :dataSource="rooms" :columns="columns" rowKey="id" :pagination="{ pageSize: 12 }" size="middle">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'room_number'">
                        <span class="fw-black h6 mb-0 text-body">{{ record.room_number }}</span>
                    </template>
                    <template v-if="column.key === 'type'">
                        <a-tag :color="getTypeColor(record.type)" class="rounded-pill px-3">{{ t('guesthouse.types.' + record.type) }}</a-tag>
                    </template>
                    <template v-else-if="column.key === 'status'">
                        <a-badge :status="getStatusBadge(record.status)" :text="t('guesthouse.status.' + record.status)" class="fw-bold text-uppercase" style="font-size: 10px" />
                    </template>
                    <template v-else-if="column.key === 'amenities'">
                        <div class="d-flex flex-wrap gap-1">
                            <a-tag v-for="a in getAmenityObjects(record.amenities)" :key="a.name"
                                   :color="a.color" class="rounded-pill m-0" style="font-size: 10px;">
                                {{ a.icon }} {{ a.name }}
                            </a-tag>
                            <span v-if="!record.amenities?.length" class="text-secondary small fst-italic">None</span>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'daily_price'">
                        <span class="fw-bold text-body">${{ record.daily_price }}</span>
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <a-space size="small">
                            <a-button v-if="record.status === 'available'" size="small" type="primary" class="rounded-pill px-3 fw-black" @click="showCheckInModal(record)">
                                {{ t('guesthouse.fields.checkin') }}
                            </a-button>
                            <a-button size="small" type="link" @click="viewDetail(record.id)" class="fw-bold">{{ t('guesthouse.actions.manage') }}</a-button>
                            <BtnEdit size="small" @click="showModal(record)"/>
                            <a-popconfirm title="Delete?" @confirm="deleteRoom(record.id)">
                                <BtnDelete size="small"/>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </a-card>
     
        <!-- ─── Room Modal ──────────────────────────────────────────────────────────── -->
        <a-modal
            v-model:open="modalVisible"
            :title="editingRoom ? `${t('guesthouse.actions.edit')} ${t('guesthouse.fields.room_number')} ${editingRoom.room_number}` : t('guesthouse.actions.add')"
            @ok="handleSubmit"
            :confirm-loading="form.processing"
            :ok-text="t('global.save')"
            width="680px"
        >
            <a-form layout="vertical" class="mt-2">
                <a-row :gutter="[16, 16]">
                    <!-- Room number & Bed count -->
                    <a-col :span="8">
                        <a-form-item :label="t('guesthouse.fields.room_number')">
                            <a-input v-model:value="form.room_number" placeholder="e.g. 101" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('guesthouse.fields.bed_count')">
                            <a-input-number v-model:value="form.bed_count" :min="1" class="w-100" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <!-- Type dropdown -->
                        <a-form-item :label="t('guesthouse.fields.type')">
                            <a-select v-model:value="form.type" class="w-100">
                                <a-select-option value="standard">
                                    <a-tag color="blue" class="rounded-pill me-1">•</a-tag> {{ t('guesthouse.types.standard') }}
                                </a-select-option>
                                <a-select-option value="deluxe">
                                    <a-tag color="purple" class="rounded-pill me-1">•</a-tag> {{ t('guesthouse.types.deluxe') }}
                                </a-select-option>
                                <a-select-option value="vip">
                                    <a-tag color="orange" class="rounded-pill me-1">•</a-tag> {{ t('guesthouse.types.vip') }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Prices -->
                    <a-col :span="8">
                        <a-form-item :label="t('guesthouse.fields.hourly_price')">
                            <a-input-number v-model:value="form.hourly_price" :min="0" :precision="2" class="w-100">
                                <template #prefix>$</template>
                            </a-input-number>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('guesthouse.fields.daily_price')">
                            <a-input-number v-model:value="form.daily_price" :min="0" :precision="2" class="w-100">
                                <template #prefix>$</template>
                            </a-input-number>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('guesthouse.fields.monthly_price')">
                            <a-input-number v-model:value="form.monthly_price" :min="0" :precision="2" class="w-100">
                                <template #prefix>$</template>
                            </a-input-number>
                        </a-form-item>
                    </a-col>

                    <!-- Status (edit only) -->
                    <a-col v-if="editingRoom" :span="12">
                        <a-form-item :label="t('guesthouse.fields.status')">
                            <a-select v-model:value="form.status" class="w-100">
                                <a-select-option value="available">✅ {{ t('guesthouse.status.available') }}</a-select-option>
                                <a-select-option value="occupied">🔴 {{ t('guesthouse.status.occupied') }}</a-select-option>
                                <a-select-option value="cleaning">🟡 {{ t('guesthouse.status.cleaning') }}</a-select-option>
                                <a-select-option value="maintenance">🔧 {{ t('guesthouse.status.maintenance') }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Description -->
                    <a-col :span="24">
                        <a-form-item :label="t('guesthouse.fields.description')">
                            <a-textarea v-model:value="form.description" :rows="2" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-divider class="my-3" />

                <!-- ─── Amenities multi-select dropdown ─── -->
                <a-form-item>
                    <template #label>
                        <span class="fw-black">{{ t('guesthouse.fields.amenities') }}</span>
                    </template>

                    <div v-if="amenityCatalog.length === 0" class="text-secondary small fst-italic p-2 bg-body-secondary rounded-3">
                        No amenities configured. <a @click="goToSettings" class="text-primary cursor-pointer">Add in Settings →</a>
                    </div>

                    <a-select
                        v-else
                        v-model:value="form.amenities"
                        mode="multiple"
                        placeholder="Select amenities..."
                        class="w-100"
                        :max-tag-count="6"
                        allow-clear
                    >
                        <a-select-option v-for="a in amenityCatalog" :key="a.name" :value="a.name">
                            <span class="me-1">{{ a.icon }}</span>
                            {{ a.name }}
                            <span v-if="a.name_kh" class="text-secondary ms-1 small">({{ a.name_kh }})</span>
                        </a-select-option>
                    </a-select>

                    <!-- Preview tags -->
                    <div v-if="form.amenities?.length" class="d-flex flex-wrap gap-1 mt-2">
                        <a-tag v-for="a in getAmenityObjects(form.amenities)" :key="a.name"
                               :color="a.color" class="rounded-pill">
                            {{ a.icon }} {{ a.name }}
                        </a-tag>
                    </div>
                </a-form-item>

                <!-- ─── Free Items with quantity ─── -->
                <a-form-item>
                    <template #label>
                        <span class="fw-black">{{ t('guesthouse.fields.free_items') }}</span>
                    </template>

                    <div v-if="itemCatalog.length === 0" class="text-secondary small fst-italic p-2 bg-body-secondary rounded-3">
                        No item templates configured. <a @click="goToSettings" class="text-primary cursor-pointer">Add in Settings →</a>
                    </div>

                    <div v-else class="d-flex flex-column gap-2">
                        <div v-for="t in itemCatalog" :key="t.id"
                             class="d-flex align-items-center gap-3 px-3 py-2 rounded-3 bg-body-secondary"
                             :class="{ 'border border-primary border-opacity-25': isItemSelected(t.id) }">
                            <!-- Thumbnail -->
                            <div class="rounded-2 overflow-hidden flex-shrink-0 bg-body" style="width: 38px; height: 38px;">
                                <img v-if="t.image_url" :src="t.image_url" :alt="t.name" class="w-100 h-100 object-fit-cover" />
                                <div v-else class="w-100 h-100 d-flex align-items-center justify-content-center" style="font-size: 18px;">📦</div>
                            </div>
                            <!-- Info -->
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-body small">{{ t.name }}</div>
                                <div v-if="t.name_kh" class="text-secondary" style="font-size: 11px;">{{ t.name_kh }}</div>
                            </div>
                            <!-- Toggle + Quantity -->
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <a-input-number
                                    v-if="isItemSelected(t.id)"
                                    :value="getItemQty(t.id)"
                                    @change="val => setItemQty(t.id, val)"
                                    :min="1"
                                    size="small"
                                    style="width: 64px;"
                                />
                                <a-switch
                                    :checked="isItemSelected(t.id)"
                                    @change="val => toggleItem(t, val)"
                                    size="small"
                                />
                            </div>
                        </div>
                    </div>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- Quick Check-in Modal -->
        <a-modal v-model:visible="checkInModalVisible" :title="t('guesthouse.booking.new_checkin')" @ok="handleCheckIn" width="600px">
            <div v-if="selectedRoomForCheckIn" class="mb-4 p-3 bg-primary bg-opacity-10 rounded-4 d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary text-white d-flex align-items-center justify-content-center fw-black" style="width: 48px; height: 48px; font-size: 18px;">
                    {{ selectedRoomForCheckIn.room_number }}
                </div>
                <div>
                    <div class="fw-black text-primary">{{ t('guesthouse.types.' + selectedRoomForCheckIn.type).toUpperCase() }}</div>
                    <div class="small text-secondary">${{ selectedRoomForCheckIn.hourly_price }}/h | ${{ selectedRoomForCheckIn.daily_price }}/d</div>
                </div>
            </div>
            
            <a-form layout="vertical">
                <a-form-item :label="t('guesthouse.checkin.booking_type')">
                    <a-radio-group v-model:value="checkInForm.booking_type" button-style="solid" class="w-100">
                        <a-radio-button value="hourly" class="w-50 text-center">{{ t('guesthouse.fields.hourly_price') }}</a-radio-button>
                        <a-radio-button value="daily" class="w-50 text-center">{{ t('guesthouse.fields.daily_price') }}</a-radio-button>
                    </a-radio-group>
                </a-form-item>

                <a-divider orientation="left">{{ t('guesthouse.checkin.guest_info') }}</a-divider>
                
                <a-form-item :label="t('guesthouse.checkin.full_name')">
                    <a-input v-model:value="checkInForm.full_name" />
                </a-form-item>
                <a-row :gutter="[16, 16]">
                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.checkin.phone')">
                            <a-input v-model:value="checkInForm.phone" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.checkin.id_card')">
                            <a-input v-model:value="checkInForm.id_card" />
                        </a-form-item>
                    </a-col>
                </a-row>
                <a-form-item :label="t('guesthouse.checkin.nationality')">
                    <a-input v-model:value="checkInForm.nationality" />
                </a-form-item>
                
                <a-form-item :label="t('guesthouse.fields.checkin')">
                    <a-input v-model:value="checkInForm.check_in" type="datetime-local" />
                </a-form-item>

                <a-row :gutter="[16, 16]">
                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.booking.deposit') + ' ($)'">
                            <a-input-number v-model:value="checkInForm.deposit_amount" :min="0" class="w-100" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.checkin.duration')">
                            <a-input-number v-model:value="checkInForm.expected_duration" :min="1" class="w-100" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, watch, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import {
    PlusOutlined,
    LoginOutlined,
    DragOutlined,
    AppstoreOutlined,
    TableOutlined,
    LayoutOutlined,
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import draggable from 'vuedraggable';
import dayjs from 'dayjs';

const { t } = useI18n();

const props = defineProps(['rooms', 'amenityCatalog', 'itemCatalog']);

const roomList = ref([...props.rooms]);
const viewType = ref(localStorage.getItem('gh_room_view') || 'grid');

watch(viewType, v => localStorage.setItem('gh_room_view', v));
watch(() => props.rooms, v => { roomList.value = [...v]; }, { deep: true });

// ─── Amenity helpers ──────────────────────────────────────────────────────────
const getAmenityObjects = (names = []) =>
    (names || []).map(n => props.amenityCatalog.find(a => a.name === n) || { name: n, icon: '⭐', color: 'default' });

// ─── Free item helpers ────────────────────────────────────────────────────────
// form.selectedItems = [{ id, name, quantity }]
const isItemSelected = (id) => form.selectedItems.some(i => i.id === id);
const getItemQty     = (id) => form.selectedItems.find(i => i.id === id)?.quantity || 1;

const toggleItem = (template, checked) => {
    if (checked) {
        form.selectedItems.push({ id: template.id, name: template.name, quantity: 1 });
    } else {
        form.selectedItems = form.selectedItems.filter(i => i.id !== template.id);
    }
};

const setItemQty = (id, qty) => {
    const item = form.selectedItems.find(i => i.id === id);
    if (item) item.quantity = qty;
};

// ─── Table columns ────────────────────────────────────────────────────────────
const columns = computed(() => [
    { title: t('guesthouse.fields.room_number'), dataIndex: 'room_number', key: 'room_number', sorter: (a, b) => a.room_number.localeCompare(b.room_number) },
    { title: t('guesthouse.fields.type'),        dataIndex: 'type',        key: 'type' },
    { title: t('guesthouse.fields.amenities'),   key: 'amenities' },
    { title: t('guesthouse.fields.daily_price'), dataIndex: 'daily_price', key: 'daily_price' },
    { title: t('guesthouse.fields.status'),      dataIndex: 'status',      key: 'status' },
    { title: t('action.action') || 'Action',     key: 'action' },
]);

// ─── Reorder ──────────────────────────────────────────────────────────────────
const handleReorder = () => {
    const orders = roomList.value.map((room, index) => ({ id: room.id, sort_order: index }));
    router.post(route('guesthouse.rooms.reorder'), { orders }, {
        preserveScroll: true,
        onSuccess: () => message.success('Order saved (បានរក្សាទុកលំដាប់)'),
    });
};

// ─── Color helpers ────────────────────────────────────────────────────────────
const getTypeColor = t => ({ standard: 'blue', deluxe: 'purple', vip: 'orange' }[t] || 'default');
const getStatusBadge = s => ({ available: 'success', occupied: 'error', cleaning: 'warning', maintenance: 'default' }[s] || 'default');
const getStatusColorHex = s => ({ available: '#52c41a', occupied: '#f5222d', cleaning: '#faad14', maintenance: '#8c8c8c' }[s] || '#1890ff');

const viewDetail  = id => router.get(route('guesthouse.rooms.show', id));
const goToSettings = () => router.get(route('guesthouse.settings'));

// ─── Modal & Form ─────────────────────────────────────────────────────────────
const modalVisible = ref(false);
const editingRoom  = ref(null);

const form = useForm({
    room_number:   '',
    type:          'standard',
    bed_count:     1,
    hourly_price:  0,
    daily_price:   0,
    monthly_price: 0,
    status:        'available',
    description:   '',
    amenities:     [],        // array of amenity names
    selectedItems: [],        // [{ id, name, quantity }]
});

const showModal = (room = null) => {
    editingRoom.value = room;
    if (room) {
        form.room_number   = room.room_number;
        form.type          = room.type;
        form.bed_count     = room.bed_count;
        form.hourly_price  = room.hourly_price;
        form.daily_price   = room.daily_price;
        form.monthly_price = room.monthly_price;
        form.status        = room.status;
        form.description   = room.description || '';
        form.amenities     = room.amenities || [];
        form.selectedItems = [];   // room items managed separately on Detail page
    } else {
        form.reset();
        form.amenities     = [];
        form.selectedItems = [];
    }
    modalVisible.value = true;
};

const handleSubmit = () => {
    const payload = {
        room_number:   form.room_number,
        type:          form.type,
        bed_count:     form.bed_count,
        hourly_price:  form.hourly_price,
        daily_price:   form.daily_price,
        monthly_price: form.monthly_price,
        status:        form.status,
        description:   form.description,
        amenities:     form.amenities,
        // Send selected items for the controller to upsert
        selected_items: form.selectedItems,
    };

    if (editingRoom.value) {
        form.transform(() => payload).put(route('guesthouse.rooms.update', editingRoom.value.id), {
            onSuccess: () => { modalVisible.value = false; message.success('Room updated!'); },
        });
    } else {
        form.transform(() => payload).post(route('guesthouse.rooms.store'), {
            onSuccess: () => { modalVisible.value = false; message.success('Room created!'); },
        });
    }
};

const deleteRoom = (id) => {
    router.delete(route('guesthouse.rooms.destroy', id), {
        onSuccess: () => message.success('Room deleted'),
    });
};

// ─── Quick Check-in Logic ───────────────────────────────────────────────────
const checkInModalVisible = ref(false);
const selectedRoomForCheckIn = ref(null);
const checkInForm = useForm({
    room_id: null,
    full_name: '',
    phone: '',
    id_card: '',
    nationality: '',
    booking_type: 'hourly',
    check_in: '',
    deposit_amount: 0,
    expected_duration: 1,
});

const showCheckInModal = (room) => {
    selectedRoomForCheckIn.value = room;
    checkInForm.reset();
    checkInForm.room_id = room.id;
    checkInForm.check_in = dayjs().format('YYYY-MM-DDTHH:mm');
    checkInModalVisible.value = true;
};

const handleCheckIn = () => {
    checkInForm.post(route('guesthouse.bookings.check-in'), {
        onSuccess: () => {
            checkInModalVisible.value = false;
            message.success('Check-in successful!');
        },
    });
};
</script>

<style scoped>
.object-fit-cover { object-fit: cover; }
.cursor-pointer   { cursor: pointer; }
</style>






