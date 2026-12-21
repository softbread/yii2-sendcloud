SendCloud Yii2 integration
=========================
[中文文档](README-CN.md)

This extension allows developpers to use [SendCloud](https://sendcloud.net/) as an email transport.
Also, you may use this extension to send SMS messages to Chinese cell phones via SendCloud.
This work is inspired by [yii2-sendgrid](https://github.com/pgaultier/yii2-sendgrid).

Installation
------------

Requires PHP 7.4+, Yii 2.0.56+ (2.0.x) and yii2-httpclient 2.0.18+ (2.0.x).
Use a supported PHP release with a current CA bundle. All requests require verified HTTPS.
Use API v2 if the legacy v1 host cannot provide a valid certificate.

Pass only trusted local paths to `attach()` and `embed()`. For uploaded bytes use
`attachContent()` or `embedContent()` with a plain filename. These methods now keep
bytes in memory (`Content` instead of `File` in `getAttachments()`).
Run `composer test` after installing dependencies to test without sending messages.

If you use Composer, you can update your composer.json like this :

``` json
{
    "require": {
        "softbread/yii2-sendcloud": "@dev"
    }
}
```

How to use it
------------

Add extension to your configuration

``` php
return [
    //....
    'components' => [
        'mailer' => [
            'class' => 'SendCloud\Mail\Mailer',
            'api_user' => '<your sendcloud api-user>',
            'api_key'  => '<your sendcloud api-key>'
        ],
        'sendSms' => [
            'class'  => 'SendCloud\Sms\SendSms',
            'apiUser => '<your SMS api-user>',
            'apiKey  => '<your SMS api-key>'
        ],
    ],
];
```

You can send email via SendCloud as mailer component 

``` php
Yii::$app->mailer->compose('contact/html')
     ->setFrom('from@domain.com')
     ->setTo($form->email)
     ->setSubject($form->subject)
     ->send();
```

For further instructions refer to the [related section in the Yii Definitive Guide](http://www.yiiframework.com/doc-2.0/guide-tutorial-mailing.html)

Also you can use SendCloud template Emails

``` php
Yii::$app->mailer->compose('contact/html')
     ->setFrom('from@domain.com')
     ->setTo([email1, email2])
     ->setSubject($form->subject)
     ->setTemplateName('revoke-name')
     ->setTemplateVars([
            '%name%' => ['X1', 'X2'],
            '%money%'=> [12.5, 1.9]
        ])
     ->send();
```

To send SMS message:
``` php
Yii::$app->sendSms->setTo(['13700000000', '13011111111'])
    ->setTemplate('1001')
    ->setVars(['code' => '000111'])
    ->send();
```

For further instruction refer to the [SendCloud SMS API doc](http://www.sendcloud.net/doc/sms/api/)
