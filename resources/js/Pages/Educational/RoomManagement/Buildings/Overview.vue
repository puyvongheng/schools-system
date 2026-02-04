<template>
    <AuthenticatedLayout>
        <div class="container">

            <!-- Building Header -->
            <div class="building-header">
                <div class="header-content">
                    <div class="header-main">
                        <div class="badge">ID: {{ building.id }}</div>
                        <h1>{{ building.name }}</h1>
                        <p class="description">{{ building.description || 'No description provided' }}</p>
                    </div>
                    <div class="stats-card">
                        <div class="stat-number">{{ floors.length }}</div>
                        <div class="stat-label">Total Floors</div>
                    </div>
                </div>
                
                <div class="header-info">
                    <div class="info-item">
                        <svg class="icon" viewBox="0 0 24 24">
                            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                        </svg>
                        <span>{{ building.address || 'Address not specified' }}</span>
                    </div>
                    <div class="info-item">
                        <svg class="icon" viewBox="0 0 24 24">
                            <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/>
                        </svg>
                        <span>{{ building.type || 'Educational Building' }}</span>
                    </div>
                </div>
            </div>

            <!-- Floors Section -->
            <div class="floors-section">
                <div class="section-header">
                    <div>
                        <h2>Floors Overview</h2>
                        <p class="subtitle">Click on any room to view details</p>
                    </div>
                    <div class="sort-info">
                        Sorted by: <span class="sort-value">Floor Number (High to Low)</span>
                    </div>
                </div>

                <!-- Floors List -->
                <div class="floors-grid">
                    <div v-for="f in floorsSorted" :key="f.id" class="floor-card">
                        <div class="floor-header">
                            <div class="floor-badge">F{{ f.floor_number }}</div>
                            <div class="floor-title">
                                <h3>Floor {{ f.floor_number }}</h3>
                                <div class="floor-dimensions">{{ f.width }} × {{ f.height }}</div>
                                <div v-if="f.name" class="floor-name">{{ f.name }}</div>
                            </div>
                            <div class="room-count">
                                <div class="count-number">{{ f.rooms?.length || 0 }}</div>
                                <div class="count-label">Rooms</div>
                            </div>
                        </div>

                        <!-- Rooms Grid -->
                        <div class="rooms-container">
                            <div class="grid-label">Room Layout</div>
                            <div class="rooms-grid" :style="{
                                '--grid-cols': f.width,
                                '--grid-rows': f.height
                            }">
                                <div v-for="r in f.rooms" :key="r.id" 
                                     class="room-item" 
                                     :style="{
                                        'grid-column': `${r.x} / span ${r.width}`,
                                        'grid-row': `${r.y} / span ${r.height}`
                                     }"
                                     @click="openRoom(r.id)">
                                    <div class="room-content">
                                        <div class="room-name">{{ r.name }}</div>
                                        <div class="room-dimensions">{{ r.width }}×{{ r.height }}</div>
                                    </div>
                                </div>
                                <!-- Empty grid cells -->
                                <div v-for="cell in f.width * f.height" 
                                     :key="cell" 
                                     class="grid-cell"></div>
                            </div>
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
    /* Base Styles */
    .container {
        min-height: 100vh;
        padding: 20px;
    }

    /* Building Header */
    .building-header {
        background: linear-gradient(135deg, #3b82f6, #6366f1, #8b5cf6);
        border-radius: 24px;
        padding: 40px;
        margin-bottom: 40px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(59, 130, 246, 0.15);
    }

    .building-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        filter: blur(40px);
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 30px;
        position: relative;
        z-index: 2;
    }

    .header-main {
        flex: 1;
    }

    .badge {
        display: inline-block;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        padding: 8px 16px;
        border-radius: 20px;
        color: white;
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 16px;
    }

    .building-header h1 {
        color: white;
        font-size: 36px;
        font-weight: 800;
        margin: 0 0 12px 0;
        letter-spacing: -0.5px;
    }

    .description {
        color: rgba(255, 255, 255, 0.9);
        font-size: 16px;
        line-height: 1.6;
        max-width: 600px;
        margin: 0;
    }

    .stats-card {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        padding: 24px;
        border-radius: 20px;
        text-align: center;
        min-width: 120px;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .stat-number {
        color: white;
        font-size: 32px;
        font-weight: 800;
        line-height: 1;
        margin-bottom: 4px;
    }

    .stat-label {
        color: rgba(255, 255, 255, 0.9);
        font-size: 14px;
        font-weight: 500;
    }

    .header-info {
        display: flex;
        gap: 32px;
        position: relative;
        z-index: 2;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 12px;
        color: rgba(255, 255, 255, 0.9);
    }

    .icon {
        width: 20px;
        height: 20px;
        fill: currentColor;
        opacity: 0.9;
    }

    /* Floors Section */
    .floors-section {
        max-width: 1200px;
        margin: 0 auto;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 32px;
        padding: 0 8px;
    }

    .section-header h2 {
        color: #1e293b;
        font-size: 28px;
        font-weight: 800;
        margin: 0 0 8px 0;
    }

    .subtitle {
        color: #64748b;
        font-size: 14px;
        margin: 0;
    }

    .sort-info {
        color: #64748b;
        font-size: 14px;
    }

    .sort-value {
        color: #3b82f6;
        font-weight: 600;
        margin-left: 4px;
    }

    /* Floors Grid */
    .floors-grid {
        display: grid;
        gap: 24px;
    }

    /* Floor Card */
    .floor-card {
        background: white;
        border-radius: 20px;
        padding: 24px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        border: 1px solid #f1f5f9;
    }

    .floor-card:hover {
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
        border-color: #e2e8f0;
    }

    .floor-header {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 28px;
        padding-bottom: 20px;
        border-bottom: 2px solid #f1f5f9;
    }

    .floor-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #3b82f6, #6366f1);
        color: white;
        font-size: 24px;
        font-weight: 800;
        border-radius: 16px;
        flex-shrink: 0;
    }

    .floor-title {
        flex: 1;
    }

    .floor-title h3 {
        color: #1e293b;
        font-size: 22px;
        font-weight: 700;
        margin: 0 0 6px 0;
    }

    .floor-dimensions {
        color: #64748b;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 4px;
    }

    .floor-name {
        color: #475569;
        font-size: 14px;
        font-style: italic;
    }

    .room-count {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 16px;
        background: #f8fafc;
        border-radius: 16px;
        min-width: 80px;
    }

    .count-number {
        color: #3b82f6;
        font-size: 28px;
        font-weight: 800;
        line-height: 1;
        margin-bottom: 4px;
    }

    .count-label {
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Rooms Container */
    .rooms-container {
        background: #f8fafc;
        border-radius: 16px;
        padding: 24px;
    }

    .grid-label {
        color: #64748b;
        font-size: 14px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .grid-label::before {
        content: '';
        width: 12px;
        height: 12px;
        background: #3b82f6;
        border-radius: 3px;
    }

    /* Rooms Grid */
    .rooms-grid {
        display: grid;
        grid-template-columns: repeat(var(--grid-cols), 1fr);
        grid-template-rows: repeat(var(--grid-rows), 1fr);
        gap: 12px;
        min-height: 400px;
        background: white;
        border: 2px dashed #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        position: relative;
    }

    .grid-cell {
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .grid-cell:hover {
        background: #f1f5f9;
    }

    /* Room Item */
    .room-item {
        background: linear-gradient(135deg, #10b981, #34d399);
        border: 3px solid #10b981;
        border-radius: 12px;
        color: white;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
        z-index: 1;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
    }

    .room-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), transparent);
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .room-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(16, 185, 129, 0.3);
        z-index: 2;
    }

    .room-item:hover::before {
        opacity: 1;
    }

    .room-content {
        padding: 12px;
        text-align: center;
        position: relative;
        z-index: 1;
    }

    .room-name {
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 4px;
        word-break: break-word;
    }

    .room-dimensions {
        font-size: 11px;
        opacity: 0.9;
        font-weight: 500;
        background: rgba(255, 255, 255, 0.2);
        padding: 2px 6px;
        border-radius: 10px;
        display: inline-block;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .container {
            padding: 16px;
        }
        
        .building-header {
            padding: 24px;
        }
        
        .header-content {
            flex-direction: column;
            gap: 24px;
        }
        
        .building-header h1 {
            font-size: 28px;
        }
        
        .header-info {
            flex-direction: column;
            gap: 16px;
        }
        
        .section-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
        }
        
        .floor-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
        }
        
        .rooms-grid {
            gap: 8px;
            padding: 12px;
        }
    }

    @media (max-width: 480px) {
        .building-header {
            padding: 20px;
        }
        
        .stats-card {
            width: 100%;
        }
        
        .floor-card {
            padding: 16px;
        }
        
        .rooms-container {
            padding: 16px;
        }
    }
</style>