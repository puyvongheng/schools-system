<template>
    <AuthenticatedLayout header-title="🎓 Score Summary">

    
            <a-spin :spinning="loading">

                <a-table :data-source="tableData" :columns="columns" bordered :pagination="false" class="modern-table">
                    <template #bodyCell="{ column, record }">

                        <!-- Editable Score Cells -->
                        <template v-if="editableColumns.includes(column.dataIndex)">

                            <!-- IF editing this cell -->
                            <template v-if="editingCell.record === record && editingCell.key === column.dataIndex">

                                <a-input-number v-model:value="editForm.score" :min="0" :max="100" style="width: 100%"
                                    autofocus @blur="saveInlineEdit" @keyup.enter="saveInlineEdit" />

                            </template>

                            <!-- VIEW mode -->
                            <template v-else>
                                <span class="score-cell" @dblclick="startInlineEdit(record, column)">
                                    {{ record[column.dataIndex] }}
                                </span>
                            </template>

                        </template>

                        <!-- NON-Editable Columns -->
                        <template v-else>
                            {{ record[column.dataIndex] }}
                        </template>

                    </template>
                </a-table>

            </a-spin>


    </AuthenticatedLayout>
</template>


<script setup>
    import { ref, onMounted } from "vue";
    import axios from "axios";
    import { message } from "ant-design-vue";
    import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

    const loading = ref(true);
    const tableData = ref([]);
    const columns = ref([]);
    const editableColumns = ref([]);

    const scoreTypes = ref([]);

    /* -----------------------------
        LOAD DATA
    ------------------------------ */
    const loadScores = async () => {
        loading.value = true;

        const res = await axios.get("/educational/scores");

        tableData.value = res.data.data;
        scoreTypes.value = res.data.score_types;

        // Dynamic columns
        columns.value = [
            { title: "Name", dataIndex: "name" },
            ...scoreTypes.value.map(type => ({
                title: type,
                dataIndex: type,
                align: "center",
            })),
            { title: "Total", dataIndex: "total", align: "center" }
        ];

        editableColumns.value = scoreTypes.value;

        loading.value = false;
    };


    /* -----------------------------
        INLINE EDITING
    ------------------------------ */

    const editingCell = ref({
        record: null,
        key: null
    });

    const editForm = ref({
        score_id: null,
        score: null,
        student_id: null,
        score_type_id: null
    });

    // Start editing
    const startInlineEdit = (record, column) => {
        const type = column.dataIndex;
        const idField = type + "_id";
        const typeIdField = type + "_type_id";

        editForm.value = {
            score_id: record[idField],
            student_id: record.student_id,
            score_type_id: record[typeIdField],
            score: record[type],
            type: type
        };

        editingCell.value = {
            record,
            key: type
        };
    };

    // Save inline edit
    const saveInlineEdit = async () => {
        try {
            await axios.put(`/educational/scores/${editForm.value.score_id}`, {
                score: editForm.value.score,
                student_id: editForm.value.student_id,
                score_type_id: editForm.value.score_type_id
            });

            message.success("Score updated");
            editingCell.value = { record: null, key: null };
            await loadScores();

        } catch (err) {
            console.error(err);
            message.error("Failed to save score");
        }
    };

    onMounted(loadScores);
</script>


<style scoped>
  
    .score-cell {
        cursor: pointer;
        font-weight: 600;
        color: #1677ff;
    }


</style>
