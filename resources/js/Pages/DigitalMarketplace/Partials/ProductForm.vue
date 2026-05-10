<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import { 
    Form, 
    Input, 
    Select, 
    InputNumber, 
    Checkbox, 
    Button, 
    Upload, 
    message, 
    Divider, 
    Card, 
    Typography,
    Row,
    Col,
    Tooltip,
    Modal,
    Badge,
    Tag,
    Progress
} from 'ant-design-vue';
import { 
    PlusOutlined, 
    DeleteOutlined, 
    UploadOutlined, 
    CloudUploadOutlined,
    PlayCircleOutlined,
    FileTextOutlined,
    AudioOutlined,
    PictureOutlined,
    CodeOutlined,
    SaveOutlined,
    EyeOutlined,
    DollarCircleOutlined,
    CheckCircleOutlined
} from '@ant-design/icons-vue';

const { Title, Text, Paragraph } = Typography;

const props = defineProps({
    product: {
        type: Object,
        default: () => ({})
    },
    isEdit: {
        type: Boolean,
        default: false
    },
    dbCategories: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    _method: props.isEdit ? 'PUT' : 'POST',
    title: props.product.title || '',
    description: props.product.description || '',
    type: props.product.type || 'video',
    category: props.product.category || '',
    child_category: props.product.child_category || '',
    price: props.product.price || 0,
    is_free: props.product.is_free === 1 || props.product.is_free === true,
    thumbnail_file: null,
    product_files: [],
    product_file_titles: [],
    existing_asset_titles: {},
    access_type: props.product.access_type || 'one_time',
    episodes: []
});

const thumbnailList = ref([]);
const productFileList = ref([]);
const previewVisible = ref(false);
const previewImage = ref('');
const previewTitle = ref('');
const thumbnailPreview = ref(props.product.thumbnail || null);
const episodePreviews = ref({});

const productTypes = [
    { label: 'Video', value: 'video', icon: PlayCircleOutlined },
    { label: 'Image', value: 'image', icon: PictureOutlined },
    { label: 'Series (Episodes)', value: 'series', icon: PlayCircleOutlined },
    { label: 'Audio', value: 'audio', icon: AudioOutlined },
    { label: 'File/ZIP', value: 'file', icon: FileTextOutlined },
    { label: 'PRO Account', value: 'account_pro', icon: CodeOutlined },
];

onMounted(() => {
    if (props.isEdit && props.product.thumbnail) {
        thumbnailList.value = [{
            uid: '-1',
            name: 'current_thumbnail.png',
            status: 'done',
            url: props.product.thumbnail,
        }];
    }

    if (props.isEdit && props.product.series && props.product.series.length > 0) {
        const series = props.product.series[0];
        if (series.episodes) {
            form.episodes = series.episodes.map((ep, idx) => ({
                id: ep.id,
                title: ep.title,
                video_url: ep.video_url,
                is_free: ep.is_free === 1 || ep.is_free === true,
                video_file: null,
                fileList: ep.video_url ? [{
                    uid: ep.id.toString(),
                    name: ep.title + '.mp4',
                    status: 'done',
                    url: ep.video_url
                }] : []
            }));
            
            series.episodes.forEach((ep, idx) => {
                if (ep.video_url) episodePreviews.value[idx] = ep.video_url;
            });
        }
    }

    if (props.isEdit && props.product.assets) {
        props.product.assets.forEach(asset => {
            form.existing_asset_titles[asset.id] = asset.title || props.product.title;
        });
    }

    if (!props.isEdit && form.type === 'series' && form.episodes.length === 0) {
        addEpisode();
    }
});

const currentSubCategories = computed(() => {
    return props.dbCategories.filter(cat => cat.parent_type === form.type && !cat.parent_id);
});

const currentChildCategories = computed(() => {
    const parent = props.dbCategories.find(cat => cat.name === form.category && cat.parent_type === form.type);
    return parent?.children || [];
});

const handleThumbnailChange = (info) => {
    const file = info.fileList[info.fileList.length - 1]?.originFileObj;
    if (file && file.size > 5 * 1024 * 1024) {
        message.error('Thumbnail must be smaller than 5MB!');
        return;
    }
    
    if (info.fileList.length > 0) {
        form.thumbnail_file = info.fileList[info.fileList.length - 1].originFileObj;
        thumbnailList.value = [info.fileList[info.fileList.length - 1]];
        if (file) thumbnailPreview.value = URL.createObjectURL(file);
    } else {
        form.thumbnail_file = null;
        thumbnailList.value = [];
        thumbnailPreview.value = props.product.thumbnail || null;
    }
};

const handleProductFilesChange = (info) => {
    form.product_files = info.fileList.map(file => file.originFileObj).filter(f => f);
    productFileList.value = info.fileList;
    
    // Auto-fill titles for new files
    if (form.product_file_titles.length < form.product_files.length) {
        for (let i = form.product_file_titles.length; i < form.product_files.length; i++) {
            form.product_file_titles.push(form.title || 'Untitled Asset');
        }
    }
};

const deleteExistingAsset = (id) => {
    if (confirm('Permanently delete this file from the product?')) {
        router.delete(route('digital-marketplace.asset.destroy', id), {
            onSuccess: () => {
                message.success('File removed');
                delete form.existing_asset_titles[id];
            }
        });
    }
};

const addEpisode = () => {
    form.episodes.push({
        title: '',
        video_file: null,
        fileList: [],
        is_free: false
    });
};

const removeEpisode = (index) => {
    form.episodes.splice(index, 1);
    delete episodePreviews.value[index];
};

const handleEpisodeFileChange = (index, info) => {
    const file = info.fileList[info.fileList.length - 1]?.originFileObj;
    if (file && file.size > 1024 * 1024 * 1024) {
        message.error('Episode video must be smaller than 1GB!');
        return;
    }

    if (info.fileList.length > 0) {
        form.episodes[index].video_file = info.fileList[info.fileList.length - 1].originFileObj;
        form.episodes[index].fileList = [info.fileList[info.fileList.length - 1]];
        if (file) episodePreviews.value[index] = URL.createObjectURL(file);
    } else {
        form.episodes[index].video_file = null;
        form.episodes[index].fileList = [];
        delete episodePreviews.value[index];
    }
};

const submit = () => {
    const routeName = props.isEdit ? 'digital-marketplace.update' : 'digital-marketplace.store';
    const routeParam = props.isEdit ? props.product.id : null;

    form.post(route(routeName, routeParam), {
        forceFormData: true,
        onSuccess: () => {
            message.success(props.isEdit ? 'Updated successfully!' : 'Created successfully!');
        },
        onError: (errors) => {
            if (form.progress?.total > 40 * 1024 * 1024) {
                message.error('File might be too large for the server. Please check your PHP upload_max_filesize limit.');
            }
            Object.values(errors).forEach(err => message.error(err));
        }
    });
};

const handlePreview = (url, title) => {
    previewImage.value = url;
    previewTitle.value = title;
    previewVisible.value = true;
};

const formatSize = (bytes) => {
    if (!bytes) return '0 MB';
    return (bytes / 1024 / 1024).toFixed(2) + ' MB';
};

const getCategoryIcon = (type) => {
    const cat = productTypes.find(c => c.value === type);
    return cat ? cat.icon : FileTextOutlined;
};

watch(() => form.type, (newType) => {
    form.category = ''; 
    form.child_category = ''; 
    if (newType === 'series' && form.episodes.length === 0) {
        addEpisode();
    }
});

watch(() => form.category, () => {
    form.child_category = ''; 
});
</script>

<template>
    <div class="product-form-container">
        <!-- Progress Overlay during upload -->
        <Modal :open="form.processing" :footer="null" :closable="false" centered width="400px">
            <div class="p-4 text-center">
                <Progress 
                    type="circle" 
                    :percent="form.progress?.percentage || 0" 
                    :stroke-color="{ '0%': '#6366f1', '100%': '#a855f7' }"
                />
                <Title :level="4" class="mt-4 mb-2">Uploading Content...</Title>
                <div v-if="form.progress" class="text-muted">
                    <Text strong class="fs-5">{{ form.progress.percentage }}%</Text>
                    <div class="mt-2">
                        <Tag color="blue">{{ formatSize(form.progress.loaded) }}</Tag> 
                        <span class="mx-2">/</span>
                        <Tag>{{ formatSize(form.progress.total) }}</Tag>
                    </div>
                </div>
                <Paragraph type="secondary" class="mt-3 small">Please don't close this window until the process is complete.</Paragraph>
            </div>
        </Modal>

        <Row :gutter="[32, 32]">
            <!-- Left: Form Fields -->
            <Col :xs="24" :lg="16">
                <Card class="modern-form-card border-0 shadow-sm mb-4">
                    <Title :level="4" class="fw-bold mb-4">Core Information</Title>
                    <Form layout="vertical">
                        <Form.Item label="Product Title" required :validate-status="form.errors.title ? 'error' : ''" :help="form.errors.title">
                            <Input v-model:value="form.title" size="large" placeholder="Enter a catchy title" class="rounded-3" />
                        </Form.Item>

                        <Form.Item label="Description" :validate-status="form.errors.description ? 'error' : ''" :help="form.errors.description">
                            <Input.TextArea v-model:value="form.description" :rows="6" placeholder="Tell buyers exactly what they get..." class="rounded-3" />
                        </Form.Item>

                        <Row :gutter="16">
                            <Col :span="12">
                                <Form.Item label="Asset Type" required>
                                    <Select v-model:value="form.type" size="large" class="w-100 rounded-3">
                                        <Select.Option v-for="type in productTypes" :key="type.value" :value="type.value">
                                            <component :is="type.icon" class="me-2" /> {{ type.label }}
                                        </Select.Option>
                                    </Select>
                                </Form.Item>
                            </Col>
                        </Row>

                        <Row :gutter="16">
                            <Col :span="12">
                                <Form.Item label="Sub-Category" :help="form.errors.category" :validate-status="form.errors.category ? 'error' : ''">
                                    <Select v-model:value="form.category" size="large" class="w-100 rounded-3" placeholder="Select sub-type">
                                        <Select.Option v-for="cat in currentSubCategories" :key="cat.id" :value="cat.name">
                                            <div class="d-flex align-items-center gap-2">
                                                <img v-if="cat.logo_url" :src="cat.logo_url" width="20" height="20" class="rounded-circle object-fit-cover" />
                                                <component v-else-if="cat.icon" :is="cat.icon" />
                                                {{ cat.name }}
                                            </div>
                                        </Select.Option>
                                    </Select>
                                </Form.Item>
                            </Col>
                            <Col :span="12" v-if="currentChildCategories.length > 0">
                                <Form.Item label="Topic (Specific Category)" :help="form.errors.child_category" :validate-status="form.errors.child_category ? 'error' : ''">
                                    <Select v-model:value="form.child_category" size="large" class="w-100 rounded-3" placeholder="Select specific topic">
                                        <Select.Option v-for="child in currentChildCategories" :key="child.id" :value="child.name">
                                            <div class="d-flex align-items-center gap-2">
                                                <img v-if="child.logo_url" :src="child.logo_url" width="20" height="20" class="rounded-circle object-fit-cover" />
                                                <component v-else-if="child.icon" :is="child.icon" />
                                                {{ child.name }}
                                            </div>
                                        </Select.Option>
                                    </Select>
                                </Form.Item>
                            </Col>
                        </Row>
                        
                        <Row :gutter="16">
                            <Col :span="12">
                                <Form.Item label="Billing Model" required>
                                    <Select v-model:value="form.access_type" size="large" class="w-100 rounded-3">
                                        <Select.Option value="one_time">Single Payment</Select.Option>
                                        <Select.Option value="subscription">Subscription Required</Select.Option>
                                    </Select>
                                </Form.Item>
                            </Col>
                        </Row>
                    </Form>
                </Card>

                <Card class="modern-form-card border-0 shadow-sm">
                    <Title :level="4" class="fw-bold mb-4">Pricing & Monetization</Title>
                    <div class="pricing-control p-4 rounded-4 mb-4" :class="{ 'is-free': form.is_free }">
                        <Row :gutter="24" align="middle">
                            <Col :span="14">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="price-icon-box">
                                        <DollarCircleOutlined v-if="!form.is_free" />
                                        <Tag color="success" v-else>FREE</Tag>
                                    </div>
                                    <div>
                                        <Text strong class="d-block fs-5">Set Your Price</Text>
                                        <Text type="secondary">Buyers will pay this amount in USD</Text>
                                    </div>
                                </div>
                            </Col>
                            <Col :span="10">
                                <InputNumber 
                                    v-model:value="form.price" 
                                    :min="0" 
                                    size="large" 
                                    class="w-100 price-input" 
                                    :disabled="form.is_free"
                                    prefix="$"
                                />
                            </Col>
                        </Row>
                        <Divider class="my-4" />
                        <Checkbox v-model:checked="form.is_free" class="fw-bold">Make this product 100% free for all users</Checkbox>
                    </div>

                    <!-- Series/Episodes Section -->
                    <div v-if="form.type === 'series'" class="episodes-manager mt-5">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <Title :level="4" class="m-0 fw-bold">Curriculum Content</Title>
                            <Button type="primary" ghost class="rounded-pill" @click="addEpisode">
                                <PlusOutlined /> Add New Lesson
                            </Button>
                        </div>

                        <div v-for="(episode, index) in form.episodes" :key="index" class="episode-edit-card mb-3 p-4 shadow-sm">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <Title :level="5" class="m-0">Lesson {{ index + 1 }}</Title>
                                <Button danger type="text" shape="circle" @click="removeEpisode(index)">
                                    <DeleteOutlined />
                                </Button>
                            </div>
                            
                            <Row :gutter="16">
                                <Col :xs="24" :md="16">
                                    <Form.Item label="Lesson Title" required>
                                        <Input v-model:value="episode.title" placeholder="e.g. Setting up the environment" class="rounded-3" />
                                    </Form.Item>
                                    <Checkbox v-model:checked="episode.is_free" class="mb-3">Allow Free Preview</Checkbox>
                                    
                                    <Upload
                                        :file-list="episode.fileList"
                                        @change="(info) => handleEpisodeFileChange(index, info)"
                                        :before-upload="() => false"
                                        :max-count="1"
                                        accept="video/*"
                                    >
                                        <Button block class="rounded-3 border-dashed py-4 h-auto">
                                            <div class="d-flex align-items-center justify-content-center gap-2">
                                                <CloudUploadOutlined class="fs-4" />
                                                <div class="text-start">
                                                    <div class="fw-bold">{{ (isEdit && episode.video_url) ? 'Change Video' : 'Upload Video' }}</div>
                                                    <div class="small text-muted">MP4, MOV, or WEBM (Max 1GB)</div>
                                                </div>
                                            </div>
                                        </Button>
                                    </Upload>
                                    
                                    <!-- File Info if selected -->
                                    <div v-if="episode.video_file" class="mt-2 text-primary small d-flex align-items-center gap-1">
                                        <CheckCircleOutlined /> Selected: {{ formatSize(episode.video_file.size) }}
                                    </div>
                                </Col>
                                <Col :xs="24" :md="8">
                                    <div class="video-preview-box rounded-4 overflow-hidden border">
                                        <div v-if="episodePreviews[index]" class="h-100 position-relative">
                                            <video :src="episodePreviews[index]" class="w-100 h-100 object-fit-cover"></video>
                                            <div class="preview-overlay">
                                                <Button shape="circle" icon="EyeOutlined" @click="handlePreview(episodePreviews[index], episode.title)" />
                                            </div>
                                        </div>
                                        <div v-else class="h-100 d-flex flex-column align-items-center justify-content-center bg-light text-muted">
                                            <PlayCircleOutlined class="fs-1 mb-2" />
                                            <Text type="secondary" class="small">No Video</Text>
                                        </div>
                                    </div>
                                </Col>
                            </Row>
                        </div>
                    </div>

                    <!-- Single File Upload -->
                    <div v-else class="mt-5">
                        <Title :level="4" class="fw-bold mb-4">Content Files</Title>
                        
                        <!-- Existing Assets (Edit Mode) -->
                        <div v-if="isEdit && Object.keys(form.existing_asset_titles).length > 0" class="mb-5">
                            <Title :level="5" class="mb-3 text-muted">Currently Published Files</Title>
                            <div v-for="asset in product.assets" :key="asset.id" class="asset-edit-row p-3 rounded-4 mb-2 d-flex align-items-center gap-3">
                                <div class="asset-icon text-primary"><component :is="getCategoryIcon(product.type)" /></div>
                                <div class="flex-grow-1">
                                    <Input v-model:value="form.existing_asset_titles[asset.id]" placeholder="Asset Title" class="rounded-pill border-0 bg-light px-3" />
                                </div>
                                <Button danger type="text" shape="circle" @click="deleteExistingAsset(asset.id)"><DeleteOutlined /></Button>
                            </div>
                        </div>

                        <Upload.Dragger
                            multiple
                            :file-list="productFileList"
                            @change="handleProductFilesChange"
                            :before-upload="() => false"
                        >
                            <p class="ant-upload-drag-icon"><CloudUploadOutlined /></p>
                            <p class="ant-upload-text fw-bold">Add files to this product</p>
                            <p class="ant-upload-hint text-muted px-4">Drag and drop ZIP, PDF, or media files. Total selected: {{ formatSize(productFileList.reduce((acc, f) => acc + (f.size || 0), 0)) }}</p>
                        </Upload.Dragger>

                        <!-- Titles for NEW Files -->
                        <div v-if="productFileList.length > 0" class="mt-4">
                            <Title :level="5" class="mb-3">Name Your Uploads</Title>
                            <div v-for="(file, index) in productFileList" :key="index" class="p-3 rounded-4 mb-2 bg-light border-dashed">
                                <Row :gutter="16" align="middle">
                                    <Col :span="18">
                                        <Form.Item :label="'Title for ' + file.name" class="mb-0 fw-bold">
                                            <Input v-model:value="form.product_file_titles[index]" placeholder="e.g. Intro Video" class="rounded-pill" />
                                        </Form.Item>
                                    </Col>
                                    <Col :span="6" class="text-end">
                                        <Tag color="blue">{{ formatSize(file.size) }}</Tag>
                                    </Col>
                                </Row>
                            </div>
                        </div>
                    </div>
                </Card>
            </Col>

            <!-- Right: Thumbnail & Summary -->
            <Col :xs="24" :lg="8">
                <Card class="modern-form-card border-0 shadow-sm sticky-sidebar">
                    <Title :level="4" class="fw-bold mb-4">Visual Identity</Title>
                    
                    <div class="thumbnail-preview-container mb-4">
                        <div class="preview-main rounded-4 overflow-hidden border mb-3">
                            <img :src="thumbnailPreview || '/placeholder-thumb.png'" class="w-100 h-100 object-fit-cover" alt="thumbnail">
                        </div>
                        
                        <Upload
                            :file-list="thumbnailList"
                            @change="handleThumbnailChange"
                            :before-upload="() => false"
                            :max-count="1"
                            accept="image/*"
                            class="w-100"
                        >
                            <Button block size="large" class="rounded-pill">
                                <template #icon><PictureOutlined /></template>
                                {{ thumbnailPreview ? 'Change Thumbnail' : 'Upload Thumbnail' }}
                            </Button>
                        </Upload>
                        <div v-if="form.thumbnail_file" class="mt-2 text-center text-muted small">
                            File size: {{ formatSize(form.thumbnail_file.size) }}
                        </div>
                    </div>

                    <Divider />

                    <div class="form-final-actions d-grid gap-3">
                        <Button 
                            type="primary" 
                            size="large" 
                            class="rounded-pill px-4 shadow-sm w-100 h-auto py-3 fw-bold fs-5 gradient-btn" 
                            @click="submit" 
                            :loading="form.processing"
                        >
                            <template #icon><SaveOutlined /></template>
                            {{ isEdit ? 'Update Changes' : 'Publish Product' }}
                        </Button>
                        <Button block size="large" class="rounded-pill" @click="$inertia.visit(route('digital-marketplace.index'))">
                            Cancel & Return
                        </Button>
                    </div>

                    <Divider class="my-4" />
                    
                    <div class="summary-section">
                        <Title :level="5" class="mb-3">Content Summary</Title>
                        <div class="summary-item mb-2">
                            <CheckCircleOutlined class="text-success me-2" />
                            <Text>Type: </Text><Tag color="blue" class="ms-1">{{ form.type }}</Tag>
                        </div>
                        <div class="summary-item mb-4">
                            <CheckCircleOutlined class="text-success me-2" />
                            <Text>Billing: </Text><Tag color="purple" class="ms-1">{{ form.access_type }}</Tag>
                        </div>
                        
                        <Alert type="info" show-icon class="rounded-3 border-0">
                            <template #message>
                                <Text strong class="small">SEO & Optimization</Text>
                            </template>
                            <template #description>
                                <span class="small">Images and videos are automatically optimized for fast global delivery.</span>
                            </template>
                        </Alert>
                    </div>
                </Card>
            </Col>
        </Row>

        <!-- Preview Modal -->
        <Modal :open="previewVisible" :title="previewTitle" :footer="null" @cancel="previewVisible = false" width="800px" centered>
            <div class="p-3">
                <video v-if="previewImage.includes('.mp4') || previewImage.includes('video')" :src="previewImage" controls class="w-100 rounded-4 shadow-lg"></video>
                <img v-else :src="previewImage" class="w-100 rounded-4 shadow-lg" />
            </div>
        </Modal>
    </div>
</template>

<style scoped>
.modern-form-card {
    border-radius: 2rem !important;
}

.pricing-control {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    transition: all 0.3s;
}

.pricing-control.is-free {
    background: #f0fdf4;
    border-color: #bbf7d0;
}

.price-icon-box {
    width: 50px;
    height: 50px;
    background: white;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #4f46e5;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}

.price-input :deep(.ant-input-number-input) {
    font-weight: 800;
    font-size: 1.25rem;
}

.episode-edit-card {
    background: white;
    border: 1px solid #f1f5f9;
    border-radius: 1.5rem;
}

.video-preview-box {
    height: 180px;
    background: #f8fafc;
}

.preview-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s;
}

.video-preview-box:hover .preview-overlay {
    opacity: 1;
}

.thumbnail-preview-container .preview-main {
    aspect-ratio: 16/9;
    background: #f1f5f9;
}

.gradient-btn {
    background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%) !important;
    border: none !important;
}

.sticky-sidebar {
    position: sticky;
    top: 2rem;
}

:deep(.ant-form-item-label label) {
    font-weight: 700;
    color: #1e293b;
}

:deep(.ant-upload-drag) {
    border-radius: 1.5rem !important;
    background: #f8fafc !important;
}
</style>






