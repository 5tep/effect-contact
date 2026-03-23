<?php

namespace common\modules\student\components\report\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\UploadedFile;
use common\modules\student\components\report\models\Reviewers;


/**
 * @property int $id
 * @property int $report_id
 * @property string $department
 * @property int $reviewer_id
 * @property string $status
 * @property string $comment
 * @property string $correct_files
 * @property int $created_at
 * @property int $updated_at
 */
class ReportReview extends ActiveRecord
{
    /**
     * @var UploadedFile[]
     */
    public $correctFiles = [];
    const DEPARTMENT_ROP = 'Дирекция развития образовательных программ';
    const DEPARTMENT_SCIENCE = 'Дирекция научной деятельности';
    const DEPARTMENT_STUDENT = 'Студенческий офис';
    const DEPARTMENT_DMS = 'Дирекция международного сотрудничества';
    const DEPARTMENT_ADMINPROC = 'Диркция административных процессов';
    const DEPARTMENT_EMPLOYER = 'Центр карьеры и трудоустройства';
    const DEPARTMENT_MARKSTUDY = 'Центр оченки качества образования';
    const DEPARTMENT_TRANSFER = 'Центр трансфера технологий';
    
    const STATUS_PENDING = 'Ожидает проверки';
    const STATUS_IN_PROGRESS = 'На проверке';
    const STATUS_APPROVED = 'Проверен';
    const STATUS_NEEDS_IMPROVEMENT = 'Требует доработки';

    public static function tableName()
    {
        return '{{%report_reviews}}';
    }

    public function behaviors()
    {
        return [
            'timestamp' => [
                'class' => \yii\behaviors\TimestampBehavior::class,
            ],
        ];
    }

    public function rules()
    {
        return [
            [['report_id', 'department'], 'required'],
            [['report_id', 'reviewer_id'], 'integer'],
            [['comment'], 'string'],
            [['department', 'status'], 'string', 'max' => 50],
            [['correct_files'], 'string'],
            [['correctFiles'], 'file', 'skipOnEmpty' => true, 'maxFiles' => 20, 'maxSize' => 5 * 1024 * 1024, 'extensions' => 'pdf'],
            ['status', 'default', 'value' => self::STATUS_PENDING],
            ['status', 'in', 'range' => array_keys(self::getStatuses())],
            ['department', 'in', 'range' => array_keys(self::getDepartments())],
        ];
    }

    public static function getStatuses()
    {
        return [
            self::STATUS_PENDING => 'Ожидает проверки',
            self::STATUS_IN_PROGRESS => 'В процессе проверки',
            self::STATUS_APPROVED => 'Проверен',
            self::STATUS_NEEDS_IMPROVEMENT => 'Требует доработки',
        ];
    }

    public static function getDepartments()
    {
        return [
            self::DEPARTMENT_ROP => 'Дирекция развития образовательных программ',
            self::DEPARTMENT_SCIENCE => 'Дирекция научной деятельности',
            self::DEPARTMENT_STUDENT => 'Студенческий офис',
            self::DEPARTMENT_DMS => 'Дирекция международного сотрудничества',
            self::DEPARTMENT_ADMINPROC => 'Диркция административных процессов',
            self::DEPARTMENT_EMPLOYER => 'Центр карьеры и трудоустройства',
            self::DEPARTMENT_MARKSTUDY => 'Центр оченки качества образования',
            self::DEPARTMENT_TRANSFER => 'Центр трансфера технологий',
        ];
    }

    public function upload_correct()
    {
        return $this->appendCorrectFiles();
    }

    public function getReport()
    {
        return $this->hasOne(Report::class, ['id' => 'report_id']);
    }

    public function getReviewer()
    {
        return $this->hasOne(Reviewers::class, ['id' => 'reviewer_id']);
    }

    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($this->isNewRecord && $this->status === self::STATUS_IN_PROGRESS) {
                $this->reviewer_id = Yii::$app->user->id;
            }
            return true;
        }
        return false;
    }

    public function uploadCorrectFiles()
    {
        $this->correctFiles = UploadedFile::getInstances($this, 'correctFiles');
        return $this->appendCorrectFiles();
    }

    public function getStatusName()
    {
        return self::getStatuses()[$this->status] ?? $this->status;
    }

    public function getStatusColor()
    {
        switch ($this->status) {
            case self::STATUS_APPROVED: return 'success';
            case self::STATUS_NEEDS_IMPROVEMENT: return 'warning';
            case self::STATUS_IN_PROGRESS: return 'info';
            default: return 'default';
        }
    }

    public function getFileUrl($file)
    {
        return Yii::getAlias('@web/uploads/reports/') . $file;
    }

    public function appendCorrectFiles(array $existingFiles = null): bool
    {
        $uploadPath = Yii::getAlias('@webroot/uploads/reports');
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $storedFiles = $existingFiles;
        if ($storedFiles === null) {
            $storedFiles = json_decode((string) $this->correct_files, true) ?: [];
        }

        foreach ($this->correctFiles as $file) {
            $fileName = 'review_' . $this->id . '_' . uniqid('', true) . '.' . $file->extension;
            if ($file->saveAs($uploadPath . '/' . $fileName)) {
                $storedFiles[] = $fileName;
            }
        }

        $this->correct_files = json_encode($storedFiles);
        return true;
    }

    public function getCorrectFilesList(): array
    {
        return json_decode((string) $this->correct_files, true) ?: [];
    }

}
