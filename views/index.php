<?php

use yii\helpers\Html;
use yii\grid\GridView;
use common\modules\student\components\report\models\Report;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $searchModel common\models\search\ReportSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Предоставление отчётной документации по эффективному контракту';
$this->params['breadcrumbs'][] = $this->title;


function getStudyWeekNumber($date = null) {
    // Текущая дата, если не передана
    $date = $date ?: date('Y-m-d');

    // Преобразуем текущую дату в объект DateTime
    $currentDate = new DateTime($date);

    // Определяем 1 сентября текущего года
    $septemberFirst = new DateTime($currentDate->format('Y') . '-09-01');

    // Если текущая дата до 1 сентября, берем 1 сентября предыдущего года
    if ($currentDate < $septemberFirst) {
        $septemberFirst->modify('-1 year');
    }

    // День недели 1 сентября (1 = понедельник, 7 = воскресенье)
    $startDayOfWeek = (int) $septemberFirst->format('N');
    //echo $startDayOfWeek;
    // Если 1 сентября не понедельник, корректируем начало недели
     // Сдвиг, чтобы неделя начиналась с понедельника
    if ($startDayOfWeek > 5) {
        $adjustment = $startDayOfWeek - 5; // Сдвиг, чтобы неделя начиналась после выходных
        $septemberFirst->modify("+". $adjustment." days");
    } 
        else  $septemberFirst->modify("-$startDayOfWeek days");

    // Вычисляем разницу в днях между текущей датой и 1 сентября
    $daysDifference = $currentDate->diff($septemberFirst)->days;

    // Если текущая дата до начала учебной недели, разница отрицательная
    if ($currentDate < $septemberFirst) {
        $daysDifference *= -1;
    }

    // Вычисляем номер недели (учебная неделя начинается с 1)
    $weekNumber = ceil(($daysDifference + 1) / 7); // +1 чтобы первая неделя начиналась с 1

    return $weekNumber;
}

// Получаем текущую дату
$currentDate = date('Y-m-d');

// Получаем номер недели
$weekNumber = getStudyWeekNumber($currentDate);
$week_days = [
    "воскресенье",
    "понедельник",
    "вторник",
    "среда",
    "четверг",
    "пятница",
    "суббота",
];
$week_day = $week_days[date('w')];

// Проверяем, чётная или нечётная неделя
$isEven = $weekNumber % 2 === 0;

function parseJobDescription($description) {
    $pattern = '/^(.*?),\s*(.*?),\s*(.*?)\s*\(([\d.,]+)\),\s*(\d{4}\s*-\s*\d{4})$/u';
    if (preg_match($pattern, $description, $matches)) {
        return [
            'department' => $matches[1],
            'position' => $matches[2],
            'workplace' => $matches[3],
            'rate' => str_replace(',', '.', $matches[4]),
            'year' => $matches[5],
        ];
    }
    return [
        'department' => 'Не указано',
        'position' => 'Не указано',
        'workplace' => $description,
        'rate' => '—',
        'year' => '—',
    ];
}
?>

<div class="report-index">
    <h1><?= Html::encode($this->title) ?></h1>
    <div class="row">
        <div class="col-md-9">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">Краткая инструкция по работе в разделе</h3>
                </div>
                <div class="panel-body">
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
                    
                    <p class="text-danger"><strong>ВНИМАНИЕ! По просьбе пользователей реализована возможность добавления файлов в отправленную заявку.</strong><br>
                    До даты завершения загрузки комплектов отчётной документации (до 08.07.2025 включительно), если Вы забыли присоединить необходимые файлы, Вы можете нажать на кнопку «Редактировать» (с изображением карандаша) и внести дополнительные файлы, которые будут присоединены к направленному ранее комплекту отчётной документации.</p>
                    
                    <p>Если у Вас возникла техническая проблема при загрузке файлов – обратитесь на линию технической поддержки – <a href="mailto:moodle_support@sevsu.ru">moodle_support@sevsu.ru</a>.<br>
                    График работы службы технической поддержки: пн-пт с 8:15 до 16:45.</p>

                    <p class="text-muted">Служба технической поддержки не оказывает консультаций по содержанию, заполнению отчётной документации к эффективному контракту и т.п. При необходимости подобной консультации просим обращаться к заведующему кафедрой. Служба технической поддержки не оказывает услуг по замене, добавлению забытых файлов и т.п.</p>
                </div>
            </div>

            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">Комплекты отчётной документации преподавателя</h3>
                </div>
                <div class="panel-body">
                    <?php Pjax::begin(); ?>
                    <?= GridView::widget([
                        'dataProvider' => $dataProvider,
                    //    'filterModel' => $searchModel,
                        'tableOptions' => ['class' => 'table table-bordered table-striped'],
                        'columns' => [
                            [
                                'attribute' => 'fullname',
                                'label' => 'Краткие характеристики',
                                'format' => 'raw',
                                'value' => function($model) {
                                    $parsed = parseJobDescription($model->workplace);
                                    return Html::tag('strong', Html::encode($model->fullname)) . '<br>' .
                                        Html::tag('small',
                                            Html::encode($parsed['department']) . '<br>' .
                                            Html::encode($parsed['position']) . '<br>' .
                                            Html::encode($parsed['workplace']) . '<br>' .
                                            'Ставка: ' . Html::encode($parsed['rate']) . '<br>' .
                                            'Год: ' . Html::encode($parsed['year']),
                                            ['class' => 'text-muted']
                                        );
                                },
                            ],
                            [
                                'attribute' => 'category',
                                'label' => 'Категория',
                                'value' => function($model) {
                                    return $model->getCategoryName();
                                },
                                'filter' => Report::getCategories(),
                            ],
                            [
                                'attribute' => 'status',
                                'label' => 'Статус',
                                'format' => 'raw',
                                'value' => function($model) {
                                    return Html::tag('span', $model->getStatusName(), [
                                        'class' => 'label label-' . 
                                            ($model->status === Report::STATUS_SENT ? 'primary' : 
                                            ($model->status === Report::STATUS_UNDER_REVIEW ? 'warning' : 
                                            ($model->status === Report::STATUS_REVIEWED ? 'success' : 
                                            ($model->status === Report::STATUS_NEEDS_IMPROVEMENT ? 'danger' : 'default'))))
                                    ]);
                                },
                                'filter' => Report::getStatuses(),
                            ],
                            [
                                'class' => 'yii\grid\ActionColumn',
                                'template' => '{view} {update} {create}',
                                'buttons' => [
                                    'create' => function ($url, $model) {
                                        if (in_array($model->status, [Report::STATUS_NOT_SENT]) && in_array($model->fullname, ['Пискун Елена Ивановна']) ) {
                                            return Html::a('<span class="glyphicon glyphicon-pencil"></span>', $url, [
                                                'title' => 'Заполнить',
                                                'class' => 'btn btn-default btn-xs'
                                            ]);}
                                        },
                                    'view' => function($url, $model) {
                                        if (!in_array($model->status, [Report::STATUS_NOT_SENT])) {
                                            return Html::a('<span class="glyphicon glyphicon-eye-open"></span>', $url, [
                                                'title' => 'Просмотр',
                                                'class' => 'btn btn-default btn-xs'
                                            ]);
                                        }
                                        return '';
                                    },
                                    'update' => function($url, $model) {
                                        if (in_array($model->status, [Report::STATUS_NEEDS_IMPROVEMENT, Report::STATUS_CORRECTED])) {
                                            return Html::a('<span class="glyphicon glyphicon-pencil"></span>', $url, [
                                                'title' => 'Доработать',
                                                'class' => 'btn btn-default btn-xs'
                                            ]);
                                        }
                                        return '';
                                    },
                                ],
                            ],
                        ],
                    ]); ?>
                    <?php Pjax::end(); ?>
                    <?php 
                        $allowedEmails = ['engolovina@sevsu.ru'];
                        $userEmail = Yii::$app->user->identity->email ?? ''; // Защита от null
                        if(in_array($userEmail, $allowedEmails)){ ?>
                        <div class="row" style="margin-top: 20px;">
                            <div class="col-md-2">
                                <?= Html::a('Добавить', ['create'], ['class' => 'btn btn-success btn-default']) ?>
                            </div>
                            <div class="col-md-10 alert alert-info">
                                <strong>Внимание!</strong> Если нужной должности нет в списке, нажмите «Добавить» и внесите сведения вручную.
                                Допустимо не более трёх таких комплектов отчётной документации.
                            </div>
                        </div>
                    <?php } ?>
                </div> 
            </div>
        </div>
        <div class="col-md-3">
            <div class="week-display <?= $isEven ? 'even-week' : 'odd-week' ?>">
                <p style="margin-bottom: 0px;  padding: 5px;">Дата: <?= date('d.m.Y', strtotime($currentDate)) . ' (' . $week_day . ')' ?></p>
                <p style="padding: 5px;">Номер учебной недели: <?= $weekNumber ?></p>
            </div>
            <div class="flip-box">
                <div class="flip-box-none">
                    <div class="flip-box-front" style="color: white;">                       
                        <div class="pan-icon" style="color: white;">
                            <p class="announcement-summary">Загрузка отчётов по ЭК: </br>30.06.2025 – 08.07.2025</p>
                            <!-- <p class="announcement-summary">Проверка отчётов: </br>30.06.2025 – 29.08.2025</p> -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="flip-box">
                <div class="flip-box-none">
                    <div class="flip-box-front" style="color: white;">                       
                        <div class="pan-icon" style="color: white;">
                            <p class="announcement-summary"><a style="color: white;" href="https://disk.sevsu.ru/index.php/s/OsH6M52ZnJXxY89" target="_blank">Частые вопросы (ЧаВо)</a></p>
                            <p class="announcement-summary"><a style="color: white;" href="https://www.sevsu.ru/uni/ek/" target="_blank">Нормативные документы по ЭК</a></p>
                          <!--  <p class="announcement-summary">Бланки к заполнению</p>
                            <p class="announcement-summary">Инструкция по сканированию на МФУ СевГУ</p> -->
                            <p class="announcement-summary"><a style="color: white;" href="https://disk.sevsu.ru/index.php/s/3oYZuwE7fo1D8rI" target="_blank">Инструкция по созданию pdf документа</a></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flip-box">
                <div class="flip-box-none">
                    <div class="flip-box-front" style="color: white;">
                            <div class="pan-body">
                                <span>История входов</span>
                            </div> 
                            <div class="pan-icon">
                                <?php foreach($history as $event){
                                    echo '<p style="font-size: 14px;"> Дата: <b>'.$event['dt_event']. '</b> IP:<b>'. $event['ip'].'</b></p>';
                                }; ?>
                            </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }

        .week-display {
            border-radius: 8px;
            text-align: center;
            color: white;
            margin-left: 10px;
        }

        .even-week {
            background-color: #1D72B8; /* Зелёный для чётных */
        }

        .odd-week {
            background-color: #27348B; /* Синий для нечётных */
        }

    .flip-box-front .pan-body {
    height: 40px;
    background-color: #27348b;
    color: white;
    padding: 10px;
}
.flip-box-front .pan-icon {
    background-color: #1d72b8;
    margin: 10px;
}
    .flip-box {
  background-color: transparent;
  /*width: 90%; */
  height: 200px;
  perspective: 1000px; /* Remove this if you don't want the 3D effect */
  margin-bottom: 10px;
  margin-left: 10px;
}

/* This container is needed to position the front and back side */
.flip-box-inner {
  position: relative;
  width: 100%;
  height: 100%;
  text-align: center;
  transition: transform 0.8s;
  transform-style: preserve-3d;
}
.flip-box-none {
    position: relative;
  width: 100%;
  height: 100%;
  text-align: center;
  transition: transform 0.8s;
  transform-style: preserve-3d;
}


/* Position the front and back side */
.flip-box-front, .flip-box-back {
  position: absolute;
  width: 100%;
  height: 100%;
  -webkit-backface-visibility: hidden; /* Safari */
  backface-visibility: hidden;
  box-shadow: 0px 0px 20px -7px rgba(0,0,0,0.5);
}

/* Style the front side */
.flip-box-front {
  background-color: #1d72b8;
  color: black; 
}

.pan-icon > .fa {
        height: 34px;
        width: 34px;
        font-size: 34px;
    }
</style>