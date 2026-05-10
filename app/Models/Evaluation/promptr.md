Evaluation_evaluations (
  id PK,
  teacher_id,
  MajorDegreeLevel_id,
  study_shift_id,
  good_points TEXT,
  improvements TEXT,
  created_at
)

👉 WHY:

1 row = 1 form submission
save comment + metadata
🔹 2.2 Criteria Table (Questions 2.1 → 2.20)
Evaluation_criteria (
  id PK,
  code,        -- 2.1, 2.2 ...
  question TEXT
)

👉 Example:

code question
2.1 ការរៀបចំខ្លួន...
2.2 សីលធម៌...

👉 WHY:

Flexible (អាច add question ថ្មីបាន)
មិន hardcode 20 columns ❌
🔹 2.3 Scores Table (Answers 1–5
Evaluation_
evaluation_scores (
  id PK,
  evaluation_id FK,
  criteria_id FK,
  score INT CHECK (score BETWEEN 1 AND 5)
)

👉 WHY (នេះជាចំណុចដែលធ្វើឲ្យអ្នកលើសគេ🔥):

Google Form = dynamic questions
ដូច្នេះ DB ក៏ត្រូវ dynamic
🔹 2.4 Teacher Table

ហេង ប៊ុនឌឿង → Advance Programming
🔗 3. Relationship (Mental Model)
Evaluation (1)
   ↓
Evaluation Scores (many)
   ↓
Criteria

Evaluation → Teacher

👉 នេះគឺ:

One Form → Many Answers

📊 4. Example Data Flow (Real Situation)

Student submit form:

Shift = Weekend
Teacher = ហេង ប៊ុនឌឿង
2.1 = 5
2.2 = 4
...
Comment = "បង្រៀនល្អ តែត្រូវបន្ថែម practical"
DB Save:
evaluations
id shift comment
1 weekend text
evaluation_scores
eval_id criteria_id score
1 2.1 5
1 2.2 4
🎨 5. UI Design (Like Google Form)
🔹 Section 1
Radio:
Weekday
Weekend
🔹 Section 2 (Teacher Info)
Title: Teacher Name + Subject
🔹 Section 3 (Rating)
Table style (BEST UX)
Question 1 2 3 4 5
2.1 ○ ○ ○ ○ ○

👉 React:

use map(criteria)
