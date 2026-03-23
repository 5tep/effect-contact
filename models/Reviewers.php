<?php

namespace common\modules\student\components\report\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "report_reviewers".
 *
 * @property int $id
 * @property string $department
 * @property string $fullname
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property Reviewers[] $reportReviews
 */
class Reviewers extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'report_reviewers';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class => [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => time(),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['department', 'fullname'], 'required'],
            [['created_at', 'updated_at'], 'integer'],
            [['department', 'fullname'], 'string', 'max' => 50],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'department' => 'Подразделение',
            'fullname' => 'ФИО проверяющего',
        ];
    }

    /**
     * Gets query for [[ReportReviews]].
     *
     * @return \yii\db\ActiveQuery|ReportReviewQuery
     */
    public function getReportReviews()
    {
        return $this->hasMany(Reviewers::class, ['reviewer_id' => 'id']);
    }
}