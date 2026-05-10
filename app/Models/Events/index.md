
Events_events
events
------

id (PK)
title
description
location
start_time
end_time
created_by (FK → users.id)
created_at

participants

This is the important brain table.

Events_
participants
-------------

id (PK)
event_id (FK → events.id)

-- If student
user_id (FK → users.id, nullable)

-- If external
name (nullable)
gender (nullable)
phone (nullable)
organization (nullable)

type (student, external)
created_at

Events_attendance
Events_attendance
-----------

id (PK)
participant_id (FK → participants.id)

check_in_time
check_out_time

qr_code (optional)
created_at

👉 WHY:

Track entry + exit time
One participant = one attendance per event

Student Flow
Student opens app
Scan QR
System finds:
user_id
event_id
Insert:
participants → type = student
attendance → check_in_time = now

👉 When leaving → scan again → update check_out_time

🌍 External Person Flow
Scan QR
System sees: not logged in
Show form:
Name
Gender
Phone
Organization
Save:
participants → type = external
attendance → check_in_time
🔗 4. RELATIONSHIP DIAGRAM (simple)
users (1) ──── (many) events
events (1) ──── (many) participants
participants (1) ──── (1) attendance
⚡ 5. EXAMPLE DATA
Event
id: 1
title: "ប្រជុំពិភាក្សានៅសាលា"
Student join
participants:
id: 10
event_id: 1
user_id: 1
type: student
External join
participants:
id: 11
event_id: 1
name: Dara
gender: Male
phone: 012345678
organization: NGO ABC
type: external
🚀 6. OPTIONAL (SMART IMPROVEMENTS)

If you want this system to feel “pro”:

✅ Add qr_token in events
qr_token (unique)

👉 So QR = secure, not just event_id

✅ Prevent duplicate check-in

Add constraint:

UNIQUE(event_id, user_id)
✅ Track status
status (checked_in, checked_out)
