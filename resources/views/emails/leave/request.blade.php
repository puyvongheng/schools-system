<x-mail::message>
# New Leave Request

A student has submitted a new leave request that requires your attention.

**Student:** {{ $leaveRequest->student->userInformation->full_name }}
**Leave Type:** {{ $leaveRequest->leave_type }}
**Dates:** {{ \Carbon\Carbon::parse($leaveRequest->start_date)->format('d M Y') }} to {{ \Carbon\Carbon::parse($leaveRequest->end_date)->format('d M Y') }}
**Total Days:** {{ $leaveRequest->total_days }}
**Reason:** {{ $leaveRequest->reason }}

@if($leaveRequest->attachment)
The student has provided an attachment for this request.
@endif

<x-mail::button :url="url('/educational/student/leave/approval?status=pending')">
View Request
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
