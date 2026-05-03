<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">

<style>
  

.grid {

    background-color: #e0b300
}



    .full_card {
    display: flex;
    flex-direction: row;

}

    .card {
        width: 200px;
        height: 220px;
        background: #ffffff;
        border-radius: 0px;
        overflow: hidden;
        position: relative;
        border: 1px solid #d0d7e0;
        padding: 5px;
        margin-top: 10px;

 

    }


    

    .card-back {
                margin-top: 5px;

          width: 200px;
        height: 220px;
        background: #ffffff;
        border-radius: 0px;
        overflow: hidden;
        position: relative;
                border: 1px solid #d0d7e0;





 background-image: url('https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT4Gsy0bpSdXQvEQx0kZFCZwnsl58BLD8U-3w&s');
    background-size: cover;          /* fill/card */
    background-position: center;
    background-repeat: no-repeat;

     background-size: 100% 100%;     /* EXACT width & height */


    /* Add soft overlay so text becomes readable */
    background-blend-mode: overlay;
    background-color: rgba(255,255,255,0.3); 
    padding: 5px;


    }

    .top-bar {
        background: #e0b300;
        color: white;
        text-align: center;
        font-family: muol;
        padding: 4px 0;
        font-size: 11px;
    }

    .logo {
        width: 30px;
        position: absolute;
        top: 3px;
        right: 3px;
    }


  

    .info { padding: 5px; font-size: 10px; }

    .label { font-family: muol; color: #0B2EA4; font-size: 10px; }

    .barcode-zone { margin-top: 3px; text-align:center; }



</style>

</head>

<body>
@foreach($cards as $student)



                
<!-- FRONT CARD -->
            <div class="card" style="margin-top: 20px">
                <div class="top-bar">
                        <table style="width:100%; border-collapse:collapse;">
                                <tr>
                                    <td style="width:35px; text-align:right; vertical-align:top; padding:0;">
                                                <img src="{{ public_path('logo.png') }}" 
                                                    style="    width: 28px;   height: 28px;  border-radius: 50%;  object-fit: cover; border: 2px solid #fff;">
                                    </td>
                                    <!-- LEFT: Khmer + English text -->
                                    <td style="text-align:center; vertical-align:middle; padding:0;">

                                        <div style="font-family:muol; font-size:11px; color: #ffffff">
                                            សាកលវិទ្យាល័យជាតិមានជ័យ
                                        </div>

                                        <div style="font-size:6px; margin-top:-2px; color: #ffffff">
                                            NATIONAL MEANCHEY UNIVERSITY


                                        </div>
                                                                        <div style="font-family: TACTENG; font-size: 20px; color: #020061; text-align: center; line-height: 2px">3</div>


                                        



                                    </td>
                                </tr>
                            </table>
                                    
                </div>
                <div class="info">
                        <table style="width:100%; border-collapse:collapse; font-size:10px;">
                    

                            <tr>
                                <td style="padding:2px 0;"><span class="label" style=" font-size: 5px">កូដ៖</span></td>
                                <td style="padding:2px 0;  font-size: 5px" >{{ $student->code }}</td>
                            </tr>



                            <tr>
                                <td style="width:40%; padding:2px 0;"><span class="label" style=" font-size: 5px">ឈ្មោះ៖</span></td>
                                <td style="padding:2px 0;  font-size: 5px">
                                    {{ $student->userInformation->first_name }} {{ $student->userInformation->last_name }}
                                </td>
                            </tr>


                            <tr>
                                <td style="padding:2px 0;"><span class="label" style=" font-size: 5px">ភេទ៖</span></td>
                                <td style="padding:2px 0;  font-size: 5px">
                                    {{ $student->userInformation->gender == 'male' ? 'ប្រុស' : 'ស្រី' }}
                                </td>
                            </tr>

                            <tr>
                                <td style="padding:2px 0;"><span class="label" style=" font-size: 5px">ថ្ងៃកំណើត៖</span></td>
                                <td style="padding:2px 0 ; font-size: 5px">{{ $student->userInformation->dob }}</td>
                            </tr>

                        

                            <tr>
                                <td style="padding:2px 0; "><span class="label" style=" font-size: 5px">ជំនាញ៖</span></td>
                                <td style="padding:2px 0; font-size: 5px">
                                    {{ $student->latestEnrollment?->curriculum?->majorDegreeLevel?->major?->name ?? 'មិនទាន់កំណត់' }}
                                    <br>
                                    ជំនាន់៖ {{ $student->latestEnrollment?->curriculum?->generation?->generations ?? 'N/A' }}
                                </td>
                            </tr>

                            
                            <tr>
                                <td style="padding:2px 0;"><span class="label"></span></td>
                                <td style="padding:2px 0;  font-size: 5px" > 
                                
                                {{-- ថ្ងៃចន្ទ ១២កើត ខុមសុជ ឆ្នាំរោង ស្រុក ១.ស.២៥៦៨ 
                                <br>
                                
                                បន្ទាយមានជ័យ ថ្ងៃទី១៤ ខែតុលា ឆ្នាំ២០២៤
                                <br> --}}


                                សាកលវទ្យាធិការ
                                </td>
                            </tr>





                            <tr>
                                <td  >
                                
                                    
                                                @if($student->userInformation->avatar)
                                                    <img src="{{ public_path('storage/'.$student->userInformation->avatar) }}"
                                                        style="    width:50px;           
                                                height:60px;   object-fit:cover;">
                                                @else
                                                

                                                <img src="{{ public_path('logo.png') }}"
                                                        style=" width:50px;           
                                                height:60px;object-fit:cover;">


                                                @endif
                                        


                                </td>

                            <td style="
                                        padding:2px 0;
                                        height:40px; 
                                        vertical-align:bottom; font-size: 4px
                                    ">
                                        សុពលភាព/EXP: 01-ធ្នូ/DEC-2025
                                    </td>
                            </tr>



                        </table>
                </div>
            </div>


<!-- back CARD -->
            
            <div class="card-back">
                    <!-- HEADER: LOGO + TEXT -->
                    <table style="width:100%; border-collapse:collapse; margin-bottom:4px;">
                        <tr>

                            <!-- Logo -->
                            <td style="width:35px; text-align:right; vertical-align:top; padding:0;">
                                <img src="{{ public_path('logo.png') }}"
                                    style="
                                        width: 28px;
                                        height: 28px;
                                        border-radius: 50%;
                                        object-fit: cover;
                                        border: 2px solid #fff;
                                    ">
                            </td>

                            <!-- University Title -->
                            <td style="text-align:center; vertical-align:middle; padding:0;">

                                <div style="font-family:muol; font-size:11px; color:#0048ff;">
                                    សាកលវិទ្យាល័យជាតិមានជ័យ
                                </div>

                                <div style="font-size:6px; margin-top:-2px; color:#051274;">
                                    NATIONAL MEANCHEY UNIVERSITY
                                </div>

                                <div style="font-size:6px; margin-top:-2px; color:#220055;">
                                    ពុទ្ធ គុណធម៌ នវានុវត្តន៍


                                </div>

                                <div style="font-family: TACTENG; font-size: 20px; color: #020061; text-align: center; line-height: 2px">3</div>

      

                            </td>

                        </tr>
                    </table>
                    <!-- CONTACT INFO SECTION (BOTTOM) -->
                    <div style="

                        position:absolute;

                        font-size:3px;
                        line-height:1.35;
                        background: rgba(255,255,255,0.6);
                        border-radius:4px;
                        margin-top: 150px


                        
                    ">
                    
                    
                    <table style="width:100%; border-collapse:collapse; margin-bottom:4px;">
                            <tr>
                        <td> 


                                <table style="width:100%; border-collapse:collapse; font-size:3px;">

                                    <tr>
                                        <td style="vertical-align:top; width:12px;">📍</td>
                                        <td>
                                            ភូមិបាណយ សង្កាត់ទឹកថ្លា ក្រុងសិរីសោភ័ណ ខេត្តបន្ទាយមានជ័យ
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>🌐</td>
                                        <td>www.nmu.edu.kh</td>
                                    </tr>

                                    <tr>
                                        <td>📘</td>
                                        <td>NMU - National Meanchey University</td>
                                    </tr>

                                    <tr>
                                        <td>📞</td>
                                        <td>088 640 111 / 081 712 752 / 088 999 7870</td>
                                    </tr>

                                    <tr>
                                        <td>⚠</td>
                                        <td>
                                            ក្នុងករណីបាត់ ឬខូច សូមរាយការណ៍ជូនសមត្ថកិច្ច 
                                            ឬសាកលវិទ្យាល័យ។ អ្នកក្លែងបន្លំត្រូវផ្តន្ទាទោសតាមច្បាប់។
                                        </td>
                                    </tr>

                                </table>




                        </td>


                        <td>

                            <img src="https://kinsta.com/wp-content/uploads/2019/03/kinsta-qr-code.png"
                                            style="
                                                width: 28px;
                                                height: 28px;
                                                border-radius: 50%;
                                                object-fit: cover;
                                                border: 2px solid #fff;
                                            ">



                        </td>

                                </tr>
                    </table>


                            </div>

          
          
          
          
          
          
                        </div>



@endforeach


</body>
</html>
