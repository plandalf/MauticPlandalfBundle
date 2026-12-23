<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPlandalfBundle\EventSubscriber;

use Mautic\ConfigBundle\ConfigEvents;
use Mautic\ConfigBundle\Event\ConfigBuilderEvent;
use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mautic\EmailBundle\EmailEvents;
use Mautic\EmailBundle\Event\EmailSendEvent;
use Mautic\PageBundle\Event\PageBuilderEvent;
use Mautic\PageBundle\Event\PageDisplayEvent;
use Mautic\PageBundle\PageEvents;
use MauticPlugin\MauticPlandalfBundle\Form\Type\ConfigType;
use MauticPlugin\MauticPlandalfBundle\Tokens;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class PlandalfSubscriber implements EventSubscriberInterface
{
    public function __construct(private CoreParametersHelper $settings)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ConfigEvents::CONFIG_ON_GENERATE => ['config', 0],
            PageEvents::PAGE_ON_BUILD => ['builder', 0],
            PageEvents::PAGE_ON_DISPLAY => ['page', 300],
            EmailEvents::EMAIL_ON_SEND => ['email', 300],
            EmailEvents::EMAIL_ON_DISPLAY => ['email', 300],
        ];
    }

    public function config(ConfigBuilderEvent $event): void
    {
        $event->addForm([
            'bundle'=>'MauticPlandalfBundle',
            'formAlias'=>'plandalfconfig',
            'formType'=>ConfigType::class,
            'parameters'=>(require __DIR__.'/../Config/config.php')['parameters'],
        ]);
    }

    public function builder(PageBuilderEvent $event): void
    {
        $event->addToken('{plandalf:buy|link=course|label=Buy now}', 'Plandalf: Buy button opens a Checkout');
        $event->addToken('{plandalf:checkout|link=course}', 'Plandalf: Inline Checkout takes payment here');
        $event->addToken('{plandalf:timer|timer=spring}', 'Plandalf: Deadline timer shows time remaining');
    }

    public function page(PageDisplayEvent $event): void
    {
        if ($event->getParams() || $event->getPage()->getIsPreferenceCenter()) {
            return;
        }
        $event->setContent(Tokens::page((string) $event->getPage()->getCustomHtml(), $event->getContent(),
            (string) $this->settings->get('plandalf_host', 'admin.plandalf.dev'),
            (string) $this->settings->get('plandalf_mode', 'live'),
            (bool) $this->settings->get('plandalf_every', false)));
    }

    public function email(EmailSendEvent $event): void
    {
        foreach (['Content', 'PlainText', 'Subject'] as $field) {
            $text = $event->{'get'.$field}();
            if (is_string($text) && str_contains($text, '{plandalf:')) {
                $event->{'set'.$field}(Tokens::email($text));
            }
        }
    }
}
