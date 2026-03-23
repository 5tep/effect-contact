<?php

namespace common\modules\student\components\report\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\UploadedFile;
use yii\helpers\Json;
use common\models\User;


/**
 * @property int $id
 * @property int $user_id
 * @property string $workplace
 * @property string $fullname
 * @property string $department
 * @property string $position
 * @property float $rate
 * @property string $category
 * @property string $email
 * @property string $phone
 * @property string $report_file
 * @property string $workload_file
 * @property string $indicator_file
 * @property string $additional_files
 * @property string $correct_files
 * @property string $comment
 * @property string $status
 * @property int $created_at
 * @property int $updated_at
 */
class Report extends ActiveRecord
{
    const STATUS_SENT = 'sent';
    const STATUS_NOT_SENT = 'not_sent';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_REVIEWED = 'reviewed';
    const STATUS_NEEDS_IMPROVEMENT = 'Требует доработки';
    const STATUS_CORRECTED = 'corrected';
    
    const CATEGORY_PPS = 'PPS';
    const CATEGORY_PPS_ROP = 'PPS_rop';
    const CATEGORY_PPS_INNOVATION = 'PPS_innovation';
    const CATEGORY_HEAD = 'HEAD';
    const CATEGORY_HEAD_ROP = 'HEAD_rop';
    

    // Добавьте другие категории по необходимости

    /**
     * @var UploadedFile
     */
    public $reportFile;
         
    /**
     * @var UploadedFile
     */
    public $indicatorFile;
    
    /**
     * @var UploadedFile[]
     */
    public $additionalFiles = [];
    public $workloadFile = [];
    public $correctFiles = [];

    public static function tableName()
    {
        return '{{%reports}}';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [['fullname', 'department', 'position', 'rate', 'rate_type','category', 'email', 'phone'], 'required'],
            [['rate'], 'number', 'min' => 0, 'max' => 1],
       //     [['count_approve'], 'number'],
            [['comment'], 'string'],
            [['fullname', 'department', 'position', 'email', 'phone'], 'string', 'max' => 255],
            [['category', 'rate_type'], 'string', 'max' => 50],
            [['email'], 'email'],
            [['status'], 'default', 'value' => self::STATUS_NOT_SENT],
            [['status'], 'in', 'range' => array_keys(self::getStatuses())],
            [['category'], 'in', 'range' => array_keys(self::getCategories())],
            [['rate_type'], 'in', 'range' => ['Основное место работы', 'Внешнее совместительство', 'Внутреннее совместительство']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['workplace'], 'string'],
            [['reportFile'], 'file', 'skipOnEmpty' => true, 'maxSize' => 10 * 1024 * 1024,'extensions' => 'pdf'],
            [['workloadFile'], 'file', 'skipOnEmpty' => true, 'maxFiles' => 20, 'maxSize' => 5 * 1024 * 1024], //'extensions' => 'pdf'],
            [['indicatorFile'], 'file', 'skipOnEmpty' => false, 'maxSize' => 10 * 1024 * 1024,'extensions' => 'pdf'],
            [['additionalFiles'], 'file', 'skipOnEmpty' => true, 'maxFiles' => 20, 'maxSize' => 5 * 1024 * 1024], // 'extensions' => 'pdf'],
            [['correctFiles'], 'file', 'skipOnEmpty' => true, 'maxFiles' => 20, 'maxSize' => 5 * 1024 * 1024, 'extensions' => 'pdf'],
            [['locked_by', 'locked_at'], 'safe'],
            //[['workloadFile'], 'validateFilenames', 'skipOnEmpty' => true],
            //[['reportFile'], 'validateFilenames', 'skipOnEmpty' => true],
            //[['indicatorFile'], 'validateFilenames', 'skipOnEmpty' => true],
            //[['additionalFiles'], 'validateFilenames', 'skipOnEmpty' => true],
            //[['correctFiles'], 'validateFilenames', 'skipOnEmpty' => true],
        ];
    }

    public function attributeLabels()
    {
        return [
            'fullname' => 'ФИО',
            'department' => 'КАфедра',
            'position' => 'Должность',
            'rate' => 'Размер ставки',
            'rate_type' => 'Вид ставки',
            'category' => 'Категория отчета',
            'email' => 'Email',
            'phone' => 'Контактный телефон',
            'status' => 'Статус',
            'comment' => 'Коментарий',
            'created_at' => 'Дата отправки',
            'updated_at' => 'Дата правки',
        ];
    }

    public function validateFilenames($attribute, $params)
    {
        $maxLength = 250; // Максимальная допустимая длина имени файла
        
        foreach ($this->$attribute as $file) {
            if (isset($file->name) && strlen($file->name) > $maxLength) {
                $this->addError($attribute, 
                    "Файл '{$file->name}' имеет слишком длинное имя. " .
                    "Максимальная длина имени файла: {$maxLength} символов.");
                return;
            }
        }
    }

    public static function getStatuses()
    {
        return [
            self::STATUS_SENT => 'Отправлен',
            self::STATUS_NOT_SENT => 'Не отправлен',
            self::STATUS_UNDER_REVIEW => 'На проверке',
            self::STATUS_REVIEWED => 'Проверен',
            self::STATUS_NEEDS_IMPROVEMENT => 'Требует доработки',
            self::STATUS_CORRECTED => 'Исправлен',
        ];
    }

    public static function getCategories()
    {
        return [
            self::CATEGORY_PPS => 'ППС',
            self::CATEGORY_PPS_ROP => 'ППС РОП',
            self::CATEGORY_PPS_INNOVATION => 'ППС-исследователь',
            self::CATEGORY_HEAD => 'Заведующий кафедрой',
            self::CATEGORY_HEAD_ROP => 'Заведующий кафедрой РОП',
            // Добавьте другие категории
        ];
    }

    public function upload()
    {
        if ($this->validate()) {
            $uploadPath = Yii::getAlias('@webroot/uploads/reports');
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }
            $date = Yii::$app->formatter->asDatetime(time(), 'php:YmdHis');
            $parts = explode(' ', $this->fullname); // Разбиваем строку по пробелам

            if (count($parts) >= 3) {
                $lastName = $parts[0]; // Фамилия
                $firstNameInitial = mb_substr($parts[1], 0, 1); // Первая буква имени
                $middleNameInitial = mb_substr($parts[2], 0, 1); // Первая буква отчества
                
                $fio = $lastName . $firstNameInitial . $middleNameInitial;
            } elseif (count($parts) == 2) {
                // Если только фамилия и имя (без отчества)
                $lastName = $parts[0];
                $firstNameInitial = mb_substr($parts[1], 0, 1);
                
                $fio = $lastName . $firstNameInitial;
            }
            // Сохраняем основной файл отчёта
            if(isset($this->reportFile->extension)){
            $reportFileName = 'ipd_' .$this->id . '_' . $fio . '_' . $date . '.' . $this->reportFile->extension;
            $this->reportFile->saveAs($uploadPath . '/' . $reportFileName);
            $this->report_file = $reportFileName;}
            
            // Сохраняем файл нагрузки
            $workloadFile = [];
            $filesToProcess = is_array($this->workloadFile) ? $this->workloadFile : [$this->workloadFile];
            foreach ($filesToProcess as $file) {
                if (!is_object($file) || !isset($file->name, $file->extension)) {
                    continue; // или можно выбросить исключение
                }
                $fileName = '_' .$this->id . '_' . $fio . '_' . mb_substr($file->name, 0, 180) . '_' . $date . '.' . $file->extension;
                $file->saveAs($uploadPath . '/' . $fileName);
                $workloadFile[] = $fileName;
            }
            $this->workload_file = json_encode($workloadFile);

            // Сохраняем файл инд.план
            $indicatorFileName = 'ip_' .$this->id . '_' . $fio . '_' . $date . '.' . $this->indicatorFile->extension;
            $this->indicatorFile->saveAs($uploadPath . '/' . $indicatorFileName);
            $this->indicator_file = $indicatorFileName;
            
            // Сохраняем дополнительные файлы
            $additionalFiles = [];
            $filesToProcess = is_array($this->additionalFiles) ? $this->additionalFiles : [$this->additionalFiles];
            foreach ($filesToProcess as $file) {
                if (!is_object($file) || !isset($file->name, $file->extension)) {
                    continue; // или можно выбросить исключение
                }
                $fileName = '_' .$this->id . '_' . $fio . '_' . mb_substr($file->name, 0, 180) . '_'  . $date . '.' . $file->extension;
                $file->saveAs($uploadPath . '/' . $fileName);
                $additionalFiles[] = $fileName;
            }
            $this->additional_files = json_encode($additionalFiles);

            return true;
        }
        return false;
    }

    public function upload_correct($existsFiles = [])
    {
        $uploadPath = Yii::getAlias('@webroot/uploads/reports');
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }
        $correctFiles = json_decode($existsFiles);            
        foreach ($this->correctFiles as $file) {
                $fileName = 'correct_' . $this->id . '_' . uniqid() . '.' . $file->extension;
                $file->saveAs($uploadPath . '/' . $fileName);
                $correctFiles[] = $fileName;
            }
        $this->correct_files = json_encode($correctFiles);
        return true;
    }

    public function getFileUrl()
    {
        $baseUrl = Yii::getAlias('@web');
        $path = "/uploads/reports/";

        return $baseUrl . $path;
    }

    public function getFilePath($attribute)
    {
        $basePath = Yii::getAlias('@webroot/uploads/reports');

        switch ($attribute) {
            case 'report_file':
                return $this->reportFile ? $basePath . '/' . $this->reportFile : null;
        //        case 'workload_file':
        //            return $this->workloadFile ? $basePath . '/' . $this->workloadFile : null;
            case 'indicator_file':
                    return $this->indicatorFile ? $basePath . '/' . $this->indicatorFile : null;
            default:
                return null;
        }
    }

    public function getWorkloadFilesPaths($workloadFile)
    {
        $files = [];
        if (!empty($workloadFile)) {
            try {
                $fileNames = Json::decode($workloadFile);
                if (is_array($fileNames)) {
                    foreach ($fileNames as $file) {
                        $files[] = Yii::getAlias('@webroot/uploads/reports/') . DIRECTORY_SEPARATOR . $file;
                    }
                }
            } catch (\Exception $e) {
                Yii::error("Ошибка декодирования workloadFiles: " . $e->getMessage(), __METHOD__);
            }
        }

        return $files;
    }
    public function getAdditionalFilesPaths($additionalFiles)
    {
        $files = [];
        if (!empty($additionalFiles)) {
            try {
                $fileNames = Json::decode($additionalFiles);
                if (is_array($fileNames)) {
                    foreach ($fileNames as $file) {
                        $files[] = Yii::getAlias('@webroot/uploads/reports/') . DIRECTORY_SEPARATOR . $file;
                    }
                }
            } catch (\Exception $e) {
                Yii::error("Ошибка декодирования additionalFiles: " . $e->getMessage(), __METHOD__);
            }
        }

        return $files;
    }

    public function getCorrectFilesPaths($correctFiles)
    {
        $files = [];
        if (!empty($correctFiles)) {
            try {
                $fileNames = Json::decode($correctFiles);
                if (is_array($fileNames)) {
                    foreach ($fileNames as $file) {
                        $files[] = Yii::getAlias('@webroot/uploads/reports/') . DIRECTORY_SEPARATOR . $file;
                    }
                }
            } catch (\Exception $e) {
                Yii::error("Ошибка декодирования correctFiles: " . $e->getMessage(), __METHOD__);
            }
        }

        return $files;
    }

    public function getAdditionalFilesUrls()
    {
        $urls = [];

        if ($this->additionalFiles) {
            $files = json_decode($this->additionalFiles, true);

            if (is_array($files)) {
                foreach ($files as $file) {
                    $urls[] = Url::to('@web/uploads/reports/' . $file, true);
                }
            }
        }

        return $urls;
    }

    public function getWorkloadFilesUrls()
    {
        $urls = [];

        if ($this->workloadFile) {
            $files = json_decode($this->workloadFile, true);

            if (is_array($files)) {
                foreach ($files as $file) {
                    $urls[] = Url::to('@web/uploads/reports/' . $file, true);
                }
            }
        }

        return $urls;
    }


    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($insert) {
                $this->user_id = Yii::$app->user->id;
            }
            return true;
        }
        return false;
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getStatusName()
    {
        $statuses = self::getStatuses();
        return $statuses[$this->status] ?? $this->status;
    }

    public function getCategoryName()
    {
        $categories = self::getCategories();
        return $categories[$this->category] ?? $this->category;
    }

    // Добавить методы для работы с блокировкой
    public function lock()
    {
        // Проверяем, что текущий статус позволяет блокировку
        $allowedStatuses = [
            self::STATUS_SENT,
            self::STATUS_CORRECTED,
            self::STATUS_REVIEWED
        ];
        
        if (!in_array($this->status, $allowedStatuses)) {
            $this->locked_by = Yii::$app->user->id;
            $this->locked_at = date('Y-m-d H:i:s');
            return $this->save(false);
        }
        
        $this->status = self::STATUS_UNDER_REVIEW;
        $this->locked_by = Yii::$app->user->id;
        $this->locked_at = date('Y-m-d H:i:s');
        
        return $this->save(false);
    }

    public function unlock()
    {
        $this->locked_by = null;
        $this->locked_at = null;
        return $this->save(false);
    }

    public function isLocked()
    {
        return $this->locked_by !== null && $this->locked_by != Yii::$app->user->id;
    }

    public function getReviews()
    {
        return ReportReview::find()->where(['report_id' => $this->id]);
    }

    public function getDepartmentReview($department)
    {
        return $this->getReviews()
            ->andWhere(['department' => $department])
            ->one();
    }

    public function ensureDepartmentReviews(): void
    {
        foreach (array_keys(ReportReview::getDepartments()) as $department) {
            if ($this->getDepartmentReview($department) !== null) {
                continue;
            }

            $review = new ReportReview([
                'report_id' => $this->id,
                'department' => $department,
                'status' => ReportReview::STATUS_PENDING,
            ]);
            $review->save(false);
        }
    }

    public function syncStatusFromReviews(): bool
    {
        if ($this->status === self::STATUS_NOT_SENT) {
            return true;
        }

        $reviews = $this->getReviews()->all();
        if (empty($reviews)) {
            $newStatus = self::STATUS_SENT;
        } else {
            $statuses = array_map(static function (ReportReview $review) {
                return $review->status;
            }, $reviews);

            if (in_array(ReportReview::STATUS_NEEDS_IMPROVEMENT, $statuses, true)) {
                $newStatus = self::STATUS_NEEDS_IMPROVEMENT;
            } elseif (count(array_unique($statuses)) === 1 && $statuses[0] === ReportReview::STATUS_PENDING) {
                $newStatus = self::STATUS_SENT;
            } elseif (count(array_filter($statuses, static function ($status) {
                return $status === ReportReview::STATUS_APPROVED;
            })) === count($statuses)) {
                $newStatus = self::STATUS_REVIEWED;
            } else {
                $newStatus = self::STATUS_UNDER_REVIEW;
            }
        }

        if ($this->status === $newStatus) {
            return true;
        }

        $this->status = $newStatus;
        return $this->save(false, ['status', 'updated_at']);
    }

    public function getReviewsNeedingImprovement()
    {
        return $this->getReviews()
            ->andWhere(['status' => ReportReview::STATUS_NEEDS_IMPROVEMENT])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public function getCurrentReviewForTeacher()
    {
        return $this->getReviewsNeedingImprovement()->one();
    }

}
