<template>
    <div class="brand-wrapper">
        <h1 class="brand-logo">ប្រព័ន្ធគ្រប់គ្រងសាកលវិទ្យាល័យជាតិមានជ័យ</h1>
        <div class="brand-dot"></div>
    </div>
</template>

<style scoped>
.brand-wrapper {
    display: flex;
    align-items: baseline;
    gap: 2px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.brand-wrapper:hover {
    transform: translateY(-1px);
}

.brand-logo {
    margin: 0;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -1.5px;
    background: linear-gradient(135deg, #f6b724 0%, #cd7b00 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-family: 'Inter', sans-serif;
}

.brand-dot {
    width: 6px;
    height: 6px;
    background: #a855f7;
    border-radius: 50%;
    box-shadow: 0 0 10px rgba(168, 85, 247, 0.5);
}

@media (max-width: 768px) {
    .brand-logo {
        font-size: 20px;
    }
    .brand-dot {
        width: 4px;
        height: 4px;
    }
}
</style>
