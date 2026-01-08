<template>

    <AuthenticatedLayout>
    <div class="explorer-root">
        <div class="container-fluid h-100">
            <div class="row h-100">

                <!-- ========== SIDEBAR ========== -->
                <div class="col-2 explorer-sidebar">
                    <div class="sidebar-header">
                        🖥️ Student Explorer
                    </div>

                    <button class="btn btn-sm btn-outline-secondary w-100" @click="goRoot">
                        📁 Academic Years
                    </button>
                </div>

                <!-- ========== CONTENT ========== -->
                <div class="col-10 explorer-content">

                    <!-- TOOLBAR -->
                    <div class="explorer-toolbar">
                        <a-button  :disabled="breadcrumb.length === 0" @click="goBack">
                            ⬅️ Back
                        </a-button>

                        <!-- BREADCRUMB -->
                        <div class="explorer-breadcrumb">
                            <span class="breadcrumb-item" @click="goRoot">
                                Academic Years
                            </span>

                            <template v-for="(b, index) in breadcrumb" :key="index">
                                <span class="separator"> / </span>
                                <span class="breadcrumb-item" @click="goToBreadcrumb(index)">
                                    {{ b.label }}
                                </span>
                            </template>
                        </div>
                    </div>

                    <!-- EMPTY -->
                    <div v-if="items.length === 0 && students.length === 0" class="empty-state">
                        No data
                    </div>

                    <!-- FOLDERS -->
                    <div v-if="items.length" class="row g-4">
                        <div v-for="item in items" :key="item.type + item.id" class="col-2" @click="open(item)">
                            <div class="folder-tile">
                                <div class="folder-icon">📁</div>
                                <div class="folder-name">
                                    {{ item.label }}
                                </div>
                            </div>
                        </div>
                    </div>



                    <!-- STUDENTS -->
                    <div v-if="students.length" class="row g-4">
                        <div v-for="s in students" :key="s.id" class="col-3">
                            <div class="student-card">

                              <a-avatar :src="s.avatar" :size="64" />

                                <div class="student-icon">👩‍🎓</div>
                                <div class="fw-bold">{{ s.code }}</div>
                                <div class="t">{{ s.name }}</div>
                            </div>
                        </div>




                        <!-- ========== SCORE & ANALYSIS ========== -->
                        <div class="student-meta mt-2">
                            <span class="badge bg-primary">
                                ពិន្ទុ: 
                            </span>

                            
                            <span class="badge ms-2" >
                               <a type="button" target="_blank" :href="`/timetables/pdf?major_id=${filters?.major}&academic_years_id=${filters.academic_year}&generation_id=${filters.generation_id}&shift_id=${filters.shift}&semester_id=${filters.semester}&year_level=${filters.year_level}
                              
                          ` ">

                                    <a-button type="primary">
                                        📄 Open timetable PDF
                                    </a-button>


                                </a>

                            </span>
                        </div>


                    </div>
<!-- 
                    <pre>

{{ props }}
</pre>  -->

                </div>
            </div>
        </div>
    </div>
    </AuthenticatedLayout>

</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import { router } from '@inertiajs/vue3'

    
    const props = defineProps({
        items: {
            type: Array,
            default: () => [],
        },
        students: {
            type: Array,
            default: () => [],
        },
        breadcrumb: {
            type: Array,
            default: () => [],
        },
        filters: {
            type: Object,
            default: () => ({}),
        },
    })


    /* ================= NAVIGATION ================= */

    /* ================= NAVIGATION ================= */

    function goRoot() {
        router.visit('/students_explorer')
    }

    function goBack() {
        const keys = Object.keys(props.filters)
        if (keys.length === 0) return

        const newFilters = { ...props.filters }
        delete newFilters[keys[keys.length - 1]]

        router.visit('/students_explorer', {
            data: newFilters,
            preserveScroll: true,
        })
    }

    function goToBreadcrumb(index) {
        const keys = Object.keys(props.filters).slice(0, index + 1)
        const newFilters = {}

        keys.forEach(k => {
            newFilters[k] = props.filters[k]
        })

        router.visit('/students_explorer', {
            data: newFilters,
            preserveScroll: true,
        })
    }

    function open(item) {
        const newFilters = { ...props.filters }

        if (item.type === 'academic_year') {
            newFilters.academic_year = item.id
            // reset deeper levels
            delete newFilters.semester
            delete newFilters.major
            delete newFilters.year_level
            delete newFilters.shift
        }

        if (item.type === 'semester') {
            newFilters.semester = item.id
            delete newFilters.major
            delete newFilters.year_level
            delete newFilters.shift
        }

        if (item.type === 'major') {
            newFilters.major = item.id
            delete newFilters.year_level
            delete newFilters.shift
        }

        if (item.type === 'year_level') {
            newFilters.year_level = item.id
            delete newFilters.shift
        }

        if (item.type === 'shift') {
            newFilters.shift = item.id
        }

        router.visit('/students_explorer', {
            data: newFilters,
            preserveScroll: true,
        })
    }


</script>

<style scoped>
  

    /* SIDEBAR */
    .explorer-sidebar {
        padding: 12px;
    }

    .sidebar-header {
        font-weight: 600;
        margin-bottom: 12px;
    }

    /* CONTENT */
    .explorer-content {
        padding: 16px;
        overflow-y: auto;
    }

    /* TOOLBAR */
    .explorer-toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    /* BREADCRUMB */
    .explorer-breadcrumb {
        font-size: 14px;
        color: #9ca3af;
    }

    .breadcrumb-item {
        cursor: pointer;
    }

    .breadcrumb-item:hover {
        text-decoration: underline;
        color: #60a5fa;
    }

    .separator {
        margin: 0 4px;
    }



    /* FOLDERS */
    .folder-tile {
        text-align: center;
        padding: 5px;
        border-radius: 8px;
        cursor: pointer;
    }

    .folder-tile:hover {
        background: rgba(255, 255, 255, 0.08);
    }

    .folder-icon {
        font-size: 88px;
    }

    .folder-name {
        margin-top: 6px;
        font-size: 13px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* STUDENTS */
    .student-card {
        background: rgba(255, 255, 255, 0.05);
        padding: 16px;
        border-radius: 10px;
    }

    .student-icon {
        font-size: 32px;
        margin-bottom: 8px;
    }

    /* EMPTY */
    .empty-state {
        text-align: center;
        color: #9ca3af;
        margin-top: 60px;
    }
</style>
