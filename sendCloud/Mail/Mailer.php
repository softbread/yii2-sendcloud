<?php
/**
 * Mail.php
 *
 * PHP version 5.6+
 *
 * @author    Philippe Gaultier <pgaultier@sweelix.net>
 * @copyright 2010-2017 Philippe Gaultier
 * @license   http://www.sweelix.net/license license
 * @version   XXX
 * @link      http://www.sweelix.net
 * @package   sweelix\sendgrid
 */

namespace SendCloud\Mail;

use SendCloud\Util\Attachment;
use SendCloud\Util\Mail as SendCloudMail;
use SendCloud\Util\Mimetypes;
use SendCloud\Util\TemplateContent;
use Yii;
use yii\base\InvalidConfigException;
use yii\base\InvalidParamException;
use yii\mail\BaseMailer;

class Mailer extends BaseMailer
{
    
    /**
     * @var string Sendcloud login
     */
    public $api_user;
    
    /**
     * @var string Sendcloud password
     */
    public $api_key;
    
    /**
     * @inheritdoc
     */
    public $messageClass = 'SendCloud\Mail\Message';
    
    /**
     * @param \SendCloud\Mail\Message $message
     * @return bool
     * @throws InvalidConfigException
     * @throws \Exception
     */
    protected function sendMessage($message)
    {
        try {
            if ($this->api_user === null || $this->api_key === null) {
                throw new InvalidConfigException('API user or API key missing');
            }
            
            $client = new SendCloudClient($this->api_user, $this->api_key);
            
            if ($client === null) {
                throw new InvalidParamException('Email transport must be configured');
            }
            
            $sendCloudMail = new SendCloudMail($message->getFrom(), $message->getTo(), $message->getSubject());
            
            $replyTo = $message->getReplyTo();
            if ($replyTo !== null) {
                $sendCloudMail->setReplyTo($replyTo);
            }
            $sendCloudMail->setFrom($message->getFrom());
            if ($message->getFromName()) {
                $sendCloudMail->setFromName($message->getFromName());
            }
            
            foreach ($message->getTo() as $email => $name) {
                $sendCloudMail->addTo($email);
            }
            if ($message->getCc()) {
                foreach ($message->getCc() as $email => $name) {
                    $sendCloudMail->addCc($email);
                }
            }
            if ($message->getBcc()) {
                foreach ($message->getBcc() as $email => $name) {
                    $sendCloudMail->addBcc($email);
                }
            }
            
            foreach ($message->getAttachments() as $item) {
                $attachment = new Attachment();
                $attachment->setFilename($item['Name']);
                $attachment->setType(Mimetypes::getInstance()->fromFilename($item['Name']));
                if (array_key_exists('Content', $item)) {
                    $content = $item['Content'];
                } else {
                    $file = $item['File'];
                    if (!is_string($file) || strpos($file, '://') !== false || !is_file($file)) {
                        throw new InvalidParamException('Expected a local attachment file.');
                    }
                    $content = file_get_contents($file);
                    if ($content === false) {
                        throw new InvalidConfigException('Cannot read attachment.');
                    }
                }
                $attachment->setContent($content);
                $sendCloudMail->addAttachment($attachment);
            }

            $templateName = $message->getTemplateName();
            
            if (is_null($templateName)) {
                $data = $message->getTextBody();
                if ($data !== null) {
                    $sendCloudMail->setPlain($data);
                }
                $data = $message->getHtmlBody();
                if ($data !== null) {
                    $sendCloudMail->setContent($data);
                }
            } else {
                $templateContent = new TemplateContent();
                $templateContent->setTemplateInvokeName($templateName);
                $templateVars = $message->getTemplateVars();
                foreach ($templateVars as $key => $var) {
                    $templateContent->addVars($key, $var);
                }
                $sendCloudMail->setTemplateContent($templateContent);
            }
            
            $result = $client->send($sendCloudMail);
            
            if ($result->getStatusCode() == 200) {
                $content = json_decode($result->getContent());
                return $content->result;
            }
        } catch (\Exception $e) {
            Yii::error('SendCloud delivery failed (' . get_class($e) . ')', __METHOD__);
        }
        
        return false;
    }
}
