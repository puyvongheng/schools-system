<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationScore extends Model
{
    use HasFactory;

    protected $table = 'evaluation_scores';

    protected $fillable = [
        'evaluation_id',
        'criteria_id',
        'score',
    ];

    protected $casts = [
        'evaluation_id' => 'integer',
        'criteria_id' => 'integer',
        'score' => 'float',
    ];

    protected static function booted()
    {
        // Delete associated scores when the evaluation is deleted
        static::deleting(function ($score) {
            $score->evaluation()->delete();
        });

        $clearCache = function () {
            \App\Services\CacheHelper::clearKeys('evaluation_dashboard_keys');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    protected $appends = ['scoreteacher'];

    public function getScoreteacherAttribute()
    {
        return self::getScoreteacher($this->score);
    }

    private static array $grades = [
        [
            'grade' => 'ខ្សោយ',
            'min' => 0.0,
            'max' => 3.0, // ប្រើសម្រាប់លក្ខខណ្ឌ < 3
            'condition' => 'ពិន្ទុ < 3',
            'color' => '#EF4444',
        ],
        [
            'grade' => 'មធ្យម',
            'min' => 3.0,
            'max' => 3.6, // < 3.6
            'condition' => 'ពិន្ទុ 3 ដល់ < 3.6',
            'color' => '#F59E0B',
        ],
        [
            'grade' => 'ល្អបង្គួរ',
            'min' => 3.6,
            'max' => 4.2, // < 4.2
            'condition' => 'ពិន្ទុ 3.6 ដល់ < 4.2',
            'color' => '#3B82F6',
        ],
        [
            'grade' => 'ល្អ',
            'min' => 4.2,
            'max' => 4.9, // < 4.9
            'condition' => 'ពិន្ទុ 4.2 ដល់ < 4.9',
            'color' => '#10B981',
        ],
        [
            'grade' => 'ល្អណាស់',
            'min' => 4.9,
            'max' => 5.0, // រហូតដល់ 5
            'condition' => 'ពិន្ទុចាប់ពី 4.9 ឡើងទៅ',
            'color' => '#047857',
        ],
    ];

    /**
     * មុខងារបំប្លែងពិន្ទុទៅជាពាក្យនិទ្ទេស (រត់តាម Dynamic Loop មិនបាច់ប្រើ If ច្រើនជួរទេ)
     */
    public static function getScoreTeacher($score)
    {
        $score = (float) $score;

        foreach (self::$grades as $g) {
            // ឆែកទៅតាមលក្ខខណ្ឌនិទ្ទេសនីមួយៗពីទាបទៅខ្ពស់
            if ($score < $g['max']) {
                return $g['grade'];

            }
        }

        // បើសិនជាពិន្ទុស្មើ 5.0 ឬលើសពីនេះ ឲ្យធ្លាក់ចូលនិទ្ទេសចុងក្រោយគេបង្អស់
        return end(self::$grades)['grade'];
    }

    public static function getGradeColor($score)
    {
        $score = (float) $score;

        foreach (self::$grades as $g) {
            if ($score < $g['max']) {
                return $g['color'];
            }
        }

        return end(self::$grades)['color'];
    }

    // ---------------------------------------------------------
    // កន្លែងសម្រាប់ Admin កែប្រែមេគុណ (System Weights Configuration)
    // ---------------------------------------------------------
    public const WEIGHT_STUDENT = 5;    // មេគុណពិន្ទុនិស្សិត

    public const WEIGHT_MANAGEMENT = 3; // មេគុណពិន្ទុថ្នាក់ដឹកនាំ
    // ---------------------------------------------------------

    public static function getMultiplication()
    {
        return [
            'student_multiplication' => self::WEIGHT_STUDENT,
            'management_multiplication' => self::WEIGHT_MANAGEMENT,
        ];
    }

    /**
     * មុខងារគណនាពិន្ទុមធ្យមភាគរួម (Weighted Average) តាមមេគុណរបស់ប្រព័ន្ធ
     */
    public static function calculateWeightedAverage($studentAvg, $managementAvg)
    {
        $wStudent = self::WEIGHT_STUDENT;
        $wManagement = self::WEIGHT_MANAGEMENT;
        $totalWeight = $wStudent + $wManagement;
        if ($totalWeight == 0) {
            return 0;
        }

        // រូបមន្តគណនាឌីណាមិក
        return (($studentAvg * $wStudent) + ($managementAvg * $wManagement)) / $totalWeight;
    }

    /**
     * មុខងារសម្រាប់ហៅទៅប្រើក្នុង Controller ដើម្បីមើលបញ្ជីកម្រិតពិន្ទុទាំងអស់
     */
    public static function getGradeList()
    {
        return self::$grades;
    }

    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function criteria()
    {
        return $this->belongsTo(EvaluationCriteria::class, 'criteria_id');
    }
}
