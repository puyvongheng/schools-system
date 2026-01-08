<template>
    <AuthenticatedLayout>
        <div class="category-manager">

            <!-- HEADER -->
            <div class="header-section">
                <div>
                    <h1 class="page-title"><appstore-outlined /> Categories Tree</h1>
                    <p class="subtitle">Drag items to reorder or nest them as sub-categories.</p>
                </div>
                <div class="header-actions">
                    <a-button @click="expandAll">Expand All</a-button>
                    <a-button @click="collapseAll">Collapse All</a-button>
                    <a-button type="primary" @click="openCreate">
                        <plus-outlined /> Create Root
                    </a-button>
                </div>
            </div>

            <!-- 🌲 DRAGGABLE TREE -->
            <a-card :bordered="false" class="tree-card">
                
                <div v-if="treeData.length === 0 && !loading" class="empty-state">
                    <a-empty description="No categories found" />
                </div>

                <a-spin :spinning="loading">
                    <a-tree
                        class="draggable-tree"
                        v-model:expandedKeys="expandedKeys"
                        :tree-data="treeData"
                        draggable
                        block-node
                        @drop="onDrop"
                    >
                        <!-- CUSTOM NODE TEMPLATE -->
                        <template #title="{ dataRef }">
                            <div class="tree-node-row">
                                
                                <!-- Left: Icon & Name -->
                                <div class="node-left">
                                    <a-avatar 
                                        :src="dataRef.icon ? '/storage/' + dataRef.icon : null" 
                                        shape="square" size="small" class="node-icon"
                                    >
                                        <template #icon><file-image-outlined /></template>
                                    </a-avatar>
                                    
                                    <span class="node-name">{{ dataRef.name }}</span>
                                    
                                    <span v-if="dataRef.children && dataRef.children.length" class="count-badge">
                                        {{ dataRef.children.length }}
                                    </span>
                                </div>

                                <!-- Right: Status & Actions -->
                                <div class="node-right">
                                    <a-tag :color="dataRef.status === 'active' ? 'green' : 'red'" class="status-tag">
                                        {{ dataRef.status }}
                                    </a-tag>

                                    <div class="actions">
                                        <a-tooltip title="Edit">
                                            <a-button type="text" size="small" @click.stop="openEdit(dataRef)">
                                                <edit-outlined class="text-blue-500" />
                                            </a-button>
                                        </a-tooltip>
                                        
                                        <a-tooltip title="Add Sub-Category">
                                            <a-button type="text" size="small" @click.stop="openCreateSub(dataRef.id)">
                                                <plus-circle-outlined class="text-green-600" />
                                            </a-button>
                                        </a-tooltip>

                                        <a-popconfirm title="Delete?" ok-text="Yes" cancel-text="No" @confirm="deleteCategory(dataRef.id)">
                                            <a-button type="text" danger size="small" @click.stop>
                                                <delete-outlined />
                                            </a-button>
                                        </a-popconfirm>
                                    </div>
                                </div>

                            </div>
                        </template>
                    </a-tree>
                </a-spin>
            </a-card>

            <!-- MODAL (Same as before) -->
            <a-modal v-model:open="modalOpen" :title="isEditing ? 'Edit Category' : 'Create Category'"
                :ok-text="isEditing ? 'Save' : 'Create'" cancel-text="Cancel" :confirm-loading="loadingSubmit"
                @ok="submitForm">
                <!-- ... Form content (same as previous examples) ... -->
                <a-form layout="vertical">
                    <a-form-item label="Name">
                        <a-input v-model:value="form.name" />
                    </a-form-item>
                    <!-- Parent ID is handled automatically by UI, but editable here if needed -->
                    <a-form-item label="Parent Category">
                         <a-tree-select
                            v-model:value="form.parent_id"
                            show-search
                            style="width: 100%"
                            :dropdown-style="{ maxHeight: '400px', overflow: 'auto' }"
                            placeholder="Please select"
                            allow-clear
                            tree-default-expand-all
                            :tree-data="treeData"
                            tree-node-filter-prop="name"
                        >
                        </a-tree-select>
                    </a-form-item>
                    <a-form-item label="Status">
                        <a-select v-model:value="form.status">
                            <a-select-option value="active">Active</a-select-option>
                            <a-select-option value="inactive">Inactive</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-form>
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { ref, onMounted } from "vue";
import axios from "axios";
import { message } from "ant-design-vue";
import { 
    AppstoreOutlined, PlusOutlined, EditOutlined, DeleteOutlined, 
    FileImageOutlined, PlusCircleOutlined 
} from "@ant-design/icons-vue";

// STATE
const treeData = ref([]);
const expandedKeys = ref([]);
const loading = ref(false);
const loadingSubmit = ref(false);
const modalOpen = ref(false);
const isEditing = ref(false);

const form = ref({
    id: null, name: "", parent_id: null, status: "active", sort_order: 0
});

// --- LOAD & TRANSFORM DATA ---
const loadCategories = () => {
    loading.value = true;
    axios.get("/categories").then(res => {
        // Convert flat list to Ant Design Tree Data structure
        treeData.value = buildTree(res.data);
    }).finally(() => loading.value = false);
};

const buildTree = (items) => {
    const map = {};
    const roots = [];
    
    // Transform to Ant Tree Node format (key, title, children)
    const nodes = items.map(item => ({
        ...item,
        key: item.id,      // Ant uses 'key'
        title: item.name,  // Ant uses 'title' (we overrode with slot, but good for search)
        value: item.id,    // For TreeSelect
        children: []
    }));

    nodes.forEach(node => map[node.id] = node);

    nodes.forEach(node => {
        if (node.parent_id && map[node.parent_id]) {
            map[node.parent_id].children.push(node);
        } else {
            roots.push(node);
        }
    });

    // Sort by order
    const sortNodes = (list) => {
        list.sort((a, b) => a.sort_order - b.sort_order);
        list.forEach(node => {
            if (node.children.length) sortNodes(node.children);
        });
    };
    sortNodes(roots);

    return roots;
};

onMounted(loadCategories);

// --- 🌲 DRAG & DROP LOGIC (Ant Design Standard) ---
const onDrop = (info) => {
    const dropKey = info.node.key;
    const dragKey = info.dragNode.key;
    const dropPos = info.node.pos.split('-');
    const dropPosition = info.dropPosition - Number(dropPos[dropPos.length - 1]);

    // This loop logic is standard Ant Design Vue tree manipulation
    const loop = (data, key, callback) => {
        data.forEach((item, index, arr) => {
            if (item.key === key) return callback(item, index, arr);
            if (item.children) return loop(item.children, key, callback);
        });
    };

    const data = [...treeData.value];

    // 1. Find Drag Object
    let dragObj;
    loop(data, dragKey, (item, index, arr) => {
        arr.splice(index, 1);
        dragObj = item;
    });

    // 2. Insert at new location
    if (!info.dropToGap) {
        // Drop INSIDE a node (Become a child)
        loop(data, dropKey, (item) => {
            item.children = item.children || [];
            item.children.push(dragObj);
        });
    } else if (
        (info.node.children || []).length > 0 && // Has children
        info.node.expanded && // Is expanded
        dropPosition === 1 // Dropped at bottom
    ) {
        loop(data, dropKey, (item) => {
            item.children = item.children || [];
            item.children.unshift(dragObj);
        });
    } else {
        // Drop Before/After a node (Reorder siblings)
        let ar;
        let i;
        loop(data, dropKey, (item, index, arr) => {
            ar = arr;
            i = index;
        });
        if (dropPosition === -1) {
            ar.splice(i, 0, dragObj);
        } else {
            ar.splice(i + 1, 0, dragObj);
        }
    }

    treeData.value = data;
    
    // 3. Save to Backend
    saveTreeStructure();
};

// --- SAVE STRUCTURE TO BACKEND ---
const saveTreeStructure = () => {
    // Flatten the tree into an array of { id, parent_id, sort_order }
    const payload = [];
    
    const traverse = (nodes, parentId = null) => {
        nodes.forEach((node, index) => {
            payload.push({
                id: node.id,
                parent_id: parentId,
                sort_order: index
            });
            if (node.children && node.children.length) {
                traverse(node.children, node.id);
            }
        });
    };

    traverse(treeData.value);

    // Send simplified payload
    axios.post('/categories/reorder-tree', { structure: payload })
        .then(() => message.success("Structure Saved"))
        .catch(() => {
            message.error("Save Failed");
            loadCategories(); // Revert
        });
};

// --- ACTIONS ---
const expandAll = () => {
    const keys = [];
    const traverse = (nodes) => nodes.forEach(n => { keys.push(n.key); if (n.children) traverse(n.children); });
    traverse(treeData.value);
    expandedKeys.value = keys;
};
const collapseAll = () => expandedKeys.value = [];

const openCreate = () => {
    isEditing.value = false; modalOpen.value = true;
    form.value = { id: null, name: "", parent_id: null, status: "active" };
};
const openCreateSub = (parentId) => {
    isEditing.value = false; modalOpen.value = true;
    form.value = { id: null, name: "", parent_id: parentId, status: "active" };
};
const openEdit = (node) => {
    isEditing.value = true; modalOpen.value = true;
    form.value = { id: node.id, name: node.name, parent_id: node.parent_id, status: node.status };
};

const submitForm = () => {
    loadingSubmit.value = true;
    let url = isEditing.value ? `/categories/${form.value.id}` : "/categories";
    let method = isEditing.value ? "put" : "post";
    
    axios[method](url, form.value).then(() => {
        modalOpen.value = false; loadCategories(); message.success("Saved!");
    }).finally(() => loadingSubmit.value = false);
};

const deleteCategory = (id) => {
    axios.delete(`/categories/${id}`).then(() => { message.success("Deleted"); loadCategories(); });
};
</script>

<style scoped>
.category-manager { max-width: 900px; margin: 0 auto; padding: 24px; }
.header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-title { font-size: 24px; font-weight: 700; margin: 0; }
.header-actions { display: flex; gap: 8px; }

/* 🌲 TREE ROW STYLING */
.tree-card { border-radius: 8px; overflow: hidden; }

:deep(.ant-tree-node-content-wrapper) {
    width: 100%; /* Make row full width */
    height: auto !important; /* Allow variable height */
    padding: 8px 0;
    transition: background 0.2s;
    border-bottom: 1px solid #f9f9f9;
}
:deep(.ant-tree-node-content-wrapper:hover) {
    background-color: #f0f7ff;
}
:deep(.ant-tree-treenode) {
    width: 100%;
    padding-bottom: 2px;
}

.tree-node-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    padding-right: 12px;
}

.node-left { display: flex; align-items: center; gap: 10px; }
.node-icon { background: #e6f4ff; color: #1890ff; border: 1px solid #bae0ff; }
.node-name { font-weight: 500; font-size: 14px; }
.count-badge { background: #eee; font-size: 10px; padding: 2px 6px; border-radius: 10px; color: #666; }

.node-right { display: flex; align-items: center; gap: 12px; }
.actions { display: flex; gap: 4px; opacity: 0.4; transition: opacity 0.2s; }
.tree-node-row:hover .actions { opacity: 1; }

.empty-state { text-align: center; padding: 40px; }
</style>