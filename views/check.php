<?php
use yii\helpers\Html;
use yii\widgets\DetailView;
use yii\bootstrap\ActiveForm;
use common\modules\student\components\report\models\Report;
use common\modules\student\components\report\models\ReportReview;

/* @var $this yii\web\View */
/* @var $model Report */
/* @var $ropReview ReportReview */
/* @var $scienceReview ReportReview */
/* @var $studentReview ReportReview */

$this->title = 'Отчет: ' . $model->fullname;
$this->params['breadcrumbs'][] = ['label' => 'Отчеты на проверку', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// Получаем проверки для каждого подразделения
$ropReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_ROP);
$scienceReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_SCIENCE);
$studentReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_STUDENT);
$dmsReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_DMS);
$adminprocReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_ADMINPROC);
$employerReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_EMPLOYER);
$markstudyReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_MARKSTUDY);
$transferReview = $model->getDepartmentReview(ReportReview::DEPARTMENT_TRANSFER);

// Определяем текущее подразделение пользователя
$userDepartment = $userDivision['department']; 
$currentReview = $model->getDepartmentReview($userDepartment);

// Функция для определения типа файла
function getFileType($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf'])) return 'pdf';
 //   if (in_array($ext, ['doc', 'docx'])) return 'word';
 //   if (in_array($ext, ['xls', 'xlsx'])) return 'excel';
 //   if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) return 'image';
    return 'other';
}

// Собираем все файлы для проверки
$filesToReview = [
    ['name' => 'Индивидуальный план', 'file' => $model->indicator_file, 'type' => 'indicator']
];

if (!empty($model->workload_file)) {
        foreach (json_decode($model->workload_file) as $file) {
            $filesToReview[] = ['name' => 'Дополнительный: ' . $file, 'file' => $file, 'type' => 'workload'];
        }
    }
    if($model->report_file != null) $filesToReview[] = ['name' => 'План дополнительных показателей', 'file' => $model->report_file, 'type' => 'report'];

if (!empty($model->additional_files)) {
    foreach (json_decode($model->additional_files) as $file) {
        $filesToReview[] = ['name' => 'Дополнительный: ' . $file, 'file' => $file, 'type' => 'additional'];
    }
}

if (!empty($model->correct_files)) {
    foreach (json_decode($model->correct_files) as $file) {
        $filesToReview[] = ['name' => 'Для исправления: ' . $file, 'file' => $file, 'type' => 'correct'];
    }
}
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.10.5/viewer.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.10.5/viewer.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfobject/2.2.8/pdfobject.min.js"></script>
<div class="report-view">

    <h1><?= Html::encode($this->title) ?></h1>
       
        <?php if ($currentReview && $currentReview->status != ReportReview::STATUS_APPROVED): ?>
            <div class="alert alert-warning">
                <p>Отчет на проверке у подразделения <?= $userDepartment ?>.</p>
            </div>
        <?php endif; 
                if(!$currentReview) : ?>
            <div class="alert alert-info">
                <p>Вы можете взять этот отчет на проверку.</p>
                <?= Html::a('Взять на проверку', ['lock', 'id' => $model->id], [
                    'class' => 'btn btn-primary',
                    'data' => [
                        'method' => 'post',
                    ],
                ]) ?>
            </div>
        <?php endif; ?>
    <div class="row">
        <div class="col-md-8">
            <?= DetailView::widget([
                'model' => $model,
                'attributes' => [
                    'fullname',
                    'department',
                    'position',
                    'rate',
                    [
                        'attribute' => 'category',
                        'value' => $model->categoryName,
                    ],
                    'email:email',
                    'phone',
                            [
                                'attribute' => 'status',
                                'value' => $model->statusName,
                            ],
                    'comment',
                    'created_at:datetime',
                    'updated_at:datetime',
                ],
            ]) ?>
        </div>
        <!-- Список файлов -->
        <div class="col-md-4">
            <h3>Файлы для проверки</h3>
            <div class="list-group" id="file-list">
                <?php foreach ($filesToReview as $index => $file): ?>
                    <a href="#" class="list-group-item file-item" 
                       data-file="<?= $file['file'] ?>" 
                       data-type="<?= $file['type'] ?>"
                       data-filetype="<?= getFileType($file['file']) ?>">
                        <?= $file['name'] ?>
                        <span class="badge"><?= strtoupper(pathinfo($file['file'], PATHINFO_EXTENSION)) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

   
    <div class= "row">
        <!-- Область просмотра -->
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading" id="file-viewer-title">
                    Выберите файл для просмотра
                </div>
                <div class="panel-body" id="file-viewer-content" style="min-height: 500px;">
                    <div class="text-center" style="padding-top: 200px; color: #999;">
                        <span class="glyphicon glyphicon-file" style="font-size: 50px;"></span>
                        <h4>Выберите файл из списка для просмотра</h4>
                    </div>
                </div>
                <div class="panel-footer">
                    <a href="#" class="btn btn-default" id="download-btn" style="display: none;" target="_blank">
                        <span class="glyphicon glyphicon-download"></span> Скачать файл
                    </a>
                </div>
            </div>
        </div>
    </div>
    <h3>Статусы проверки</h3>
    <div class="row">
    <div class="col-md-4">
            <div class="panel panel-<?= $ropReview ? $ropReview->getStatusColor() : 'default' ?>">
                <div class="panel-heading"><?= ReportReview::DEPARTMENT_ROP ?></div>
                <div class="panel-body">
                    <p>Статус: <?= $ropReview ? $ropReview->getStatusName() : 'Не проверялся' ?></p>
                    <?php if ($ropReview && $ropReview->comment): ?>
                        <p>Комментарий: <?= nl2br(Html::encode($ropReview->comment)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-<?= $adminprocReview ? $adminprocReview->getStatusColor() : 'default' ?>">
                <div class="panel-heading"><?= ReportReview::DEPARTMENT_ADMINPROC ?></div>
                <div class="panel-body">
                    <p>Статус: <?= $adminprocReview ? $adminprocReview->getStatusName() : 'Не проверялся' ?></p>
                    <?php if ($adminprocReview && $adminprocReview->comment): ?>
                        <p>Комментарий: <?= nl2br(Html::encode($adminprocReview->comment)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-<?= $employerReview ? $employerReview->getStatusColor() : 'default' ?>">
                <div class="panel-heading"><?= ReportReview::DEPARTMENT_EMPLOYER ?></div>
                <div class="panel-body">
                    <p>Статус: <?= $employerReview ? $employerReview->getStatusName() : 'Не проверялся' ?></p>
                    <?php if ($employerReview && $employerReview->comment): ?>
                        <p>Комментарий: <?= nl2br(Html::encode($employerReview->comment)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-<?= $dmsReview ? $dmsReview->getStatusColor() : 'default' ?>">
                <div class="panel-heading"><?= ReportReview::DEPARTMENT_DMS ?></div>
                <div class="panel-body">
                    <p>Статус: <?= $dmsReview ? $dmsReview->getStatusName() : 'Не проверялся' ?></p>
                    <?php if ($dmsReview && $dmsReview->comment): ?>
                        <p>Комментарий: <?= nl2br(Html::encode($dmsReview->comment)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-<?= $scienceReview ? $scienceReview->getStatusColor() : 'default' ?>">
                <div class="panel-heading"><?= ReportReview::DEPARTMENT_SCIENCE ?></div>
                <div class="panel-body">
                    <p>Статус: <?= $scienceReview ? $scienceReview->getStatusName() : 'Не проверялся' ?></p>
                    <?php if ($scienceReview && $scienceReview->comment): ?>
                        <p>Комментарий: <?= nl2br(Html::encode($scienceReview->comment)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-<?= $studentReview ? $studentReview->getStatusColor() : 'default' ?>">
                <div class="panel-heading"><?= ReportReview::DEPARTMENT_STUDENT ?></div>
                <div class="panel-body">
                    <p>Статус: <?= $studentReview ? $studentReview->getStatusName() : 'Не проверялся' ?></p>
                    <?php if ($studentReview && $studentReview->comment): ?>
                        <p>Комментарий: <?= nl2br(Html::encode($studentReview->comment)) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($currentReview): ?>
        <div class="panel panel-default">
            <div class="panel-heading">Ваша проверка</div>
            <div class="panel-body">
                <?php if ($currentReview->status === ReportReview::STATUS_IN_PROGRESS || ($currentReview->status === ReportReview::STATUS_NEEDS_IMPROVEMENT && $model->status == Report::STATUS_CORRECTED)): ?>
                    <?php $form = ActiveForm::begin(['action' => ['report/approve', 'id' => $model->id]]); ?>
                    
                    <?= $form->field($currentReview, 'comment')->textarea(['rows' => 6])->label('Комментарий') ?>
                                        
                    <div class="form-group">
                        <?= Html::submitButton('Проверено', [
                            'name' => 'status',
                            'value' => ReportReview::STATUS_APPROVED,
                            'class' => 'btn btn-success'
                        ]) ?>
                        <?= Html::submitButton('Требуется доработка', [
                            'name' => 'status',
                            'value' => ReportReview::STATUS_NEEDS_IMPROVEMENT,
                            'class' => 'btn btn-warning'
                        ]) ?>
                    </div>
                    
                    <?php ActiveForm::end(); ?>
                <?php else: ?>
                    <p>Ваш статус: <?= $currentReview->getStatusName() ?></p>
                    <?php if ($currentReview->comment): ?>
                        <p>Ваш комментарий: <?= nl2br(Html::encode($currentReview->comment)) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    <?= Html::a('Вернуться к списку', Yii::$app->session->get('reports_filter'), ['class' => 'btn btn-default']) ?>
</div>

<?php
$js = <<<JS
$(document).ready(function() {
    // Обработка выбора файла
    $('.file-item').click(function(e) {
        e.preventDefault();
        
        // Подсветка выбранного файла
        $('.file-item').removeClass('active');
        $(this).addClass('active');
        
        var fileName = $(this).data('file');
        var fileType = $(this).data('type');
        var fileFormat = $(this).data('filetype');
        var fileTitle = $(this).text().trim();
        
        // Обновляем заголовок
        $('#file-viewer-title').html(fileTitle);
        
        // Показываем кнопку скачивания
        var downloadUrl = '/report/download?id={$model->id}&type=' + fileType + '&file=' + encodeURIComponent(fileName);
        
        // Загружаем содержимое файла
        var fileUrl = '{$model->getFileUrl()}' + fileName;
        var viewerContent = $('#file-viewer-content');
        $('#download-btn').attr('href', fileUrl).show();
        
        if (fileFormat === 'pdf') {
            viewerContent.html('<div id="pdf-viewer" style="height: 500px;"></div>');
           // viewerContent.html('<iframe src="' + fileUrl + '#toolbar=0&navpanes=0" style="width:100%; height:500px;" frameborder="0"></iframe>');
           
        } 
        else if (fileFormat === 'image') {
            viewerContent.html('<img src="' + fileUrl + '" class="img-responsive" style="max-height: 500px; margin: 0 auto;">');
        }
        else {
            viewerContent.html('<div class="alert alert-info" style="margin-top: 200px; text-align: center;">' +
                '<p>Формат файла не поддерживает просмотр в браузере.</p>' +
                '<a href="' + fileUrl + '" class="btn btn-primary">Скачать файл</a>' +
                '</div>');
        }
        PDFObject.embed(fileUrl, "#pdf-viewer");
    });
    
    // Автоматически выбираем первый файл
    $('.file-item:first').click();
});
JS;

$this->registerJs($js);
?>

<style>
    #w0 {
        background-color: #fff;
    }
</style>