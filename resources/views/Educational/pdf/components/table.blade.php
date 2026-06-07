<style>
    /* Classic Data Table */
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
        table-layout: auto;
        /* ប្ដូរពី fixed មក auto ដើម្បីឲ្យ columns រួញពង្រីកតាមអក្សរ (Auto-fit) */

    }

    .data-table th,
    .data-table td {
        border: 0.1pt solid #000;

        padding: 5px 6px;
        /* ការកំណត់ Alignment ជាទូទៅ */
        vertical-align: middle;
        text-align: left;

    }

    .data-table th {
        text-align: center;
        color: #fff;
        background-color: #2d9bd9;
        /* បន្ថែមពណ៌ផ្ទៃស្រាលបន្តិចឲ្យដូចស្ទីល Excel */
    }
</style>

<table class="data-table">
    @isset($thead)
        <thead>
            {{ $thead }}
        </thead>
    @endisset
    <tbody>
        {{ $slot }}
    </tbody>
</table>
