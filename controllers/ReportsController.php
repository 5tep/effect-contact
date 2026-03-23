<?php

namespace common\modules\student\components\report\controllers;

use Yii;
use common\models\LiveJurnalLk;
use common\modules\student\components\report\models\Report;
use common\modules\student\components\report\models\ReportReview;
use common\modules\student\components\report\models\ReportSearch;
use common\modules\student\components\report\models\Reviewers;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class ReportsController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['index', 'view', 'create', 'update', 'list', 'check', 'lock', 'approve', 'improve', 'download', 'info'],
                        'roles' => ['teacher', 'employer'],
                    ],
                    [
                        'allow' => true,
                        'actions' => ['change-status'],
                        'roles' => ['departmentHead', 'admin'],
                    ],
                    [
                        'allow' => true,
                        'actions' => ['delete'],
                        'roles' => ['admin'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $userId = Yii::$app->user->id;
        $existingReports = Report::find()->where(['user_id' => $userId]);
        $history = LiveJurnalLk::find()
            ->select(['dt_event', 'ip'])
            ->distinct()
            ->where(['=', 'PAGE', '/user/sign-in/login'])
            ->andWhere(['=', 'user_id', Yii::$app->user->identity->guid])
            ->orderBy(['dt_event' => SORT_DESC])
            ->limit(3)
            ->asArray()
            ->all();

        if (!$existingReports->exists()) {
            foreach ($this->getWorkplaces() as $workplaceString) {
                $userdata = explode('|', $workplaceString);
                $matches = [];
                preg_match('/^(.+?),\s*(.+?)\s*\(([^)]+)\),/', $userdata[1], $matches);

                if ($matches && count($matches) === 4 && trim($matches[2]) != 'РќР° СѓСЃР»РѕРІРёСЏС… РїРѕС‡Р°СЃРѕРІРѕР№ РѕРїР»Р°С‚С‹ С‚СЂСѓРґР°') {
                    $report = new Report();
                    $report->user_id = $userId;
                    $report->fullname = Yii::$app->user->identity->username ?? '';
                    $report->department = $userdata[0];
                    $report->position = trim($matches[1]);
                    $report->rate_type = trim($matches[2]);
                    $report->workplace = $userdata[0] . ',' . $userdata[1];
                    $report->rate = (float) str_replace(',', '.', $matches[3]);
                    $report->status = Report::STATUS_NOT_SENT;
                    $report->save(false);
                }
            }
        }

        $searchModel = new ReportSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('@common/modules/student/components/report/views/index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'statuses' => Report::getStatuses(),
            'history' => $history,
        ]);
    }

    public function actionCreate($id = null)
    {
        $userId = Yii::$app->user->id;
        $workplaces = $this->getWorkplaces();

        $reportCount = Report::find()
            ->where(['user_id' => $userId])
            ->count();

        if ($reportCount - count($workplaces) >= 3) {
            Yii::$app->session->setFlash('alert', [
                'options' => ['class' => 'alert-danger'],
                'body' => 'Р’С‹ РЅРµ РјРѕР¶РµС‚Рµ СЃРѕР·РґР°РІР°С‚СЊ Р±РѕР»РµРµ 3 РљРѕРјРїР»РµРєС‚Р° РѕС‚С‡С‘С‚РЅРѕР№ РґРѕРєСѓРјРµРЅС‚Р°С†РёРё.',
            ]);
            return $this->redirect(['/report/index']);
        }

        $model = $id === null ? new Report() : $this->findModel($id);

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());
            $model->reportFile = UploadedFile::getInstance($model, 'reportFile');
            $model->workloadFile = UploadedFile::getInstances($model, 'workloadFile');
            $model->indicatorFile = UploadedFile::getInstance($model, 'indicatorFile');
            $model->additionalFiles = UploadedFile::getInstances($model, 'additionalFiles');
            $model->workplace = $model->department . ', ' . $model->position . ', ' . $model->rate_type . ' (' . $model->rate . '), 2024-2025';

            if ($model->validate() && $model->upload()) {
                $model->status = Report::STATUS_SENT;
                $model->created_at = time();

                if ($model->save(false)) {
                    $model->ensureDepartmentReviews();
                    $model->syncStatusFromReviews();

                    Yii::$app->session->setFlash('alert', [
                        'options' => ['class' => 'alert-success'],
                        'body' => Yii::t('backend', 'РљРѕРјРїР»РµРєС‚ РѕС‚С‡С‘С‚РЅРѕР№ РґРѕРєСѓРјРµРЅС‚Р°С†РёРё СѓСЃРїРµС€РЅРѕ РѕС‚РїСЂР°РІР»РµРЅ. РР·РјРµРЅРµРЅРёРµ СЃС‚Р°С‚СѓСЃРѕРІ Р·Р°СЏРІРєРё Р’С‹ СЃРјРѕР¶РµС‚Рµ РѕС‚СЃР»РµР¶РёРІР°С‚СЊ РЅР° СЌС‚РѕР№ СЃС‚СЂР°РЅРёС†Рµ Р­Р›Рљ.'),
                    ]);
                    return $this->redirect(['/report/index']);
                }

                Yii::$app->session->setFlash('alert', [
                    'options' => ['class' => 'alert-danger'],
                    'body' => 'РљРѕРјРїР»РµРєС‚ РѕС‚С‡С‘С‚РЅРѕР№ РґРѕРєСѓРјРµРЅС‚Р°С†РёРё РЅРµ СЃРѕС…СЂР°РЅРµРЅ.',
                ]);
            } else {
                $errors = $model->getFirstErrors();
                $message = 'РћС€РёР±РєР° РїСЂРё Р·Р°РіСЂСѓР·РєРµ РљРѕРјРїР»РµРєС‚Р° РѕС‚С‡С‘С‚РЅРѕР№ РґРѕРєСѓРјРµРЅС‚Р°С†РёРё: ' . implode('; ', $errors);
                Yii::$app->session->setFlash('alert', [
                    'options' => ['class' => 'alert-danger'],
                    'body' => $message,
                ]);
            }
        }

        return $this->render('@common/modules/student/components/report/views/create', [
            'model' => $model,
            'categories' => Report::getCategories(),
            'workplaces' => $workplaces,
        ]);
    }

    public function actionUpdate($id, $reviewId = null)
    {
        $model = $this->findModel($id);
        $reviews = $model->getReviewsNeedingImprovement()->all();
        $review = $this->findTeacherReview($model, $reviewId);

        if (Yii::$app->request->isPost) {
            if ($review === null) {
                Yii::$app->session->setFlash('alert', [
                    'options' => ['class' => 'alert-danger'],
                    'body' => 'РќРµС‚ Р°РєС‚РёРІРЅРѕР№ РїСЂРѕРІРµСЂРєРё РґР»СЏ РґРѕСЂР°Р±РѕС‚РєРё.',
                ]);
            } else {
                $review->correctFiles = UploadedFile::getInstances($review, 'correctFiles');

                if ($review->appendCorrectFiles()) {
                    $review->status = ReportReview::STATUS_PENDING;

                    if ($review->save(false) && $model->syncStatusFromReviews()) {
                        Yii::$app->session->setFlash('alert', [
                            'options' => ['class' => 'alert-success'],
                            'body' => Yii::t('backend', 'Р”РѕСЂР°Р±РѕС‚РєР° РїРѕ Р·Р°РјРµС‡Р°РЅРёСЋ СѓСЃРїРµС€РЅРѕ РѕС‚РїСЂР°РІР»РµРЅР° РЅР° РїРѕРІС‚РѕСЂРЅСѓСЋ РїСЂРѕРІРµСЂРєСѓ.'),
                        ]);
                        return $this->redirect(['/report/index']);
                    }
                }

                Yii::$app->session->setFlash('alert', [
                    'options' => ['class' => 'alert-danger'],
                    'body' => 'Р”РѕСЂР°Р±РѕС‚РєР° РЅРµ СЃРѕС…СЂР°РЅРµРЅР°.',
                ]);
            }
        }

        return $this->render('@common/modules/student/components/report/views/update', [
            'model' => $model,
            'reviews' => $reviews,
            'review' => $review,
        ]);
    }

    public function actionView($id)
    {
        $model = $this->findModel($id);

        return $this->render('@common/modules/student/components/report/views/view', [
            'model' => $model,
            'reviews' => $model->getReviews()->orderBy(['updated_at' => SORT_DESC])->all(),
        ]);
    }

    public function actionInfo()
    {
        return $this->render('@common/modules/student/components/report/views/info');
    }

    public function actionDelete($id)
    {
        $this->findModel($id)->delete();
        Yii::$app->session->setFlash('success', 'РљРѕРјРїР»РµРєС‚ РѕС‚С‡С‘С‚РЅРѕР№ РґРѕРєСѓРјРµРЅС‚Р°С†РёРё СѓСЃРїРµС€РЅРѕ СѓРґР°Р»С‘РЅ.');
        return $this->redirect(['/report/index']);
    }

    public function actionChangeStatus($id, $status)
    {
        $model = $this->findModel($id);
        $model->status = $status;

        if ($model->save(false)) {
            Yii::$app->session->setFlash('success', 'РЎС‚Р°С‚СѓСЃ РєРѕРјРїР»РµРєС‚Р° РѕС‚С‡С‘С‚РЅРѕР№ РґРѕРєСѓРјРµРЅС‚Р°С†РёРё СѓСЃРїРµС€РЅРѕ РёР·РјРµРЅС‘РЅ.');
        } else {
            Yii::$app->session->setFlash('error', 'РќРµ СѓРґР°Р»РѕСЃСЊ РёР·РјРµРЅРёС‚СЊ СЃС‚Р°С‚СѓСЃ РєРѕРјРїР»РµРєС‚Р° РѕС‚С‡С‘С‚РЅРѕР№ РґРѕРєСѓРјРµРЅС‚Р°С†РёРё.');
        }

        return $this->redirect(['/report/index']);
    }

    public function getWorkplaces()
    {
        $user_info = Yii::$app->getPortfolioService->loadReference([
            'Parameter' => Yii::$app->user->identity->guid,
            'ParameterType' => 'РљРѕРґ',
            'ParameterRef' => 'РЎРїСЂР°РІРѕС‡РЅРёРє.Р¤РёР·РёС‡РµСЃРєРёРµР›РёС†Р°',
        ]);

        if (!is_object($user_info) || !isset($user_info->return)) {
            return [];
        }

        $states = Yii::$app->getPortfolioService->loadEmployerStates([
            'PersonRef' => json_decode(json_encode($user_info->return->Reference), true),
        ]);

        if (!isset($states->return->EmployerState)) {
            return [];
        }

        $_states = $states->return->EmployerState;
        if (!is_array($_states)) {
            $_states = [$_states];
        }

        if (!empty($_states) && empty($recordbook_id)) {
            $recordbook_id = 0;
        }

        if (isset($_states[$recordbook_id])) {
            $props = $_states[$recordbook_id]->PropertyEmployerState;
        }

        $workplaces = [];
        foreach ($_states as $state) {
            $nextY = date('Y') + 1;
            $prevY = date('Y') - 1;

            if (
                ($state->YearRef->ReferenceName == date('Y') . ' - ' . $nextY ||
                $state->YearRef->ReferenceName == $prevY . ' - ' . date('Y')) &&
                (
                    $state->PositionRef->ReferenceName == 'РџСЂРѕС„РµСЃСЃРѕСЂ' ||
                    $state->PositionRef->ReferenceName == 'Р”РѕС†РµРЅС‚' ||
                    $state->PositionRef->ReferenceName == 'Р—Р°РІРµРґСѓСЋС‰РёР№ РєР°С„РµРґСЂРѕР№' ||
                    $state->PositionRef->ReferenceName == 'РЎС‚Р°СЂС€РёР№ РїСЂРµРїРѕРґР°РІР°С‚РµР»СЊ' ||
                    $state->PositionRef->ReferenceName == 'РџСЂРµРїРѕРґР°РІР°С‚РµР»СЊ' ||
                    $state->PositionRef->ReferenceName == 'РђСЃСЃРёСЃС‚РµРЅС‚'
                )
            ) {
                $workplaces[] = $state->DepartmentRef->ReferenceName . '|' . str_replace($state->DepartmentRef->ReferenceName . ', ', '', $state->JobDescription);
            }
        }

        return $workplaces;
    }

    public function actionList()
    {
        $searchModel = new ReportSearch();
        $dataProvider = $searchModel->search_all(Yii::$app->request->queryParams);

        return $this->render('@common/modules/student/components/report/views/list', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCheck($id)
    {
        $model = $this->findModel($id);
        $userDivision = $this->getUserDivision(Yii::$app->user->identity->email);
        if ($userDivision === null) {
            return $this->redirect(['/report/list']);
        }

        $previousUrl = Yii::$app->request->referrer;
        Yii::$app->session->set('reports_filter', $previousUrl);

        return $this->render('@common/modules/student/components/report/views/check', [
            'model' => $model,
            'userDivision' => $userDivision,
        ]);
    }

    public function actionLock($id)
    {
        $model = $this->findModel($id);
        $userDivision = $this->getUserDivision(Yii::$app->user->identity->email);
        if ($userDivision === null) {
            return $this->redirect(['/report/list']);
        }

        if ($model->status !== Report::STATUS_REVIEWED) {
            $model->ensureDepartmentReviews();
            $review = $model->getDepartmentReview($userDivision['department']);

            if ($review === null) {
                throw new NotFoundHttpException('РџСЂРѕРІРµСЂРєР° РЅРµ РЅР°Р№РґРµРЅР°.');
            }

            $review->status = ReportReview::STATUS_IN_PROGRESS;
            $review->reviewer_id = Yii::$app->user->id;

            if ($review->save(false) && $model->syncStatusFromReviews()) {
                Yii::$app->session->setFlash('alert', [
                    'options' => ['class' => 'alert-info'],
                    'body' => 'Р’С‹ РІР·СЏР»Рё РѕС‚С‡РµС‚ РЅР° РїСЂРѕРІРµСЂРєСѓ.',
                ]);
            } else {
                Yii::$app->session->setFlash('alert', [
                    'options' => ['class' => 'alert-danger'],
                    'body' => 'РќРµ СѓРґР°Р»РѕСЃСЊ РІР·СЏС‚СЊ РѕС‚С‡РµС‚ РЅР° РїСЂРѕРІРµСЂРєСѓ.',
                ]);
            }
        }

        return $this->render('@common/modules/student/components/report/views/check', [
            'model' => $model,
            'userDivision' => $userDivision,
        ]);
    }

    public function actionApprove($id)
    {
        $model = $this->findModel($id);
        $userDivision = $this->getUserDivision(Yii::$app->user->identity->email);
        if ($userDivision === null) {
            return $this->redirect(['/report/list']);
        }

        $review = $model->getDepartmentReview($userDivision['department']);
        if (!$review || (int) $review->reviewer_id !== (int) Yii::$app->user->id) {
            throw new NotFoundHttpException('РџСЂРѕРІРµСЂРєР° РЅРµ РЅР°Р№РґРµРЅР° РёР»Рё Сѓ РІР°СЃ РЅРµС‚ РїСЂР°РІ.');
        }

        $review->load(Yii::$app->request->post());
        $review->status = Yii::$app->request->post('status');

        if ($review->save() && $model->syncStatusFromReviews()) {
            Yii::$app->session->setFlash('success', 'Р РµР·СѓР»СЊС‚Р°С‚С‹ РїСЂРѕРІРµСЂРєРё СЃРѕС…СЂР°РЅРµРЅС‹.');
        } else {
            Yii::$app->session->setFlash('error', 'РќРµ СѓРґР°Р»РѕСЃСЊ СЃРѕС…СЂР°РЅРёС‚СЊ СЂРµР·СѓР»СЊС‚Р°С‚С‹ РїСЂРѕРІРµСЂРєРё.');
        }

        return $this->render('@common/modules/student/components/report/views/check', [
            'model' => $model,
            'userDivision' => $userDivision,
        ]);
    }

    public function actionImprove($id)
    {
        return $this->redirect(['update', 'id' => $id]);
    }

    public function actionDownload($id, $type, $file = null)
    {
        $model = $this->findModel($id);
        $filePath = null;

        switch ($type) {
            case 'report':
                $filePath = $model->getFilePath('report_file');
                break;
            case 'workload':
                $filePath = $model->getFilePath('workload_file');
                break;
            case 'indicator':
                $filePath = $model->getFilePath('indicator_file');
                break;
            case 'additional':
            case 'correct':
                $filePath = Yii::getAlias('@webroot/uploads/reports/') . $file;
                break;
        }

        if ($filePath && file_exists($filePath)) {
            return Yii::$app->response->sendFile($filePath);
        }

        throw new NotFoundHttpException('Р—Р°РїСЂРѕС€РµРЅРЅС‹Р№ С„Р°Р№Р» РЅРµ РЅР°Р№РґРµРЅ.');
    }

    protected function findModel($id)
    {
        if (($model = Report::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Р—Р°РїСЂРѕС€РµРЅРЅС‹Р№ РѕС‚С‡С‘С‚ РЅРµ РЅР°Р№РґРµРЅ.');
    }

    protected function getUserDivision($email)
    {
        $reviewer = Reviewers::find()
            ->select(['department', 'fullname'])
            ->where(['email' => $email])
            ->asArray()
            ->one();

        if ($reviewer) {
            return [
                'department' => $reviewer['department'],
                'fullname' => $reviewer['fullname'],
            ];
        }

        return null;
    }

    protected function findTeacherReview(Report $report, $reviewId = null): ?ReportReview
    {
        if ($reviewId !== null) {
            $review = ReportReview::findOne(['id' => $reviewId, 'report_id' => $report->id]);
            if ($review !== null && $review->status === ReportReview::STATUS_NEEDS_IMPROVEMENT) {
                return $review;
            }
        }

        return $report->getCurrentReviewForTeacher();
    }
}
