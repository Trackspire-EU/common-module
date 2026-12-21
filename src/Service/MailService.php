<?php

declare(strict_types=1);

namespace Trackspire\CommonModule\Service;

use DateTimeImmutable;
use DateTimeZone;
use Resend;
use Resend\Client as ResendClient;
use Trackspire\CommonModule\Repository\EnvironmentRepository;
use Trackspire\CommonModule\Value\User\SecurityNotice;
use Trackspire\CommonModule\Value\User\UserEmail;
use Trackspire\CommonModule\Value\User\UserName;

class MailService
{
    /** Resend dashboard template ID for the password reset email */
    private const string TEMPLATE_PASSWORD_RESET = '0556400b-9812-4eb2-94c6-287550783bd7';

    /** Resend dashboard template ID for the organization invitation email */
    private const string TEMPLATE_ORG_INVITATION = '51ca5d73-5515-4465-ad0b-a84da700ca9c';

    /** Resend dashboard template ID for the early access invitation email */
    private const string TEMPLATE_EARLY_ACCESS_INVITATION = 'ad3a2195-64d4-4d43-9a42-25fc46cdf0bb';

    /** Resend dashboard template ID for the weekly report email */
    private const string TEMPLATE_WEEKLY_REPORT = 'bb90f527-f132-4d53-a230-fe973f97d940';

    /** Resend dashboard template ID for the new-login-location alert email */
    private const string TEMPLATE_NEW_LOGIN = '036db034-507b-46f3-9bc1-929b29f56d91';

    /** Resend dashboard template ID for confirming an email address, after registration or an address change */
    private const string TEMPLATE_EMAIL_CONFIRMATION = 'eb0178f2-6686-442c-ab63-2f832145fcea';

    /** Resend dashboard template ID for security notices about changes to an account */
    private const string TEMPLATE_SECURITY_NOTICE = '4c6ae8ad-9423-4fb0-9c21-9e373618b1db';

    /** Resend dashboard template ID for confirming the deletion of an account */
    private const string TEMPLATE_ACCOUNT_DELETION = 'd4628cd4-494b-4821-8fc6-d16fe55e3772';

    /** Resend dashboard template ID for the welcome email, sent once the address is confirmed */
    private const string TEMPLATE_WELCOME = 'b44e1711-b51c-47ca-bdd7-ffdffc1a98df';

    /** Resend dashboard template ID for adding a password to an account that signs in through a provider */
    private const string TEMPLATE_PASSWORD_SETUP = '6a1ef75b-c3a1-4200-ac17-7748f30e54df';

    /** Where the welcome email points for help */
    private const string DOCS_URL = 'https://docs.trackspire.eu/docs/installation';

    /** How long a confirmation link stays valid, as shown in the mail */
    private const string EMAIL_CONFIRMATION_EXPIRES_IN = '24 hours';

    private readonly ResendClient $resend;

    public function __construct(
        private readonly EnvironmentRepository $envRepo,
    ) {
        $this->resend = Resend::client($this->envRepo->get('RESEND_API_KEY'));
    }

    public function sendPasswordResetEmail(string $toEmail, string $resetToken): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');
        $resetUrl = $appUrl . '/reset-password?token=' . urlencode($resetToken);

        $this->sendTemplate(
            $toEmail,
            'Reset your Trackspire password',
            self::TEMPLATE_PASSWORD_RESET,
            [
                'RESET_URL' => $resetUrl,
                'EXPIRES_IN' => '1 hour',
            ],
        );
    }

    /** Uses the reset flow: the link opens the reset page, which sets the first password just the same. */
    public function sendPasswordSetupEmail(UserEmail $toEmail, string $resetToken): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');

        $this->sendTemplate(
            $toEmail->asString(),
            'Set a password for your Trackspire account',
            self::TEMPLATE_PASSWORD_SETUP,
            [
                'SETUP_URL' => $appUrl . '/reset-password?setup=1&token=' . urlencode($resetToken),
                'EXPIRES_IN' => '1 hour',
            ],
        );
    }

    public function sendInvitationEmail(UserEmail $toEmail, string $token): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');
        $acceptUrl = $appUrl . '/accept-invite?token=' . urlencode($token);

        $this->sendTemplate(
            $toEmail->asString(),
            'You have been invited to Trackspire',
            self::TEMPLATE_ORG_INVITATION,
            [
                'ACCEPT_URL' => $acceptUrl,
                'EXPIRES_IN' => '7 days',
            ],
        );
    }

    public function sendEarlyAccessInvitationEmail(UserEmail $toEmail, string $formattedCode): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');
        $registerUrl = $appUrl . '/register?code=' . urlencode($formattedCode) . '&email=' . urlencode($toEmail->asString());

        $this->sendTemplate(
            $toEmail->asString(),
            'Your Trackspire early access invitation',
            self::TEMPLATE_EARLY_ACCESS_INVITATION,
            [
                'REGISTER_URL' => $registerUrl,
                'INVITE_CODE' => $formattedCode,
            ],
        );
    }

    /**
     * The template declares ORG_LOGO_URL with the Trackspire logo as fallback value. It is therefore only sent for
     * organizations that uploaded their own logo.
     */
    public function sendWeeklyReport(
        string $toEmail,
        string $siteName,
        string $siteDomain,
        array $data,
        ?string $organizationLogoUrl = null,
    ): void {
        $appUrl     = $this->envRepo->get('APP_URL', 'http://localhost:5173');
        $period     = $data['period'];
        $kpis       = $data['kpis'];
        $bounceRate = $kpis['bounceRate'] !== null ? $kpis['bounceRate'] . '%' : '—';

        $topPagesRows = '';
        foreach ($data['topPages'] as $page) {
            $path = htmlspecialchars($page['pathname'], ENT_QUOTES);
            $pv   = (int) $page['pageviews'];
            $topPagesRows .= "<tr><td style='padding:6px 0;color:#374151;'>$path</td><td style='padding:6px 0;text-align:right;color:#6b7280;'>$pv</td></tr>";
        }

        $topSourcesRows = '';
        foreach ($data['topSources'] as $src) {
            $source = htmlspecialchars($src['source'], ENT_QUOTES);
            $pv     = (int) $src['pageviews'];
            $topSourcesRows .= "<tr><td style='padding:6px 0;color:#374151;'>$source</td><td style='padding:6px 0;text-align:right;color:#6b7280;'>$pv</td></tr>";
        }

        $variables = [
            'SITE_NAME' => $siteName,
            'SITE_DOMAIN' => $siteDomain,
            'PERIOD_FROM' => (string) $period['from'],
            'PERIOD_TO' => (string) $period['to'],
            // Resend checks values against the types declared in the template, which are all `string` here.
            'PAGEVIEWS' => (string) $kpis['pageviews'],
            'VISITORS' => (string) $kpis['visitors'],
            'SESSIONS' => (string) $kpis['sessions'],
            'BOUNCE_RATE' => $bounceRate,
            'TOP_PAGES_HTML' => $topPagesRows,
            'TOP_SOURCES_HTML' => $topSourcesRows,
            'DASHBOARD_URL' => $appUrl,
        ];

        if ($organizationLogoUrl !== null) {
            $variables['ORG_LOGO_URL'] = $organizationLogoUrl;
        }

        $this->sendTemplate($toEmail, "Weekly report: $siteName", self::TEMPLATE_WEEKLY_REPORT, $variables);
    }

    public function sendNewLoginEmail(
        string $toEmail,
        string $ipAddress,
        ?string $city,
        ?string $countryCode,
        DateTimeImmutable $loginAt,
    ): void {
        $location = $city !== null && $countryCode !== null
            ? "$city, $countryCode"
            : ($countryCode ?? 'Unknown location');

        $this->sendTemplate(
            $toEmail,
            'New login to your Trackspire account',
            self::TEMPLATE_NEW_LOGIN,
            [
                'IP_ADDRESS' => $ipAddress,
                'LOCATION' => $location,
                'LOGIN_TIME' => $loginAt->format(DATE_ATOM),
            ],
        );
    }

    public function sendRegistrationConfirmation(UserEmail $toEmail, string $token): void
    {
        $this->sendEmailConfirmation(
            $toEmail,
            $token,
            'Confirm your email address',
            'Welcome to Trackspire! Please confirm that this address belongs to you.',
        );
    }

    public function sendEmailChangeConfirmation(UserEmail $toEmail, string $token): void
    {
        $this->sendEmailConfirmation(
            $toEmail,
            $token,
            'Confirm your new email address',
            'You asked to use this address for your Trackspire account. It is only changed once you confirm.',
        );
    }

    public function sendAccountDeletionConfirmation(UserEmail $toEmail, string $token, string $expiresIn): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');

        $this->sendTemplate(
            $toEmail->asString(),
            'Confirm the deletion of your Trackspire account',
            self::TEMPLATE_ACCOUNT_DELETION,
            [
                'CONFIRM_URL' => $appUrl . '/confirm-account-deletion?token=' . urlencode($token),
                'EXPIRES_IN' => $expiresIn,
            ],
        );
    }

    /** The template greets with "there" when no name is sent. */
    public function sendWelcomeEmail(UserEmail $toEmail, ?UserName $name): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');

        $variables = [
            'DASHBOARD_URL' => $appUrl . '/dashboard',
            'DOCS_URL' => self::DOCS_URL,
        ];
        if ($name !== null) {
            $variables['GREETING_NAME'] = htmlspecialchars($name->asString(), ENT_NOQUOTES);
        }

        $this->sendTemplate($toEmail->asString(), 'Welcome to Trackspire', self::TEMPLATE_WELCOME, $variables);
    }

    public function sendSecurityNotice(UserEmail $toEmail, SecurityNotice $notice, DateTimeImmutable $occurredAt): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');

        $this->sendTemplate(
            $toEmail->asString(),
            $notice->getSubject(),
            self::TEMPLATE_SECURITY_NOTICE,
            [
                'HEADLINE' => $notice->getHeadline(),
                // Inserted unescaped by the template, and the message can contain names users chose.
                'MESSAGE' => htmlspecialchars($notice->getMessage(), ENT_NOQUOTES),
                'OCCURRED_AT' => $occurredAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i'),
                'ACCOUNT_URL' => $appUrl . '/dashboard/profile',
            ],
        );
    }

    private function sendEmailConfirmation(UserEmail $toEmail, string $token, string $headline, string $message): void
    {
        $appUrl = $this->envRepo->get('APP_URL', 'http://localhost:5173');

        $this->sendTemplate(
            $toEmail->asString(),
            $headline,
            self::TEMPLATE_EMAIL_CONFIRMATION,
            [
                'HEADLINE' => $headline,
                'MESSAGE' => $message,
                'EMAIL_ADDRESS' => htmlspecialchars($toEmail->asString(), ENT_NOQUOTES),
                'CONFIRM_URL' => $appUrl . '/confirm-email?token=' . urlencode($token),
                'EXPIRES_IN' => self::EMAIL_CONFIRMATION_EXPIRES_IN,
            ],
        );
    }

    private function sendTemplate(string $toEmail, string $subject, string $templateId, array $variables): void
    {
        $fromAddress = $this->envRepo->get('MAIL_FROM_ADDRESS', 'noreply@trackspire.eu');
        $fromName = $this->envRepo->get('MAIL_FROM_NAME', 'Trackspire');

        $this->resend->emails->send([
            'from' => "$fromName <$fromAddress>",
            'to' => [$toEmail],
            'subject' => $subject,
            'template' => [
                'id' => $templateId,
                'variables' => $variables,
            ],
        ]);
    }
}