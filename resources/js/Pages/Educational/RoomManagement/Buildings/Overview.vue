<template>
    <AuthenticatedLayout>
        <div class="p-6">

            <!-- Building Debug (temp) -->
            <!-- <pre>{{ building }}</pre> -->

            <!-- Building Header -->
            <div class="building-header shadow-lg">
                <h2 class="text-white text-3xl font-bold">{{ building.name }}</h2>
                <p class="text-white/80 mt-1">
                    Floors: {{ floors.length }}
                </p>
            </div>

            <!-- Floors List -->
            <div v-for="f in floorsSorted" :key="f.id" class="floor-card shadow-md">
                <!-- Floor title -->
                <div class="floor-title">
                    Floor {{ f.floor_number }}
                    <span class="floor-size">({{ f.width }} × {{ f.height }})</span>
                </div>

                <!-- Rooms Grid Layout -->
                <div class="rooms-grid" :style="{
                    gridTemplateColumns: `repeat(${f.width}, 1fr)`,
                    gridAutoRows: '60px'
                }">
                    <div v-for="r in f.rooms" :key="r.id" class="room-box" :style="{
                        gridColumnStart: r.x,
                        gridColumnEnd: r.x + r.width,
                        gridRowStart: r.y,
                        gridRowEnd: r.y + r.height
                    }" @click="openRoom(r.id)">
                        <div class="room-label">
                            {{ r.name }}
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { router } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    const props = defineProps({
        building: Object,
        floors: Array,
    });

    const floorsSorted = props.floors.sort((a, b) => b.floor_number - a.floor_number);

    function openRoom(id) {
        router.get(`/educational/room-management/rooms/${id}/canvas`);
    }
</script>

<style scoped>

    /* -------------------------
   BUILDING HEADER
---------------------------*/
    .building-header {
        width: 100%;
        background: linear-gradient(135deg, #0a4ca8, #0b56b5);
        padding: 40px 10px;
        text-align: center;
        clip-path: polygon(50% 0%, 100% 35%, 100% 100%, 0 100%, 0 35%);
        margin-bottom: 50px;
        border-radius: 0 0 12px 12px;
    }

    /* -------------------------
   FLOOR CARD
---------------------------*/
    .floor-card {
        background: #ffffff;
        border-radius: 10px;
        padding: 18px;
        margin-bottom: 35px;
        border: 2px solid #d6e4ff;
    }

    .floor-title {
        font-size: 20px;
        font-weight: bold;
        color: #003a8c;
        margin-bottom: 12px;
    }

    .floor-size {
        font-size: 14px;
        color: #595959;
        margin-left: 8px;
    }

    /* -------------------------
   ROOMS GRID
---------------------------*/
    .rooms-grid {
        display: grid;
        gap: 8px;
        background: #f8fbff;
        padding: 12px;
        border-radius: 8px;
        border: 1px dashed #91caff;
    }

    /* -------------------------
   ROOM BOX (REAL GRID)
---------------------------*/
    .room-box {
        background: #8ee26b;
        border: 2px solid #52c41a;
        border-radius: 6px;
        color: #003a00;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: 0.2s;
        cursor: pointer;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
    }

    .room-box:hover {
        transform: scale(1.05);
        background: #9ff07b;
    }

    .room-label {
        padding: 4px 6px;
        text-align: center;
    }
</style>
