<template>

    <AuthenticatedLayout>
    <div class="explorer-root">
        <div class="container-fluid h-100">
               <div class="row h-100">

 
                <!-- ========== SIDEBAR ========== -->
                   <div class="col-2 explorer-sidebar">

                      <a-button @click="goRoot">













  
                        📁 Academic Years
                       </a-button>













  
                </div>

                <!-- ========== CONTENT ========== -->
                <div class="col-10 explorer-content">

                    <!-- TOOLBAR -->
                    <div class="explorer-toolbar">
                           <a-page-header title="Student Explorer" @back="goBack"
                                :back-icon="breadcrumb.length === 0 ? null : undefined">
                                <!-- EXTRA ACTIONS -->

                              <template #breadcrumb>

                                    <a-breadcrumb>
                                        <a-breadcrumb-item @click="goRoot" style="cursor: pointer">
                                            Academic Years
                                       </a-breadcrumb-item>

                                      <a-breadcrumb-item v-for="(b, index) in breadcrumb" :key="index"
                                            @click="goToBreadcrumb(index)" style="cursor: pointer">
                                            {{ b.label }}
                                       </a-breadcrumb-item>
                                    </a-breadcrumb>


                                </template>
                           </a-page-header>








  
                    </div>

                    <!-- EMPTY -->
                    <div v-if="items.length === 0 && students.length === 0" class="empty-state">
                        No data
                    </div>

                    <!-- FOLDERS -->
                       <div v-if="items.length" class="row ">










  
                        <div v-for="item in items" :key="item.type + item.id" class="col-2" @click="open(item)">
                            <div class="folder-tile">
                                   <div class="folder-icon">
                                        <FolderOpenOutlined />

                                    </div>





                                    <div class="folder-name">
                                        {{ item.label }}
                                    </div>
                                </div>
                            </div>
                        </div>



                    <!-- STUDENTS -->
                       <a-table v-if="students.length" :dataSource="students" :rowKey="record => record.id" bordered
                            size="middle">
                            <!-- Avatar -->
                            <a-table-column title="Avatar" width="80">
                                <template #default="{ record }">
                                    <a-avatar :src="record.avatar" :size="48">
                                        👩‍🎓
                                    </a-avatar>
                                </template>
                            </a-table-column>

                          <!-- Student Code -->
                            <a-table-column title="Student Code" dataIndex="code" key="code" />


                         <!-- Student Name -->
                            <a-table-column title="Name" dataIndex="name" key="name" />


                         <!-- Score -->
                            <a-table-column title="ពិន្ទុ" width="120">
                                <template #default="{ record }">
                                    <a-tag color="blue">
                                        {{ record.score ?? 'N/A' }}
                                    </a-tag>
                                </template>
                            </a-table-column>

                          <!-- Actions -->
                            <a-table-column title="Actions" width="200">
                                <template #default>
                                    <a-button type="primary" size="small" :href="`/timetables/pdf
                    ?major_id=${filters?.major}
                    &academic_years_id=${filters.academic_year}
                    &generation_id=${filters.generation_id}
                    &shift_id=${filters.shift}
                    &semester_id=${filters.semester}
                    &year_level=${filters.year_level}`" target="_blank">
                                        📄 Timetable PDF
                                    </a-button>
                               </template>
                            </a-table-column>
                        </a-table>

                     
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
    import { FolderOpenOutlined } from '@ant-design/icons-vue'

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
  


    /* TOOLBAR */
    .explorer-toolbar {
        display: flex;
       align-items: center;
    }


    .breadcrumb-item {
        cursor: pointer;
    }

    .breadcrumb-item:hover {
        text-decoration: underline;
        color: #60a5fa;
    }


    /* FOLDERS */
    .folder-tile {
        text-align: center;
       border-radius: 20px;
        cursor: pointer;
    }


    .folder-icon {
       font-size: 100px;
        display: inline-block;
        /* ចាំបាច់ដាក់ ដើម្បីឱ្យ Transform ដំណើរការ */
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        /* ធ្វើឱ្យវាមានចលនាដូចជ័រ (Bouncy) */
        cursor: pointer;
        color: #ffd666;
        /* ពណ៌ Folder */
    }

  .folder-icon:hover {
        /* ប្រើ scale ដើម្បីបង្រួមរូប ដោយមិនប៉ះពាល់ Layout */
        transform: scale(0.9) rotate(-5deg);
        filter: drop-shadow(0 0 20px rgba(255, 214, 102, 0.8));

        /* ប្តូរពណ៌ Folder ឱ្យភ្លឺជាងមុនបន្តិច */
        color: #ffec3d;
        /* ថែមស្រមោលបន្តិចពេល Hover */
    }

  /* ថែម Effect ពេលចុច */
    .folder-icon:active {
        transform: scale(0.85) rotate(0deg);
    }



</style>
