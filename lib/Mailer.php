<?php
/**
 * PHPMailer 邮件发送封装
 */
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private PHPMailer $mailer;

    public function __construct()
    {
        $this->mailer = new PHPMailer(true);
        $this->mailer->CharSet = 'UTF-8';
        $this->mailer->isSMTP();
        $this->mailer->Host       = MAIL_HOST;
        $this->mailer->Port       = MAIL_PORT;
        $this->mailer->SMTPAuth   = true;
        $this->mailer->Username   = MAIL_USERNAME;
        $this->mailer->Password   = MAIL_PASSWORD;

        if (MAIL_ENCRYPTION === 'tls') {
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif (MAIL_ENCRYPTION === 'ssl') {
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }

        $this->mailer->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
    }

    /**
     * 发送新提交通知邮件
     * @param array $data 提交数据
     * @return bool 发送是否成功
     */
    public function sendNotification(array $data): bool
    {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress(NOTIFY_TO_EMAIL);

            $subject = NOTIFY_SUBJECT_PREFIX . ($data['subject'] ?: '新消息');
            $this->mailer->Subject = $subject;

            $this->mailer->isHTML(true);
            $this->mailer->Body    = $this->buildEmailBody($data);
            $this->mailer->AltBody = $this->buildPlainBody($data);

            $this->mailer->send();
            return true;
        } catch (Exception $e) {
            error_log('Mailer error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 构建 HTML 邮件正文（内联 CSS，兼容邮件客户端）
     */
    private function buildEmailBody(array $data): string
    {
        $fieldLabels = [
            'domain'  => '来源域名',
            'name'    => '姓名',
            'email'   => '邮箱',
            'phone'   => '电话',
            'subject' => '主题',
            'message' => '内容',
        ];

        $standardFields = ['domain', 'name', 'email', 'phone', 'subject', 'message'];
        $rows           = '';

        foreach ($standardFields as $field) {
            if (isset($data[$field]) && $data[$field] !== '') {
                $label = $fieldLabels[$field] ?? $field;
                $value = nl2br(htmlspecialchars($data[$field]));
                $rows .= '<tr><td style="padding:10px 15px;border:1px solid #ddd;background:#f5f7fa;font-weight:bold;width:120px;color:#333">' . $label . '</td>';
                $rows .= '<td style="padding:10px 15px;border:1px solid #ddd;color:#555">' . $value . '</td></tr>';
            }
        }

        // 额外字段
        foreach ($data as $key => $value) {
            if (in_array($key, $standardFields, true) || $key === 'ip_address' || $key === 'raw_data' || $key === 'created_at') {
                continue;
            }
            if ($value !== '' && $value !== null) {
                $rows .= '<tr><td style="padding:10px 15px;border:1px solid #ddd;background:#f5f7fa;font-weight:bold;width:120px;color:#333">' . htmlspecialchars($key) . '</td>';
                $rows .= '<td style="padding:10px 15px;border:1px solid #ddd;color:#555">' . nl2br(htmlspecialchars((string)$value)) . '</td></tr>';
            }
        }

        $time = $data['created_at'] ?? date('Y-m-d H:i:s');

        return <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f0f2f5;font-family:-apple-system,'Microsoft YaHei','PingFang SC',sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f2f5;padding:30px 0">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.08)">
      <tr><td style="background:#1a73e8;padding:25px 30px;color:#fff;font-size:20px;font-weight:bold">📬 新提交通知</td></tr>
      <tr><td style="padding:5px 30px;color:#888;font-size:13px">提交时间：{$time}</td></tr>
      <tr><td style="padding:20px 30px">
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
          {$rows}
        </table>
      </td></tr>
      <tr><td style="padding:15px 30px;background:#fafafa;color:#999;font-size:12px;text-align:center;border-top:1px solid #eee">
        此邮件由邮件通知系统自动发送
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
HTML;
    }

    /**
     * 构建纯文本邮件正文
     */
    private function buildPlainBody(array $data): string
    {
        $fieldLabels = [
            'domain'  => '来源域名',
            'name'    => '姓名',
            'email'   => '邮箱',
            'phone'   => '电话',
            'subject' => '主题',
            'message' => '内容',
        ];

        $lines   = [];
        $lines[] = '========== 新提交通知 ==========';
        $lines[] = '提交时间：' . ($data['created_at'] ?? date('Y-m-d H:i:s'));
        $lines[] = '';

        $standardFields = ['domain', 'name', 'email', 'phone', 'subject', 'message'];

        foreach ($standardFields as $field) {
            if (isset($data[$field]) && $data[$field] !== '') {
                $label   = $fieldLabels[$field] ?? $field;
                $lines[] = $label . '：' . $data[$field];
            }
        }

        foreach ($data as $key => $value) {
            if (in_array($key, $standardFields, true) || $key === 'ip_address' || $key === 'raw_data' || $key === 'created_at') {
                continue;
            }
            if ($value !== '' && $value !== null) {
                $lines[] = $key . '：' . $value;
            }
        }

        $lines[] = '';
        $lines[] = '--- 此邮件由邮件通知系统自动发送 ---';

        return implode("\n", $lines);
    }
}