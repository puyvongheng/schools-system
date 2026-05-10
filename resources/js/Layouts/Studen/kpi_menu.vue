<template>
    <a-row :gutter="[16, 16]" class="mb-4">
        <a-col :xs="24" :md="8">
            <Link href="/">
            <a-card hoverable class="kpi-card">
                <a-flex align="center" gap="middle">
                    <a-avatar size="large" style="background:#e6f7ff;color:#1677ff">
                        🏠
                    </a-avatar>
                    <div>
                        <div class="kpi-title">Dashboard</div>
                        <div class="kpi-desc">ទិដ្ឋភាពទូទៅ</div>
                    </div>
                </a-flex>
            </a-card>
            </Link>
        </a-col>

        <a-col :xs="24" :md="8">
            <Link href="/my_register">
            <a-card hoverable class="kpi-card warning">
                <a-flex align="center" gap="middle">
                    <a-avatar size="large" style="background:#fff7e6;color:#fa8c16">
                        📝
                    </a-avatar>
                    <div>
                        <div class="kpi-title">Registration</div>
                        <div class="kpi-desc">ចុះឈ្មោះ / បង់ប្រាក់</div>
                    </div>
                </a-flex>
            </a-card>
            </Link>
        </a-col>

        <a-col :xs="24" :md="8">
            <Link href="/profile">
            <a-card hoverable class="kpi-card success">
                <a-flex align="center" gap="middle">
                    <a-avatar size="large" style="background:#f6ffed;color:#52c41a">
                        👤
                    </a-avatar>
                    <div>
                        <div class="kpi-title">Profile</div>
                        <div class="kpi-desc">ព័ត៌មានផ្ទាល់ខ្លួន</div>
                    </div>
                </a-flex>
            </a-card>
            </Link>
        </a-col>
    </a-row>
</template>





