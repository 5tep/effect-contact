<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use kartik\file\FileInput;
use yii\helpers\Url;
use common\modules\student\components\report\models\Report;

/* @var $this yii\web\View */
/* @var $model common\models\Report */
/* @var $form yii\widgets\ActiveForm */

$this->title = 'Создание комплекта отчётной документации';
$this->params['breadcrumbs'][] = ['label' => 'Мои отчёты', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// Получаем данные из ЭЛК
$defaultEmail = Yii::$app->user->identity->email;
?>

<div class="report-create">
    <h1><?= Html::encode($this->title) ?></h1>

    <div class="alert alert-info">
        <h4>Краткая инструкция по работе в разделе</h4>
            <p>Для представления отчётной документации по Эффективному контракту (ЭК) Вам необходимо выполнить загрузку комплектов подтверждающих документов в систему.</p>

                    <p><strong>Обратите внимание, что если Вы отчитываетесь по нескольким ставкам (долям ставки), то комплекты отчётной документации предоставляются по каждой из ставок (долей ставок) отдельно.</strong></p>
                    
                    <p><strong>Вам необходимо будет загрузить следующие документы::</strong></p>
                    <p><ul>
                            <li>Индивидуальный план – 1 файл, pdf-формат, до 10 МБ;
                            </li>
                            <li>Подтверждающие документы к индивидуальному плану – не более 20 файлов, pdf-формат, до 5 МБ каждый;
                            </li>
                            <li>План дополнительных показателей (при наличии) - 1 файл, pdf-формат, до 10 МБ;
                            </li>
                            <li>Подтверждающие документы по дополнительным показателям (при наличии) – не более 20 файлов, pdf-формат, до 5 МБ каждый
                            </li>
                        </ul>
                        При необходимости, Вы сможете также указать комментарий к направляемому комплекту документов.
                    </p>
                    
                    <p class="text-danger"><strong>ВНИМАНИЕ! После отправки комплекта отчётной документации на проверку (нажатия кнопки «Отправить» и подтверждения действия), материалы станут недоступны для редактирования и замены!</strong><br>
                    Подходите к загрузке ответственно.</p>
    </div>

    <?php $form = ActiveForm::begin([
        'id' => 'report-form',
        'options' => ['enctype' => 'multipart/form-data'],
        'fieldConfig' => [
            'template' => "{label}\n<div class=\"col-md-9\">{input}{error}</div>",
            'labelOptions' => ['class' => 'col-md-3 control-label'],
            'errorOptions' => ['class' => 'help-block'],
        ],
    ]); ?>

    <div class="panel panel-default">
        <div class="panel-body">
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'fullname')
                    ->textInput(['readonly' => true, 'value' => Yii::$app->user->identity->username])
                    ->label('ФИО') ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'department')->textInput([
                        'maxlength' => true, 'value' => $model->department
                    ])->label('Кафедра') ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'position')->textInput([
                        'maxlength' => true, 'value' => $model->position
                    ])->label('Должность') ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'rate')->textInput([
                        'type' => 'number', 'value' => $model->rate,
                        'step' => '0.01',
                        'min' => '0.01',
                        'max' => '1',
                    ])->label('Размер ставки') ?>
                </div>
            </div>

         <!--   <div class="row">
                <div class="col-md-12">
                    <?php  echo $form->field($model, 'rate_type')->textInput([
                        'maxlength' => true, 
                        'value' => $model->rate_type
                    ])->label('Вид ставки');  ?>
                </div>
            </div> -->
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'rate_type')->dropDownList(
                        ['Основное место работы' => 'Основное место работы', 
                        'Внешнее совместительство' => 'Внешнее совместительство',
                        'Внутреннее совместительство' => 'Внутреннее совместительство'],
                        ['prompt' => 'Выберите вид ставки']
                    )->label('Вид ставки') ?>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'category')->dropDownList(
                        Report::getCategories(),
                        ['prompt' => 'Выберите категорию']
                    )->label('Категория отчёта') ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'email')->textInput([
                        'maxlength' => true,
                        'value' => $defaultEmail,
                        'readonly' => true
                    ])->label('E-mail') ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'phone')->textInput([
                        'maxlength' => 50
                    ])->label('Телефон') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Файлы комплекта отчётной документации</h3>
        </div>
        <div class="panel-body">
            <div class="row">
                <div class="col-md-12">
                    <?php  echo $form->field($model, 'indicatorFile')->widget(FileInput::class, [
                        'options' => ['accept' => 'application/pdf'], //,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
                        'pluginOptions' => [
                            'showPreview' => true,
                            'showCaption' => true,
                            'showRemove' => true,
                            'showUpload' => false,
                            'browseClass' => 'btn btn-primary',
                            'browseIcon' => '<i class="glyphicon glyphicon-file"></i> ',
                            'browseLabel' => 'Выбрать файл',
                            'removeClass' => 'btn btn-danger',
                            'removeLabel' => 'Удалить',
                            'initialPreviewAsData' => true,
                            'maxFileSize' => 2*5120, // 5MB
                            'allowedFileExtensions' => ['pdf'], //, 'doc', 'docx', 'xls', 'xlsx'],
                        ]
                    ])->label('Индивидуальный план <small>(PDF, до 10 МБ)</small>'); ?>
                </div>
            </div> 
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'workloadFile[]')->widget(FileInput::class, [
                        'options' => ['multiple' => true, 'accept' => 'application/pdf'], 
                        'pluginOptions' => [
                            'showPreview' => true,
                            'showCaption' => true,
                            'showRemove' => true,
                            'showUpload' => false,
                            'browseClass' => 'btn btn-primary',
                            'browseIcon' => '<i class="glyphicon glyphicon-file"></i> ',
                            'browseLabel' => 'Выбрать файл',
                            'removeClass' => 'btn btn-danger',
                            'removeLabel' => 'Удалить',
                            'maxFileCount' => 20,
                            'initialPreviewAsData' => true,
                            'overwriteInitial' => false, // Это предотвратит замену существующих файлов
                            'append' => true,
                            'enableResumableUpload' => true,
                            'maxFileSize' => 5120, // 5MB
                            'allowedFileExtensions' => ['pdf'], //, 'doc', 'docx', 'xls', 'xlsx'],
                            'msgFilesTooMany' => 'Максимальное количество файлов: {n}',
                        ]
                    ])->label('Подтверждающие документы к индивидуальному плану <small>(PDF, до 20 файлов до 5 МБ каждый)</small><br>
                    <i>Внимание! Если Вам необходимо добавить более чем один файл – нажмите кнопку «Выбрать файл» и выберите все необходимые к добавлению файлы за один раз (для выбора нескольких файлов одновременно зажмите Ctrl на клавиатуре). 
                        Проверьте, что все необходимые к отправке на проверку файлы добавлены!</i><b>Длина имни фала должно не привышать 160 символов!!!</b>') ?>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'reportFile')->widget(FileInput::class, [
                        'options' => ['accept' => 'application/pdf', 'onchange' => 'validateFilenames(this)'], //,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
                        'pluginOptions' => [
                            'showPreview' => true,
                            'showCaption' => true,
                            'showRemove' => true,
                            'showUpload' => false,
                            'browseClass' => 'btn btn-primary',
                            'browseIcon' => '<i class="glyphicon glyphicon-file"></i> ',
                            'browseLabel' => 'Выбрать файл',
                            'removeClass' => 'btn btn-danger',
                            'removeLabel' => 'Удалить',
                            'initialPreviewAsData' => true,
                            'maxFileSize' => 2*5120, // 5MB
                            'msgSizeTooLarge' => 'Файл "{name}" (<b>{size} KB</b>) превышает максимальный размер <b>{maxSize} KB</b>.',
                            'allowedFileExtensions' => ['pdf'], //, 'doc', 'docx', 'xls', 'xlsx'],
                            'msgInvalidFileExtension' => 'Допустимы только файлы в формате PDF.',
                        ]
                    ])->label('План дополнительных показателей <small>(PDF, до 10 МБ)</small>') ?>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'additionalFiles[]')->widget(FileInput::class, [
                        'options' => ['multiple' => true, 'accept' => 'application/pdf', 'onchange' => 'validateFilenames(this)'], //,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
                        'pluginOptions' => [
                            'showPreview' => true,
                            'showCaption' => true,
                            'showRemove' => true,
                            'showUpload' => false,
                            'browseClass' => 'btn btn-primary',
                            'browseIcon' => '<i class="glyphicon glyphicon-file"></i> ',
                            'browseLabel' => 'Выбрать файлы',
                            'removeClass' => 'btn btn-danger',
                            'removeLabel' => 'Удалить',
                            'initialPreviewAsData' => true,
                            'overwriteInitial' => false, // Это предотвратит замену существующих файлов
                            'append' => true,
                            'maxFileCount' => 20,
                            'maxFileSize' => 5120, // 5MB
                            'allowedFileExtensions' => ['pdf'], //, 'doc', 'docx', 'xls', 'xlsx'],
                            'msgFilesTooMany' => 'Максимальное количество файлов: {n}',
                        ]
                    ])->label('Подтверждающие документы по дополнительным показателям <small>(PDF, до 20 файлов до 5 МБ каждый)</small><br>
                    <i>Внимание! Если Вам необходимо добавить более чем один файл – нажмите кнопку «Выбрать файл» и выберите все необходимые к добавлению файлы за один раз (для выбора нескольких файлов одновременно зажмите Ctrl на клавиатуре). 
                        Проверьте, что все необходимые к отправке на проверку файлы добавлены!</i><b>Длина имни фала должно не привышать 160 символов!!!</b>') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <h3 class="panel-title">Дополнительные сведения</h3>
        </div>
        <div class="panel-body">
            <?= $form->field($model, 'comment')->textarea(['rows' => 6, 'maxlength' => 3000])->label('Комментарий') ?>
        </div>
    </div>

    <div class="form-group text-center">
        <?= Html::a('В раздел "Эффективный контракт"', ['index'], ['class' => 'btn btn-info btn-lg']) ?>
        <?= Html::a('На главную', ['/teacher/index'], ['class' => 'btn btn-info btn-lg']) ?>
        <?= Html::submitButton('Отправить на проверку', [
            'class' => 'btn btn-success btn-lg',
            'onclick' => 'return confirm("Внимание! Документы, отправленные на проверку, становятся недоступны для редактирования, замены и дополнения! Проверьте все ли файлы Вы подкрепили!\n\nВы подтверждаете отправку на проверку?");'
        ]) ?>
    </div>

    <?php ActiveForm::end(); ?>
    <div class="alert alert-info">
        <p>Если у Вас возникла техническая проблема при загрузке файлов – обратитесь на линию технической поддержки – moodle_support@sevsu.ru.</p>
        <p>График работы службы технической поддержки пн-пт с 8:15 до 16:45.</p>
        <p>Служба технической поддержки не оказывает консультаций по содержанию и заполнению отчётной документации к эффективному контракту. При необходимости подобной консультации просим Вас обращаться к заведующему кафедрой или в курирующие соответствующий раздел Эффективного контракта службы.</p>
        <p>Служба технической поддержки не оказывает услуг по замене, догрузке забытых файлов и т.п</p>
    </div>
</div>

<?php
// JS для валидации формы
$js = <<<JS
function validateFilenames(input) {
    const maxLength = 250; // Максимальная длина имени файла (можно изменить)
    const files = input.files;
    let invalidFiles = [];
    
    // Проверяем каждый файл
    for (let i = 0; i < files.length; i++) {
        const fileName = files[i].name;
        if (fileName.length > maxLength) {
            invalidFiles.push(fileName);
        }
    }
    
    // Если есть файлы с длинными именами
    if (invalidFiles.length > 0) {
        // Очищаем выбор
        $(input).val('');
        
        // Показываем сообщение об ошибке
        alert('Следующие файлы имеют слишком длинные имена (максимум ' + maxLength + ' символов):\\n\\n' + 
              invalidFiles.join('\\n') + '\\n\\nПожалуйста, переименуйте файлы перед загрузкой.');
        
        return false;
    }
    
    return true;
}
$('#kvFileinputModal').removeClass('fade');

$('#report-form').on('beforeSubmit', function(e) {
    var form = $(this);
    var isValid = true;
    
    // Проверка обязательных полей
    form.find('[required]').each(function() {
        if (!$(this).val()) {
            $(this).closest('.form-group').addClass('has-error');
            $(this).after('<div class="help-block text-danger">Проверьте заполнение поля!</div>');
            isValid = false;
        }
    });
    
    if (!isValid) {
        $('html, body').animate({
            scrollTop: form.find('.has-error').first().offset().top - 100
        }, 500);
        return false;
    }
    
    return true;
});

// Удаление сообщений об ошибках при изменении полей
$('#report-form input, #report-form select, #report-form textarea').on('change keyup', function() {
    $(this).closest('.form-group').removeClass('has-error');
    $(this).next('.help-block').remove();
});
JS;

$this->registerJs($js);
?>