<script setup>
import { Head } from '@inertiajs/vue3';
import { 
    BookOutlined,
    BulbOutlined,
    SafetyOutlined,
    RocketOutlined,
    QuestionCircleOutlined,
    ControlOutlined,
    InfoCircleOutlined,
    EyeOutlined,
    EditOutlined,
    DeleteOutlined,
    DownloadOutlined,
    PrinterOutlined,
    FilterOutlined,
    SearchOutlined,
    ArrowLeftOutlined
} from '@ant-design/icons-vue';
import { Link } from '@inertiajs/vue3';
import PageHeader from '@/Pages/components/PageHeader.vue';

const colorGuides = [
    { label: 'ប៊ូតុងពណ៌ខៀវ (Primary)', meaning: 'ប្រើសម្រាប់កែប្រែទិន្នន័យ (Edit), មើលលម្អិត ឬបន្តទៅជំហានបន្ទាប់។', color: '#1890ff' },
    { label: 'ប៊ូតុងពណ៌បៃតង (Success)', meaning: 'ប្រើសម្រាប់រក្សាទុក (Save), បញ្ជាក់ការងារ ឬបង្កើតថ្មី (Create)។', color: '#52c41a' },
    { label: 'ប៊ូតុងពណ៌ក្រហម (Danger)', meaning: 'ប្រើសម្រាប់លុបទិន្នន័យ (Delete) ឬបញ្ឈប់សកម្មភាពសំខាន់ៗដែលមិនអាចត្រឡប់ក្រោយបាន។', color: '#ff4d4f' },
    { label: 'ប៊ូតុងពណ៌ទឹកក្រូច (Warning)', meaning: 'ប្រើសម្រាប់សកម្មភាពដែលត្រូវប្រុងប្រយ័ត្ន ឬការកែតម្រូវដែលមិនទាន់ផ្លូវការ។', color: '#faad14' },
    { label: 'ប៊ូតុងពណ៌ប្រផេះ (Default)', meaning: 'ប្រើសម្រាប់ចាកចេញ (Cancel) ឬត្រឡប់ក្រោយ (Back)។', color: '#8c8c8c' },
];

const iconGuides = [
    { icon: EyeOutlined, label: 'រូបភ្នែក (View)', meaning: 'ចុចដើម្បីមើលព័ត៌មានលម្អិតនៃទិន្នន័យ។' },
    { icon: EditOutlined, label: 'រូបខ្មៅដៃ (Edit)', meaning: 'ចុចដើម្បីកែប្រែព័ត៌មានដែលមានស្រាប់។' },
    { icon: DeleteOutlined, label: 'រូបធុងសំរាម (Delete)', meaning: 'ចុចដើម្បីលុបទិន្នន័យចេញពីប្រព័ន្ធ។' },
    { icon: DownloadOutlined, label: 'រូបព្រួញចុះ (Download)', meaning: 'ប្រើសម្រាប់ទាញយកឯកសារជា Excel ឬ PDF។' },
    { icon: PrinterOutlined, label: 'រូបម៉ាស៊ីនបោះពុម្ព (Print)', meaning: 'ប្រើសម្រាប់បោះពុម្ពរបាយការណ៍ចេញមកក្រៅ។' },
    { icon: FilterOutlined, label: 'រូបចម្រោះ (Filter)', meaning: 'ប្រើសម្រាប់ចម្រោះទិន្នន័យតាមប្រភេទ (ឧទាហរណ៍៖ តាមថ្ងៃខែ)។' },
];

const terminology = [
    { term: 'Dashboard', definition: 'ផ្ទាំងបង្ហាញព័ត៌មានសង្ខេប និងតួលេខសំខាន់ៗនៃប្រព័ន្ធ។' },
    { term: 'Status / ស្ថានភាព', definition: 'សញ្ញាបញ្ជាក់ពីស្ថានភាពបច្ចុប្បន្ន (ឧទាហរណ៍៖ កំពុងដំណើរការ, ជោគជ័យ)។' },
    { term: 'Activity Log', definition: 'បញ្ជីកំណត់ត្រារាល់សកម្មភាពរបស់អ្នកប្រើប្រាស់ (អ្នកណាធ្វើអ្វី, ពេលណា)។' },
    { term: 'Database Health', definition: 'ស្ថានភាពទិន្នន័យក្នុងប្រព័ន្ធ និងចំនួនសរុបនៃតារាងនីមួយៗ។' },
    { term: 'Inertia Render', definition: 'បច្ចេកវិទ្យាដែលធ្វើឲ្យការប្តូរទំព័រមានភាពរលូន និងលឿនបំផុត។' },
];
</script>

<template>
    <a-config-provider>
        <PageHeader
            title="មគ្គុទ្ទេសក៍អ្នកប្រើប្រាស់លម្អិត"
            sub-title="ការណែនាំអំពីពណ៌ រូបតំណាង និងរបៀបប្រើប្រាស់ប្រព័ន្ធឱ្យមានប្រសិទ្ធភាព"
        >
            <template #extra>
                <Link :href="route('system.control')">
                    <a-button type="default">
                        <template #icon><ArrowLeftOutlined /></template>
                        Back
                    </a-button>
                </Link>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-row :gutter="[24, 24]">
                <!-- Color Logic -->
                <a-col :xs="24" :lg="12">
                    <a-card title="ការសម្គាល់ពណ៌ប៊ូតុង (Button Color Guide)" :bordered="false" hoverable>
                        <template #extra><BulbOutlined style="color: #faad14" /></template>
                        <a-list item-layout="horizontal" :data-source="colorGuides">
                            <template #renderItem="{ item }">
                                <a-list-item>
                                    <a-list-item-meta :description="item.meaning">
                                        <template #title>
                                            <a-space>
                                                <div :style="{ width: '12px', height: '12px', borderRadius: '50%', backgroundColor: item.color }"></div>
                                                <a-typography-text strong>{{ item.label }}</a-typography-text>
                                            </a-space>
                                        </template>
                                    </a-list-item-meta>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-card>
                </a-col>

                <!-- Icon Logic -->
                <a-col :xs="24" :lg="12">
                    <a-card title="ការយល់ដឹងពីរូបតំណាង (Icon Meanings)" :bordered="false" hoverable>
                        <template #extra><ControlOutlined style="color: #1890ff" /></template>
                        <a-list item-layout="horizontal" :data-source="iconGuides">
                            <template #renderItem="{ item }">
                                <a-list-item>
                                    <a-list-item-meta :description="item.meaning">
                                        <template #title>
                                            <a-space>
                                                <component :is="item.icon" style="font-size: 16px; color: #595959" />
                                                <a-typography-text strong>{{ item.label }}</a-typography-text>
                                            </a-space>
                                        </template>
                                    </a-list-item-meta>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-card>
                </a-col>

                <!-- Text Color Guide -->
                <a-col :span="24">
                    <a-card title="ការសម្គាល់ពណ៌អក្សរ (Text Color Guide)" :bordered="false" hoverable>
                        <template #extra><InfoCircleOutlined /></template>
                        <a-row :gutter="[24, 24]">
                            <a-col :xs="24" :md="8">
                                <a-typography-text type="success" strong>អក្សរពណ៌បៃតង (Success Text)</a-typography-text>
                                <p style="color: #bfbfbf; font-size: 12px">បង្ហាញពីស្ថានភាពជោគជ័យ បើកដំណើរការ ឬទិន្នន័យត្រឹមត្រូវ។</p>
                            </a-col>
                            <a-col :xs="24" :md="8">
                                <a-typography-text type="danger" strong>អក្សរពណ៌ក្រហម (Danger Text)</a-typography-text>
                                <p style="color: #bfbfbf; font-size: 12px">បង្ហាញពីបញ្ហា កំហុស (Error) ឬស្ថានភាពបិទដំណើរការ។</p>
                            </a-col>
                            <a-col :xs="24" :md="8">
                                <a-typography-text type="warning" strong>អក្សរពណ៌មាស (Warning Text)</a-typography-text>
                                <p style="color: #bfbfbf; font-size: 12px">បង្ហាញពីការព្រមាន ឬព័ត៌មានដែលត្រូវយកចិត្តទុកដាក់។</p>
                            </a-col>
                            <a-col :xs="24" :md="8">
                                <a-typography-text type="secondary" strong>អក្សរពណ៌ប្រផេះ (Secondary Text)</a-typography-text>
                                <p style="color: #bfbfbf; font-size: 12px">បង្ហាញពីព័ត៌មានបន្ថែម ឬព័ត៌មានដែលមិនសូវសំខាន់។</p>
                            </a-col>
                            <a-col :xs="24" :md="8">
                                <a-typography-text type="primary" strong>អក្សរពណ៌ខៀវ (Primary Text)</a-typography-text>
                                <p style="color: #bfbfbf; font-size: 12px">បង្ហាញពីតំណភ្ជាប់ (Link) ឬព័ត៌មានបច្ចេកទេសទូទៅ។</p>
                            </a-col>
                        </a-row>
                    </a-card>
                </a-col>

                <!-- Project Color Palette -->
                <a-col :span="24">
                    <a-card title="ក្ដារពណ៌នៃគម្រោង (Project Color Palette)" :bordered="false" hoverable>
                        <template #extra><ControlOutlined /></template>
                        <a-row :gutter="[16, 16]">
                            <a-col :span="6" v-for="c in [
                                { name: 'Brand Primary', hex: '#1890ff', desc: 'ពណ៌មេសម្រាប់បញ្ជា' },
                                { name: 'Success Green', hex: '#52c41a', desc: 'ពណ៌សម្រាប់ភាពជោគជ័យ' },
                                { name: 'Danger Red', hex: '#ff4d4f', desc: 'ពណ៌សម្រាប់កំហុស/លុប' },
                                { name: 'Warning Gold', hex: '#faad14', desc: 'ពណ៌សម្រាប់សញ្ញាព្រមាន' },
                                { name: 'Text Primary', hex: '#262626', desc: 'ពណ៌អក្សរមេ' },
                                { name: 'Secondary Text', hex: '#8c8c8c', desc: 'ពណ៌អក្សរបន្ទាប់បន្សំ' },
                                { name: 'Border Color', hex: '#f0f0f0', desc: 'ពណ៌បន្ទាត់ខណ្ឌ' },
                                { name: 'Background', hex: '#fafafa', desc: 'ពណ៌ផ្ទៃខាងក្រោយ' },
                            ]" :key="c.hex">
                                <div style="border: 1px solid #f0f0f0; border-radius: 8px; overflow: hidden">
                                    <div :style="{ backgroundColor: c.hex, height: '60px' }"></div>
                                    <div style="padding: 12px">
                                        <a-typography-text strong>{{ c.name }}</a-typography-text><br/>
                                        <a-typography-text code>{{ c.hex }}</a-typography-text><br/>
                                        <a-typography-text type="secondary" style="font-size: 11px">{{ c.desc }}</a-typography-text>
                                    </div>
                                </div>
                            </a-col>
                        </a-row>
                    </a-card>
                </a-col>

                <!-- Terminology -->
                <a-col :xs="24" :lg="24">
                    <a-card title="និយមន័យពាក្យបច្ចេកទេសបន្ថែម (Extended Terminology)" :bordered="false" hoverable>
                        <template #extra><InfoCircleOutlined style="color: #1890ff" /></template>
                        <a-row :gutter="[24, 24]">
                            <a-col :xs="24" :md="12" v-for="item in terminology" :key="item.term">
                                <div style="margin-bottom: 16px; padding: 12px; border-left: 4px solid #1890ff; background: #fafafa">
                                    <a-typography-text strong style="display: block">{{ item.term }}</a-typography-text>
                                    <a-typography-text type="secondary">{{ item.definition }}</a-typography-text>
                                </div>
                            </a-col>
                        </a-row>
                    </a-card>
                </a-col>

                <!-- General UX Rules -->
                <a-col :span="24">
                    <a-card title="គោលការណ៍ប្រើប្រាស់ទូទៅ (General UX Rules)" :bordered="false">
                        <a-row :gutter="24">
                            <a-col :span="8">
                                <a-result status="success" title="សុវត្ថិភាពខ្ពស់" sub-title="រាល់ការផ្លាស់ប្តូរទិន្នន័យ នឹងត្រូវបានរក្សាទុកក្នុង Activity Log។">
                                    <template #icon><SafetyOutlined /></template>
                                </a-result>
                            </a-col>
                            <a-col :span="8">
                                <a-result status="info" title="ស្វែងរកងាយស្រួល" sub-title="ប្រើប្រាស់ប្រអប់ Search ឬ Filter ដើម្បីកាត់បន្ថយពេលវេលាស្វែងរក។">
                                    <template #icon><SearchOutlined /></template>
                                </a-result>
                            </a-col>
                            <a-col :span="8">
                                <a-result status="warning" title="ប្រុងប្រយ័ត្នការលុប" sub-title="មុននឹងលុបទិន្នន័យ សូមត្រួតពិនិត្យឱ្យបានច្បាស់លាស់។">
                                    <template #icon><DeleteOutlined /></template>
                                </a-result>
                            </a-col>
                        </a-row>
                    </a-card>
                </a-col>
            </a-row>

            <div style="text-align: center; margin-top: 48px; color: #bfbfbf">
                <a-typography-text type="secondary">
                    <QuestionCircleOutlined /> ការយល់ច្បាស់ពីមគ្គុទ្ទេសក៍នេះ នឹងជួយឱ្យអ្នកប្រើប្រាស់ប្រព័ន្ធបានយ៉ាងរលូន និងកាត់បន្ថយកំហុស។
                </a-typography-text>
            </div>
        </div>
    </a-config-provider>
</template>






