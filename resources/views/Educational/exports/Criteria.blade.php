<table>




  <tr>
        <th colspan="5" style="text-align: center;"></th>
    </tr>

    <tr>
        <th colspan="5" style="text-align: center;">ព្រះរាជាណាចក្រកម្ពុជា</th>
    </tr>

   
    <tr>
        <th colspan="5" style="text-align: center;">ជាតិ សាសនា ព្រះមហាក្សត្រ</th>
    </tr>

    
   
    <thead>
        <tr>
            <th>ល.រ (ID)</th>
            <th>កូដ (Code)</th>
            <th>លក្ខណៈវិនិច្ឆ័យវាយតម្លៃ (Evaluation Criteria)</th>
            <th>ស្ថានភាព (Status)</th>
            <th>កាលបរិច្ឆេទបង្កើត (Created At)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($criterias as $criteria)
            <tr>
                <td>{{ $criteria->id }}</td>
                <td>{{ $criteria->code }}</td>
                <td>{{ $criteria->question }}</td>
                <td>{{ $criteria->is_active ? 'សកម្ម (Active)' : 'មិនសកម្ម (Inactive)' }}</td>
                <td>{{ $criteria->created_at ? $criteria->created_at->format('Y-m-d H:i:s') : '' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>