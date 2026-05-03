Student UI

Form looks like:

Teacher: A
Subject: PHP

ការបង្រៀន      ⭐⭐⭐⭐☆
ការពន្យល់      ⭐⭐⭐⭐⭐
ការនិយាយស្តី    ⭐⭐⭐☆☆
ការស្លៀកពាក់    ⭐⭐⭐⭐☆

Comment: "គ្រូពន្យល់ច្បាស់ តែ sometimes និយាយលឿន"

1. criteria (Admin creates this)
teacher_reviewcriteria (
  id INT PK,
  name VARCHAR,   -- ex: "ការបង្រៀន", "ការពន្យល់"
  description TEXT
)

📌 Example data:

ការបង្រៀន
ការពន្យល់
ការនិយាយស្តី
ការស្លៀកពាក់
វិន័យ

👉 Admin controls this → flexible system

1. teacher_reviewreviews (main record)
reviews (
  id INT PK,
  student_id INT,
  teacher_id INT,
  subject_id INT,
  comment TEXT,
  created_at TIMESTAMP
)

👉 Notice: ❌ no rating here anymore

📌 3. teacher_reviewreview_ratings (VERY IMPORTANT TABLE)
review_ratings (
  id INT PK,
  review_id INT FK,
  criteria_id INT FK,
  rating INT -- 1 to 5
)

👉 This is the magic table
