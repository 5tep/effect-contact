<?php
use yii\helpers\Html;
use yii\grid\GridView;
use common\modules\student\components\report\models\Report;
use common\modules\student\components\report\models\ReportReview;
use Yii;

/* @var $this yii\web\View */
/* @var $searchModel common\modules\student\components\report\models\ReportSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Отчеты на проверку';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="report-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            [
                'label' => 'Сотрудник',
                'format' => 'raw',
                'value' => function (Report $model) {
                    $lines = [
                        Html::tag('strong', $model->fullname),
                        $model->department,
                        $model->position,
                    ];
                    return implode('<br>', $lines);
                },
                'filter' => '<div class="row" style="margin: 0px 15px 0px 15px;">'
                            . Html::activeTextInput($searchModel, 'fullname', [
                                'class' => 'form-control',
                                'placeholder' => 'Поиск по ФИО'
                            ])
                            . '</div>'
                            . '<div class="row" style="margin: 0px 15px 0px 15px;">'
                            . Html::activeTextInput($searchModel, 'department', [
                                'class' => 'form-control',
                                'placeholder' => 'Поиск по Кафедре'
                            ])
                            . '</div>'
            ],
            [
                'attribute' => 'category',
                'value' => 'categoryName',
                'filter' => Report::getCategories(),
            ],
            [
                'attribute' => 'status',
                'value' => 'statusName',
                'filter' => Report::getStatuses(),
            ],
            'created_at:datetime',
            [
                'label' => 'Проверяющие',
                'format' => 'raw',
                'value' => function (Report $model) {
                    $reviews = $model->getReviews()->asArray()->all();
                    if (empty($reviews)) {
                        return Html::tag('span', ReportReview::STATUS_PENDING, ['class' => 'label label-info']);
                    } else {
                       // Yii::error(print_r($reviews, true), 'getReviews');
                        $items = [];
                        foreach ($reviews as $review) {
                            $reviewerName = $review['department']; // предполагается, что есть связь `reviewer`
                            $status = $review['status'];
                            $items[] = "$reviewerName: " . Html::tag('span', $status, ['class' => 'label label-info']);
                        }
                        return implode('<br>', $items);
                    }
                },
            ],
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{check}', // {approve} {improve}',
                'buttons' => [
                    'check' => function ($url, $model) {
                        return Html::a('<span class="glyphicon glyphicon-eye-open"></span>', $url, [
                            'title' => 'Просмотреть отчет',
                        ]);
                    },
                    'approve' => function ($url, $model) {
                        if ($model->status == Report::STATUS_UNDER_REVIEW && Yii::$app->user->id == $model->locked_by) {
                            return Html::a('<span class="glyphicon glyphicon-ok"></span>', ['approve', 'id' => $model->id], [
                                'title' => 'Одобрить отчет',
                                'data' => [
                                    'confirm' => 'Вы уверены, что хотите одобрить этот отчет?',
                                    'method' => 'post',
                                ],
                            ]);
                        }
                        return '';
                    },
                    'improve' => function ($url, $model) {
                        if ($model->status == Report::STATUS_UNDER_REVIEW && Yii::$app->user->id == $model->locked_by) {
                            return Html::a('<span class="glyphicon glyphicon-repeat"></span>', ['improve', 'id' => $model->id], [
                                'title' => 'Отправить на доработку',
                            ]);
                        }
                        return '';
                    },
                ],
            ],
        ],
    ]); ?>
</div>

<style>
    #w0 {
        background-color: #fff;
    }
</style>