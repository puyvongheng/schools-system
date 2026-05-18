<template>
  <div :class="['print-document', { 'print-landscape': landscape }]">
    <!-- Dynamic Page Style Injection (Ensures standard 1.5cm page margins) -->
    <component :is="'style'" v-if="landscape">
      @media print {
        @page {
          size: A4 landscape !important;
          margin: 1.5cm !important;
        }
      }
    </component>
    <component :is="'style'" v-else>
      @media print {
        @page {
          size: A4 portrait !important;
          margin: 1.5cm !important;
        }
      }
    </component>
    <!-- Top Header Layout: University Logo/Name on Left, Kingdom Header on Right -->
    <div class="print-header-top mb-8">
      <!-- Academic Institution Header (Left Column) -->
      <div class="print-institution text-center">
        <img src="/img/logo/logo.png" alt="University Logo" class="print-logo" />
        <div class="institution-name">សាកលវិទ្យាល័យជាតិគ្រប់គ្រង</div>
        <div class="institution-dept" v-if="facultyName">{{ facultyName }}</div>
        <div class="institution-dept" v-else>គណៈកម្មការវាយតម្លៃលទ្ធផលសិក្សា</div>
      </div>

      <!-- Royal Kingdom Header (Right Column) -->
      <div class="print-kingdom text-center">
        <h3 class="kingdom-title m-0">ព្រះរាជាណាចក្រកម្ពុជា</h3>
        <h4 class="kingdom-subtitle m-0 mt-1">ជាតិ សាសនា ព្រះមហាក្សត្រ</h4>
        <div class="kingdom-divider mt-2 mx-auto"></div>
      </div>
    </div>

    <!-- Official Document Title -->
    <div class="print-doc-title text-center mb-8">
      <h2 class="doc-title m-0">{{ title }}</h2>
      <div class="doc-subtitle mt-2" v-if="subTitle">{{ subTitle }}</div>
    </div>

    <!-- Main Content Area -->
    <div class="print-content">
      <slot></slot>
    </div>

    <!-- Print Footer Signatures -->
    <div class="print-signatures-block mt-12">
      <slot name="signatures">
        <div class="flex justify-between items-start">
          <div class="signature-column text-center">
            <div class="signature-title font-bold">{{ preparedBy }}</div>
            <div class="signature-space mt-16"></div>
            <div class="signature-name">ប្រធានផ្នែកវាយតម្លៃ</div>
          </div>
          <div class="signature-column text-center">
            <div class="signature-date text-xs mb-1">
              រាជធានីភ្នំពេញ, ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២៦
            </div>
            <div class="signature-title font-bold">{{ approverTitle }}</div>
            <div class="signature-space mt-16"></div>
            <div class="signature-name font-bold">ហត្ថលេខា និងត្រា</div>
          </div>
        </div>
      </slot>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    required: true
  },
  subTitle: {
    type: String,
    default: ''
  },
  facultyName: {
    type: String,
    default: ''
  },
  preparedBy: {
    type: String,
    default: 'រៀបចំដោយ'
  },
  approverTitle: {
    type: String,
    default: 'សាកលវិទ្យាធិការ / ព្រឹទ្ធបុរស'
  },
  landscape: {
    type: Boolean,
    default: false
  }
})
</script>

<style scoped>
.print-document {
  display: none;
}
</style>

<style>
@media print {
  /* Bulletproof isolation: Hide all DOM elements globally by default */
  body * {
    visibility: hidden !important;
  }

  /* Explicitly show only the print document and all of its descendants */
  .print-document,
  .print-document * {
    visibility: visible !important;
  }

  /* Collapse hidden layout elements completely so they occupy 0px */
  header,
  nav,
  aside,
  .ant-layout-sider,
  .ant-layout-header,
  .ant-layout-sider-trigger,
  .collaboration-overlay,
  .no-print {
    display: none !important;
  }

  /* Reset all parent layout margins, padding, and offsets to eliminate height clipping */
  html, body, #app, .ant-layout, .ant-layout-content, .ant-layout-has-sider, main, .ant-layout-header, .ant-layout-sider {
    padding: 0 !important;
    margin: 0 !important;
    margin-left: 0 !important;
    padding-left: 0 !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    min-width: 100% !important;
    max-width: 100% !important;
    height: auto !important;
    min-height: auto !important;
    max-height: none !important;
    overflow: visible !important;
    overflow-y: visible !important;
    display: block !important;
    position: static !important;
    background: #ffffff !important;
  }

  /* Position print document absolutely at the top to bypass invisible DOM flow and start on page 1 */
  .print-document {
    position: absolute !important;
    left: 0 !important;
    right: 0 !important;
    top: 0 !important;
    margin: 0 auto !important;
    width: 100% !important;
    height: auto !important;
    overflow: visible !important;
    display: block !important;
    padding: 50px !important; /* Let @page handle page margins to prevent double padding/blank pages */
    box-sizing: border-box !important;
    background: #ffffff !important;
    color: #000000 !important;
    font-family: "Khmer OS Battambang", "Inter", sans-serif;
  }

  .print-header-top {
    display: flex !important;
    justify-content: space-between !important;
    align-items: flex-start !important;
    width: 100% !important;
    margin-bottom: 30px !important;
  }

  .print-logo {
    width: 65px !important;
    height: auto !important;
    display: block !important;
    margin: 0 auto 8px auto !important;
  }

  .kingdom-title {
    font-family: "Khmer OS Muol Light", sans-serif;
    font-size: 15px;
    font-weight: bold;
    letter-spacing: 0.5px;
  }

  .kingdom-subtitle {
    font-family: "Khmer OS Muol Light", sans-serif;
    font-size: 12px;
  }

  .kingdom-divider {
    width: 80px;
    height: 1.5px;
    background: black;
  }

  .institution-name {
    font-family: "Khmer OS Muol Light", sans-serif;
    font-size: 13px;
    font-weight: bold;
  }

  .institution-dept {
    font-size: 11px;
    margin-top: 2px;
  }

  .doc-title {
    font-family: "Khmer OS Muol Light", sans-serif;
    font-size: 16px;
    font-weight: bold;
    line-height: 2.0 !important;
  }

  .doc-subtitle {
    font-size: 12px;
    line-height: 1.8 !important;
  }

  .section-title {
    font-family: "Khmer OS Muol Light", sans-serif;
    font-size: 13px;
    font-weight: bold;
    border-bottom: 1.5px solid #000000;
    padding-bottom: 6px;
    margin-top: 20px;
    line-height: 2.0 !important;
  }

  /* Academic print tables */
  .print-table {
    border-collapse: collapse;
    width: 100%;
    margin-top: 10px;
    page-break-inside: auto !important;
  }

  .print-table thead {
    display: table-header-group !important;
  }

  .print-table tr {
    page-break-inside: avoid !important;
    page-break-after: auto !important;
  }

  /* Manual Page Break Helper */
  .page-break {
    page-break-before: always !important;
    break-before: page !important;
  }

  .print-table th, .print-table td {
    border: 1px solid #000000 !important;
    padding: 10px 12px !important; /* Generous padding to prevent cutting Khmer subscripts */
    font-size: 11px;
    line-height: 1.8 !important; /* Elegant line height for Khmer OS fonts */
    overflow: visible !important;
  }

  .print-table th {
    background: #f1f5f9 !important;
    font-family: "Khmer OS Battambang", sans-serif;
    font-weight: bold;
    text-align: center;
    padding: 12px 12px !important;
    line-height: 1.8 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .print-badge {
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: bold;
    display: inline-block;
  }

  .gold-badge {
    background: #fef3c7 !important;
    color: #92400e !important;
    border: 1px solid #f59e0b !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .red-badge {
    background: #fef2f2 !important;
    color: #991b1b !important;
    border: 1px solid #f87171 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .print-signatures-block {
    page-break-inside: avoid;
  }

  .signature-column {
    width: 250px;
  }

  .signature-space {
    height: 70px;
  }
}
</style>
