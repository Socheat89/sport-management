<?php

class TelegramHelper {
    public static function send($message, $topic = 'booking') {
        if (!class_exists('Setting')) {
            require_once __DIR__ . '/../models/Setting.php';
        }
        
        $settingModel = new Setting();
        $botToken = $settingModel->getValue('telegram_bot_token');
        $chatId = $settingModel->getValue('telegram_chat_id');
        
        if (empty($botToken) || empty($chatId)) {
            return false;
        }
        
        $topicIdKey = 'telegram_topic_' . $topic;
        $topicId = $settingModel->getValue($topicIdKey);
        
        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $data = [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'HTML'
        ];
        
        if (!empty($topicId)) {
            $data['message_thread_id'] = $topicId;
        }
        
        $options = [
            'http' => [
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data),
                'ignore_errors' => true
            ]
        ];
        
        $context  = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);
        
        return $result !== false;
    }

    public static function format($template, $variables = []) {
        foreach ($variables as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        return $template;
    }

    public static function sendTemplated($type, $variables = [], $default = '') {
        $message = self::getTemplate($type, $variables, $default);
        return self::send($message, $type);
    }

    public static function getTemplate($type, $variables = [], $default = '') {
        if (!class_exists('Setting')) {
            require_once __DIR__ . '/../models/Setting.php';
        }
        $settingModel = new Setting();
        $template = $settingModel->getValue('telegram_template_' . $type);
        if (empty($template)) {
            $template = $default;
        }
        return self::format($template, $variables);
    }
}
