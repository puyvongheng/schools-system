<?php

namespace App\Exports;

class DynamicExport
{
    protected array $headings = [];
    protected array $data = [];

    /**
     * Set headings dynamically
     */
    public function setHeadings(array $headings): self
    {
        $this->headings = $headings;
        return $this;
    }

    /**
     * Set data dynamically
     */
    public function setData(array $data): self
    {
        $this->data = $data;
        return $this;
    }





    /**
     * Export CSV to browser
     */
    public function exportCsv(string $fileName = 'export.csv')
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');

            // write headings
            if (!empty($this->headings)) {
                fputcsv($file, $this->headings);
            }

            // write data
            foreach ($this->data as $row) {
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }











     /**
     * Export Excel to browser (library-free)
     */
    // public function exportExcel(string $fileName = 'export.xls' , string $masterHeader = 'tesss')
    // {
    //     $headers = [
    //         'Content-Type' => 'application/vnd.ms-excel',
    //         'Content-Disposition' => "attachment; filename=\"$fileName\"",
    //     ];

    //     $callback = function() {
    //         echo '<table border="1">';

    //     $totalColumns = count($this->headings);
    //     $colLetter = chr(64 + $totalColumns); // Excel columns A, B, C...



    //             // Master Header row (spanning all columns)
    //     if (!empty($masterHeader)) {
    //         echo '<tr>';
    //         echo '<th colspan="' . $totalColumns . '" style="background-color: #4CAF50; color: #FFFFFF; text-align: center; font-size:16px; padding: 8px;">';
    //         echo htmlspecialchars($masterHeader);
    //         echo '</th>';
    //         echo '</tr>';
    //     }
            
    //         // Header row
    //         if (!empty($this->headings)) {
    //             echo '<tr>';
    //             foreach ($this->headings as $heading) {
    //                 echo '<th style="background-color: #0000FF; color: #FFFFFF;">' . htmlspecialchars($heading) . '</th>';
    //             }
    //             echo '</tr>';
    //         }

    //         // Data rows
    //         foreach ($this->data as $row) {
    //             echo '<tr>';
    //             foreach ($row as $cell) {
    //                 echo '<td>' . htmlspecialchars($cell) . '</td>';
    //             }
    //             echo '</tr>';
    //         }

    //         echo '</table>';
    //     };

    //     return response()->stream($callback, 200, $headers);
    // }








public function exportExcel(string $fileName = 'export.xls', string $masterHeader = '')
{
    // Set proper headers for Excel + UTF-8
    $headers = [
        'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"$fileName\"",
        'Cache-Control' => 'max-age=0',
    ];

    $callback = function() use ($masterHeader) {
        // Add BOM for UTF-8 so Excel recognizes Khmer characters
        echo "\xEF\xBB\xBF";

        $totalColumns = count($this->headings);

        echo '<table border="1" style="border-collapse: collapse; width: 100%; font-family: \'Khmer OS\', Arial, sans-serif;">';

        // Master Header row
        if (!empty($masterHeader)) {
            echo '<tr>';
            echo '<th colspan="' . $totalColumns . '" style="background-color: #4CAF50; color: #FFFFFF; text-align: center; vertical-align: middle; font-size:16px; padding: 8px;">';
            echo htmlspecialchars($masterHeader, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            echo '</th>';
        }

        // Middle line row (border only)
        // for ($i = 0; $i < $totalColumns; $i++) {
        //     echo '<td style="border-top: 2px solid #000000;"></td>';
        // }




        echo '</tr>';
        // Headings row
        if (!empty($this->headings)) {
            echo '<tr>';
            foreach ($this->headings as $heading) {
                echo '<th style="background-color: #0000FF; color: #FFFFFF; text-align: center; vertical-align: middle; padding: 5px; font-family: \'Khmer OS\', Arial, sans-serif;">' 
                     . htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . 
                     '</th>';
            }
            echo '</tr>';
        }


        // Data rows
        foreach ($this->data as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                if (is_string($cell) && str_contains($cell, '<img')) {
                    echo '<td style="text-align: center; vertical-align: middle; padding: 5px;">' . $cell . '</td>';
                } else {
                    echo '<td style="text-align: center; vertical-align: middle; padding: 5px; font-family: \'Khmer OS\', Arial, sans-serif;">' 
                         . htmlspecialchars($cell, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') 
                         . '</td>';
                }
            }
            echo '</tr>';
        }

        echo '</table>';
    };

    return response()->stream($callback, 200, $headers);
}







public function exportPdf(string $fileName = 'export.pdf', string $masterHeader = '')
{
    $totalColumns = count($this->headings);

    $headers = [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => "attachment; filename=\"$fileName\"",
    ];

    $callback = function() use ($totalColumns, $masterHeader) {
        echo '<html><body>';
        echo '<table border="1" style="border-collapse: collapse; width: 100%; font-family: Arial, sans-serif;">';

        // Master Header (spanning all columns)
        if (!empty($masterHeader)) {
            echo '<tr>';
            echo '<th colspan="' . $totalColumns . '" style="background-color: #4CAF50; color: #FFFFFF; text-align: center; vertical-align: middle; font-size:18px; padding: 10px;">';
            echo htmlspecialchars($masterHeader);
            echo '</th>';
            echo '</tr>';
        }

        // Middle line
        echo '<tr>';
        for ($i = 0; $i < $totalColumns; $i++) {
            echo '<td style="border-top: 2px solid #000000;"></td>';
        }
        echo '</tr>';

        // Table Headings
        if (!empty($this->headings)) {
            echo '<tr>';
            foreach ($this->headings as $heading) {
                echo '<th style="background-color: #0000FF; color: #FFFFFF; text-align: center; vertical-align: middle; padding: 8px;">'
                     . htmlspecialchars($heading) .
                     '</th>';
            }
            echo '</tr>';
        }

        // Table Data
        foreach ($this->data as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td style="text-align: center; vertical-align: middle; padding: 8px;">' . htmlspecialchars($cell) . '</td>';
            }
            echo '</tr>';
        }

        echo '</table>';
        echo '</body></html>';
    };

    return response()->stream($callback, 200, $headers);
}



}
