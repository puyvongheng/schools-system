<!DOCTYPE html>
<html lang="km">
<head>
  <meta charset="UTF-8">
  <title>ប័ណ្ណសម្គាល់សិស្ស</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Khmer OS Battambang', sans-serif;
      background-color: #f2f2f2;
    }
    .id-card {
      width: 360px;
      height: 240px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 0 8px rgba(0,0,0,0.2);
      margin: 50px auto;
      padding: 15px;
      text-align: center;
    }
    .photo {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      margin-bottom: 10px;
    }
  </style>
</head>
<body>
  <div class="id-card">
    
<img src="{{ $student->userInformation->avatar 
    ? asset('storage/' . $student->userInformation->avatar) 
    : asset('default-avatar.png') }}" 
    class="photo" alt="Profile">
    
    <h5>{{ $student->userInformation->full_name ?? 'មិនទាន់កំណត់' }}</h5>
    <p class="mb-1"><strong>លេខសម្គាល់សិស្ស៖</strong> {{ $student->code ?? 'N/A' }}</p>
    <hr>
    <p class="mb-0"><strong>មហាវិទ្យាល័យ៖</strong> {{ $register?->majorPricing?->majorDegreeLevel?->major?->department?->faculty?->name ?? 'មិនទាន់កំណត់' }}</p>
    <p class="mb-0"><strong>នាយកដ្ឋាន៖</strong> {{ $register?->majorPricing?->majorDegreeLevel?->major?->department?->name ?? 'មិនទាន់កំណត់' }}</p>
    <p class="mb-0"><strong>ជំនាញ៖</strong> {{ $register?->majorPricing?->majorDegreeLevel?->major?->name ?? 'មិនទាន់កំណត់' }}</p>
    <p class="mb-0"><strong>ឆ្នាំសិក្សា៖</strong> {{ $register?->majorPricing?->academicYear?->name ?? 'មិនទាន់កំណត់' }}</p>

  </div>

      <pre>{{ $register}}</pre>

</body>
</html>
