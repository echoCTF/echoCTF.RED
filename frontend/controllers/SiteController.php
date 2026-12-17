<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\base\InvalidArgumentException;
use yii\filters\VerbFilter;
use app\overloads\yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use app\models\Player;
use app\models\Profile;
use app\models\forms\LoginForm;
use app\models\forms\SignupForm;
use app\models\forms\ResendVerificationEmailForm;
use app\models\forms\VerifyEmailForm;
use app\models\forms\PasswordResetRequestForm;
use app\models\forms\ResetPasswordForm;

class SiteController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    $parent = parent::behaviors();
    unset($parent['access']['rules']['teamsAccess']);
    unset($parent['access']['rules']['eventStartEnd']);
    unset($parent['access']['rules']['eventStart']);

    return ArrayHelper::merge($parent, [
      'access' => [
        'class' => AccessControl::class,
        'only' => ['index', 'login', 'logout', 'changelog', 'register', 'request-password-reset', 'verify-email', 'resend-verification-email', 'captcha', 'suspended', 'reactivate'],
        'rules' => [
          'disabledRegs' => [
            'actions' => ['register'],
            'allow' => false,
            'roles' => ['*'],
            'matchCallback' => function ($rule, $action) {
              return Yii::$app->sys->disable_registration !== false;
            },
            'denyCallback' => function ($rule, $action) {
              return \Yii::$app->getResponse()->redirect([Yii::$app->sys->default_homepage], 303);
            },
          ],
          'indexAuth' => [
            'actions' => ['index'],
            'allow' => false,
            'roles' => ['@'],
            'matchCallback' => function ($rule, $action) {
              return Yii::$app->sys->default_homepage !== false && Yii::$app->sys->default_homepage !== "";
            },
            'denyCallback' => function ($rule, $action) {
              return \Yii::$app->getResponse()->redirect([Yii::$app->sys->default_homepage], 303);
            },
          ],
          'eventEnd' => [
            'actions' => ['register', 'request-password-reset', 'verify-email', 'resend-verification-email',],
          ],
          'eventActive' => [
            'actions' => ['register', 'verify-email', 'resend-verification-email'],
          ],
          [
            'actions' => ['logout', 'index', 'suspended'],
            'allow' => true,
            'roles' => ['@'],
          ],
          'denyAuthAccessToGuest' => [
            'actions' => ['register', 'login', 'verify-email', 'resend-verification-email', 'request-password-reset', 'captcha'],
            'allow' => false,
            'roles' => ['@'],
            'denyCallback' => function ($rule, $action) {
              \Yii::$app->session->setFlash('warning', \Yii::t('app', 'Only guests can access this area.'));
              return  \Yii::$app->getResponse()->redirect([Yii::$app->sys->default_homepage], 303);
            },
          ],
          'checkDisabledRegs' => [
            'actions' => ['register'],
            'allow' => false,
            'matchCallback' => function ($rule, $action) {
              return Yii::$app->sys->disable_registration === true;
            },
            'denyCallback' => function ($rule, $action) {
              Yii::$app->session->setFlash('info', \Yii::t('app', 'Registrations are disabled on this competition'));
              return  \Yii::$app->getResponse()->redirect(['/site/login']);
            },
          ],
          'registrationsStart' => [
            'actions' => ['register', 'request-password-reset'],
            'allow' => false,
            'roles' => ['?'],
            'matchCallback' => function ($rule, $action) {
              return Yii::$app->sys->registrations_start !== false && time() <= Yii::$app->sys->registrations_start;
            },
            'denyCallback' => function ($rule, $action) {
              if (time() <= (int)Yii::$app->sys->registrations_start)
                Yii::$app->session->setFlash('info', \Yii::t('app', "Registrations haven't started yet."));
              return  \Yii::$app->getResponse()->redirect(['/site/login']);
            },
          ],
          'registrationsEnd' => [
            'actions' => ['register',],
            'allow' => false,
            'roles' => ['?'],
            'matchCallback' => function ($rule, $action) {
              return Yii::$app->sys->registrations_end !== false && time() >= Yii::$app->sys->registrations_end;
            },
            'denyCallback' => function ($rule, $action) {
              Yii::$app->session->setFlash('info', \Yii::t('app', 'Registrations have closed and are no longer accepted!'));
              return  \Yii::$app->getResponse()->redirect(['/site/login']);
            },
          ],
          'allowGuestUsers' => [
            'actions' => ['login', 'index', 'register', 'verify-email', 'resend-verification-email', 'request-password-reset', 'captcha', 'reactivate'],
            'allow' => true,
            'roles' => ['?']
          ],
          [
            'actions' => ['changelog'],
            'allow' => true,
          ],
        ],
      ],
      'verbs' => [
        'class' => VerbFilter::class,
        'actions' => [
          'logout' => ['post'],
          'reactivate' => ['post'],
        ],
      ],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function actions()
  {
    return [
      'error' => [
        'class' => 'yii\web\ErrorAction',
      ],
      'captcha' => [
        'class' => 'app\widgets\captcha\CaptchaAction',
        'fixedVerifyCode' => (YII_ENV_TEST || YII_ENV_DEV) ? 'testme' : null,
        'offset' => 2,
        'minLength' => 7,
        'maxLength' => 7,
      ],
    ];
  }

  /**
   * Displays homepage.
   *
   * @return string
   */
  public function actionIndex()
  {
    if (!Yii::$app->user->isGuest && Yii::$app->sys->default_homepage !== false && Yii::$app->sys->default_homepage !== "") {
      return $this->redirect([Yii::$app->sys->default_homepage]);
    }

    return $this->render('index');
  }

  /**
   * Displays Maintenance page. If a file exists at `@app/web/dt.html` render it,
   * otherwise render the maintenance view file.
   * Both pages are full HTML, no layouts are applied from the application.
   *
   * @return string
   */
  public function actionMaintenance()
  {
    Yii::$app->response->statusCode = 503;

    if (file_exists(Yii::getAlias('@app/web/dt.html')) !== false)
      return \Yii::$app->view->renderFile(Yii::getAlias('@app/web/dt.html'));

    return $this->renderPartial('maintenance');
  }

  /**
   * Login action.
   *
   * @return Response|string
   */
  public function actionLogin()
  {
    if (!Yii::$app->user->isGuest) {
      return $this->goHome();
    }

    $model = new LoginForm();
    if ($model->load(Yii::$app->request->post()) && $model->login()) {
      return $this->goBack();
    }

    $model->password = '';
    return $this->render('login', [
      'model' => $model,
    ]);
  }

  /**
   * Signs user up.
   *
   * @return mixed
   */
  public function actionRegister()
  {
    $src = Yii::$app->request->get('src');
    if (is_string($src) && preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $src)) {
      Yii::$app->getSession()->set('signup_source', $src);
    }
    $model = new SignupForm();
    $model->previewIpGrouping();
    $transaction = null;
    try {
      if ($model->load(Yii::$app->request->post())) {
        $transaction = Yii::$app->db->beginTransaction();
        if (Yii::$app->sys->player_require_identification) {
          $model->identificationFile = \yii\web\UploadedFile::getInstance($model, 'identificationFile');
        }
        if (($player = $model->signup()) !== null) {
          $transaction->commit();
          // tell the sales contact when the group of the player reached its limit
          \app\components\GroupingLimitNotifier::queue($model->grouping);
          $mc = \Yii::$app->cache->memcache;
          if (!$mc->add('registeredip:' . \Yii::$app->request->userIp, 1, 3600))
            $mc->increment('registeredip:' . \Yii::$app->request->userIp);
          if (Yii::$app->sys->require_activation === true) {
            Yii::$app->session->setFlash('success', \Yii::t('app', 'Thank you for registering. Please check your inbox for the verification email. <small>Make sure you also check the spam or junk folders.</small>'));
          } elseif (Yii::$app->user->login($player)) {
            Yii::$app->session->setFlash('success', \Yii::t('app', 'Thank you for registering. Your account is activated feel free to login.'));
          }
          if ($model->groupingFull !== null) {
            // the signup was put in group 0 because the group is full
            \app\components\GroupingLimitNotifier::queue($model->groupingFull);
          }
          if ($model->groupingClosed) {
            Yii::$app->session->setFlash('warning', $model->groupingMessage !== null ? $model->groupingMessage : \Yii::t('app', 'The seats of your group are full, so you joined the public platform instead. Please contact your group administrator.'));
          }
        }
        return $this->goHome();
      }
    } catch (\Throwable $e) {
      if ($transaction !== null &&  $transaction->getIsActive()) {
        $transaction->rollBack();
        if ($model->identificationPath !== null) {
          @unlink($model->identificationPath);
        }
      }
      Yii::error($e->getMessage());
      if ($model->groupingFull !== null) {
        // the signup was refused because the group is full, the transaction is rolled back above
        \app\components\GroupingLimitNotifier::queue($model->groupingFull);
      }
      // asking the player to confirm the grouping is not a failure
      if (array_keys($model->getErrors()) !== ['groupingConfirm']) {
        Yii::$app->session->setFlash('error', \Yii::t('app', 'Registration failed.'));
      }
    }
    $referred = false;
    if (Yii::$app->getSession()->get('referred_by') !== null && \app\models\Player::findOne(Yii::$app->getSession()->get('referred_by'))) {
      $referred = \app\models\Player::findOne(Yii::$app->getSession()->get('referred_by'));
    }
    return $this->render('signup', [
      'model' => $model,
      'referred' => $referred,
    ]);
  }

  /**
   * Requests password reset.
   *
   * @return mixed
   */
  public function actionRequestPasswordReset()
  {
    if (Yii::$app->sys->disable_mailer === true) {
      Yii::$app->session->setFlash('warning', \Yii::t('app', 'Mailing operations are disabled. Contact the support to assist you with accessing your account.'));
      return $this->goHome();
    }

    $model = new PasswordResetRequestForm();
    if ($model->load(Yii::$app->request->post()) && $model->validate()) {
      if ($model->sendEmail()) {
        Yii::$app->session->setFlash('success', \Yii::t('app', 'Check your email for further instructions. Keep in mind that the token will expire.'));

        return $this->goHome();
      } else {
        Yii::$app->session->setFlash('error', \Yii::t('app', 'Sorry, we are unable to reset the password for the provided email address.'));
      }
    }

    return $this->render('requestPasswordResetToken', [
      'model' => $model,
    ]);
  }

  /**
   * Resets password.
   *
   * @param string $token
   * @return mixed
   * @throws BadRequestHttpException
   */
  public function actionResetPassword($token)
  {
    try {
      $model = new ResetPasswordForm($token);
    } catch (InvalidArgumentException $e) {
      Yii::$app->session->setFlash('warning', \Yii::t('app', 'Password reset token not found! If you have changed your password already try to sign-in.'));
      return $this->redirect(['/site/login']);
    }

    if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
      if (Yii::$app->user->login($model->player)) {
        Yii::$app->session->setFlash('success', \Yii::t('app', 'New password saved.'));
      } else {
        Yii::$app->session->setFlash('warning', Yii::t('app', 'New password saved but failed to auto sign-in.'));
      }

      return $this->redirect(['/']);
    }

    return $this->render('resetPassword', [
      'model' => $model,
    ]);
  }

  /**
   * Verify email address
   *
   * @param string $token
   * @return mixed
   * @throws BadRequestHttpException
   */
  public function actionVerifyEmail($token)
  {
    $redir = ['site/verify-email'];
    try {
      $model = new VerifyEmailForm($token);
    } catch (InvalidArgumentException $e) {
      Yii::$app->session->setFlash('warning', \Yii::t('app', 'Verification token not found! Try to login if you have verified your email already.'));
      return $this->redirect(['/site/login']);
    }
    $post = Yii::$app->request->post('VerifyEmailForm');
    $value = ArrayHelper::getValue($post, 'token');

    if ($value !== $token) {
      return $this->render('verify-email', ['model' => $model, 'token' => $token]);
    }
    $transaction = Yii::$app->db->beginTransaction();
    try {
      if ($user = $model->verifyEmail()) {
        $transaction->commit();
        if (Yii::$app->user->login($user)) {
          Yii::$app->session->setFlash('success', \Yii::t('app', 'Your email has been confirmed!'));
          $redir = ['/profile/me'];
        }
      }
    } catch (\Throwable $e) {
      $transaction->rollBack();
      Yii::$app->session->setFlash('error', \Yii::t('app', 'Sorry, we are unable to verify an account with the provided token.'));
      $redir = ['/'];
    }

    return $this->redirect($redir);
  }

  /**
   * Resend verification email
   *
   * @return mixed
   */
  public function actionResendVerificationEmail()
  {
    if (Yii::$app->sys->disable_mailer === true) {
      Yii::$app->session->setFlash('warning', \Yii::t('app', 'Mailing operations are disabled. Contact the support to assist you with accessing your account.'));
      return $this->goHome();
    }

    $model = new ResendVerificationEmailForm();
    if ($model->load(Yii::$app->request->post()) && $model->validate()) {
      if ($model->sendEmail()) {
        Yii::$app->session->setFlash('success', \Yii::t('app', 'Check your email for further instructions.'));
        return $this->goHome();
      }
      Yii::$app->session->setFlash('error', \Yii::t('app', 'Sorry, we are unable to resend verification email for the provided address.'));
    }

    return $this->render('resendVerificationEmail', [
      'model' => $model
    ]);
  }
  /**
   * Logout action.
   *
   * @return Response
   */
  public function actionLogout()
  {
    Yii::$app->user->logout();

    return $this->goHome();
  }

  public function actionChangelog()
  {;
    $changelog = @file_get_contents(Yii::getAlias("@app/Changelog.md"));
    $todo = @file_get_contents(Yii::getAlias("@app/TODO.md"));
    return $this->render('changelog', [
      'changelog' => $changelog,
      'todo' => $todo
    ]);
  }

  public function actionSuspended()
  {
    $player = Yii::$app->user->identity;
    if ($player->status !== $player::STATUS_SUSPENDED)
      return $this->redirect(['/']);
    $suspend = (new \yii\db\Query())->select(['message', 'type'])->from('player_suspend')->where(['player_id' => $player->id])->one();
    $reactivateToken = null;
    if ($suspend !== false && $suspend['type'] === 'inactivity') {
      $reactivateToken = Yii::$app->security->hashData('reactivate|' . $player->id . '|' . time(), Yii::$app->request->cookieValidationKey);
    }
    Yii::$app->user->logout();
    return $this->render('suspended', [
      'player' => $player,
      'suspendMessage' => $suspend === false ? null : $suspend['message'],
      'suspendType' => $suspend === false ? null : $suspend['type'],
      'reactivateToken' => $reactivateToken,
    ]);
  }

  /**
   * Reactivates a player that was suspended for inactivity. The player is logged out,
   * so the signed token given by `actionSuspended` (valid for 10 minutes) identifies them.
   */
  public function actionReactivate()
  {
    $data = Yii::$app->security->validateData((string) Yii::$app->request->post('token'), Yii::$app->request->cookieValidationKey);
    $parts = $data === false ? [] : explode('|', $data);
    if (count($parts) !== 3 || $parts[0] !== 'reactivate' || (int) $parts[2] < time() - 600) {
      Yii::$app->session->setFlash('error', \Yii::t('app', 'The reactivation request is invalid or has expired, please login again.'));
      return $this->redirect(['/site/login']);
    }
    $id = (int) $parts[1];
    $type = (new \yii\db\Query())->select('type')->from('player_suspend')->where(['player_id' => $id])->scalar();
    $player = Player::findOne($id);
    if ($player === null || $player->active != 1 || $player->status !== Player::STATUS_SUSPENDED || $type !== 'inactivity') {
      Yii::$app->session->setFlash('error', \Yii::t('app', 'This account cannot be reactivated.'));
      return $this->redirect(['/site/login']);
    }
    $db = Yii::$app->db;
    $transaction = $db->beginTransaction();
    try {
      $player->status = Player::STATUS_ACTIVE;
      if (!$player->saveWithSsl(false)) {
        throw new \yii\base\Exception('Failed to reactivate player ' . $id);
      }
      $db->createCommand()->delete('player_suspend', ['player_id' => $id])->execute();
      Profile::updateAll(['updated_at' => new \yii\db\Expression('NOW()')], ['player_id' => $id]);
      $transaction->commit();
    } catch (\Throwable $e) {
      $transaction->rollBack();
      Yii::error($e->getMessage());
      Yii::$app->session->setFlash('error', \Yii::t('app', 'Failed to reactivate the account, please contact the administrators.'));
      return $this->redirect(['/site/login']);
    }
    Yii::$app->session->setFlash('success', \Yii::t('app', 'Your account was reactivated, you can login now.'));
    return $this->redirect(['/site/login']);
  }
}
