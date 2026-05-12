<style>
    /* Classic Data Table */
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    /* Standard black borders */
    .data-table th,
    .data-table td {
        border: 1px solid #000;
        padding: 3px 5px;
        vertical-align: middle;
        font-size: 10pt;
    }

    .data-table th {
        font-family: 'Moul', serif;
        font-size: 10pt;
        font-weight: normal;
        text-align: center;
        background-color: transparent;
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
