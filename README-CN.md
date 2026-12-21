SendCloud服务的Yii2组件
=========================
[English Guide](README.md)

这是一个Yii2框架的组件，该组件可以替代Yii2的SwiftMailer实现发送邮件。
利用[SendCloud](https://sendcloud.net/)的API，用户可以在SMTP端口被封的情况下发送邮件，
也可以利用SendCloud的模版和联系人列表实现更更复杂的邮件推送功能。
另外，这个组件也重构了SendCloud的短信发送的SDK，触发短信更为简洁。
这个组件是看到[yii2-sendgrid](https://github.com/pgaultier/yii2-sendgrid)而得到的启发。

安装
------------

需要 PHP 7.4 及以上版本、Yii 2.0.56 及以上的 2.0.x 版本和 yii2-httpclient 2.0.18 及以上的 2.0.x 版本。
请使用仍受支持的 PHP 版本并更新 CA 证书。所有请求均验证 HTTPS 证书。如果旧版 v1 主机无法提供有效证书，请使用 v2。

`attach()` 和 `embed()` 只应接收可信的本地文件路径。上传的内容请使用 `attachContent()` 或 `embedContent()`，
并提供不含路径的文件名。内容保存在内存中，`getAttachments()` 返回的对应字段从 `File` 改为 `Content`。
安装依赖后运行 `composer test` 可进行离线测试，不会实际发送消息。

添加 ``yii-sendcloud`` 到你的composer配置文件 composer.json :

``` json
{
    "require": {
        "softbread/yii2-sendcloud": "@dev"
    }
}
```

如何使用
------------

先把这个组件添加到web.conf的mailer:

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

你就可以用Yii2的发邮件功能了实现真正的邮件功能了：

``` php
Yii::$app->mailer->compose('contact/html')
     ->setFrom('from@domain.com')
     ->setTo($form->email)
     ->setSubject($form->subject)
     ->send();
```

Yii2 Mailer更详细的用法参见：[Yii2文档发送邮件部分](http://www.yiiframework.com/doc-2.0/guide-tutorial-mailing.html)

当然，这个扩展也支持SendCloud的模版生成的邮件：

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

利用这个扩展发送短信也非常简单，但需要你的SendCloud帐户余额不为0：
``` php
Yii::$app->sendSms->setTo(['13700000000', '13011111111'])
    ->setTemplate('1001')
    ->setVars(['code' => '000111'])
    ->send();
```

SMS的发送规则及限制参见：[SendCloud SMS API 文档](http://www.sendcloud.net/doc/sms/api/)
