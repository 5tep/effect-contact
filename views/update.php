<?php

use common\modules\student\components\report\models\Report;
use common\modules\student\components\report\models\ReportReview;
use kartik\file\FileInput;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model Report */
/* @var $reviews ReportReview[] */
/* @var $review ?ReportReview */

$this->title = 'Доработка комплекта #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Мои отчеты', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="report-view">
    <h1><?= Html::encode($this->title) ?></h1>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'fullname',
            'department',
            'position',
            'rate',
            [
                'attribute' => 'status',
                'value' => $model->getStatusName(),
            ],
        ],
    ]) ?>

    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Проверки, ожидающие доработки</h3>
        </div>
        <div class="panel-body">
            <?php if (empty($reviews)): ?>
                <p>Активных замечаний по этому комплекту сейчас нет.</p>
            <?php else: ?>
                <ul class="list-group">
                    <?php foreach ($reviews as $item): ?>
                        <li class="list-group-item <?= $review && $review->id === $item->id ? 'active' : '' ?>">
                            <?= Html::a(
                                Html::encode($item->department),
                                ['update', 'id' => $model->id, 'reviewId' => $item->id],
                                ['style' => $review && $review->id === $item->id ? 'color:#fff;' : '']
                            ) ?>
                            <div>
                                <small><?= Html::encode($item->getStatusName()) ?></small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($review !== null): ?>
        <div class="panel panel-warning">
            <div class="panel-heading">
                <h3 class="panel-title"><?= Html::encode($review->department) ?></h3>
            </div>
            <div class="panel-body">
                <p><strong>Статус проверки:</strong> <?= Html::encode($review->getStatusName()) ?></p>
                <?php if ($review->comment): ?>
                    <p><strong>Замечание проверяющего:</strong></p>
                    <div class="well"><?= nl2br(Html::encode($review->comment)) ?></div>
                <?php endif; ?>

                <?php $existingFiles = $review->getCorrectFilesList(); ?>
                <?php if (!empty($existingFiles)): ?>
                    <p><strong>Уже загруженные файлы по этой проверке:</strong></p>
                    <ul>
                        <?php foreach ($existingFiles as $file): ?>
                            <li><?= Html::a(Html::encode($file), $model->getFileUrl() . $file, ['target' => '_blank']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php $form = ActiveForm::begin([
                    'id' => 'report-review-form',
                    'options' => ['enctype' => 'multipart/form-data'],
                ]); ?>

                <?= $form->field($review, 'correctFiles[]')->widget(FileInput::class, [
                    'options' => ['multiple' => true, 'accept' => 'application/pdf'],
                    'pluginOptions' => [
                        'showPreview' => true,
                        'showCaption' => true,
                        'showRemove' => true,
                        'showUpload' => false,
                        'browseClass' => 'btn btn-primary',
                        'removeClass' => 'btn btn-danger',
                        'allowedFileExtensions' => ['pdf'],
                        'maxFileCount' => 20,
                        'maxFileSize' => 5120,
                    ],
                ])->label('Файлы доработки (PDF, до 20 файлов по 5 МБ)') ?>

                <div class="form-group">
                    <?= Html::a('К списку', ['index'], ['class' => 'btn btn-default']) ?>
                    <?= Html::submitButton('Отправить на повторную проверку', ['class' => 'btn btn-success']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    <?php endif; ?>
</div>
