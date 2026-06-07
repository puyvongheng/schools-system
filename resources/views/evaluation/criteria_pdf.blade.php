<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        @font-face {
            font-family: 'Khmer';
            src: url('{{ public_path('fonts/TACTENG.ttf') }}') format('truetype');
        }

        body {
            font-family: 'Khmer', sans-serif;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .title {
            font-size: 20px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="title">{{ $title }}</div>
        <div>Date: {{ now()->format('d-m-Y H:i') }}</div>
    </div>

    <table>


        <thead>
            <tr>
                <th width="10%">Code</th>
                <th>Question</th>
                <th width="15%">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($criteria as $item)
                <tr>
                    <td>{{ $item->code }}</td>
                    <td>{{ $item->question }}</td>
                    <td>{{ $item->is_active ? 'Active' : 'Inactive' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
