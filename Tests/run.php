<?php

declare(strict_types=1);

use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mautic\EmailBundle\Event\EmailSendEvent;
use Mautic\PageBundle\Entity\Page;
use Mautic\PageBundle\Event\PageBuilderEvent;
use Mautic\PageBundle\Event\PageDisplayEvent;
use MauticPlugin\MauticPlandalfBundle\EventSubscriber\PlandalfSubscriber;
use MauticPlugin\MauticPlandalfBundle\Form\Type\ConfigType;
use MauticPlugin\MauticPlandalfBundle\Markup;
use MauticPlugin\MauticPlandalfBundle\Tokens;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

$root = dirname(__DIR__);
$loader = require (getenv('MAUTIC_ROOT') ?: $root.'/.sandbox').'/vendor/autoload.php';
$loader->addPsr4('MauticPlugin\\MauticPlandalfBundle\\', $root, true);

function check(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Check failed at '.debug_backtrace()[0]['line']);
    }
}

$defaults = (require $root.'/Config/config.php')['parameters'];
$factory = Forms::createFormFactoryBuilder()->addExtension(new ValidatorExtension(Validation::createValidator()))->getFormFactory();
$form = $factory->create(ConfigType::class, $defaults);
$form->submit(['plandalf_host'=>'webflow-review-studio.plandalf.dev', 'plandalf_mode'=>'test', 'plandalf_every'=>'0']);
check($form->isValid());
$container = new ContainerBuilder();
foreach ($form->getData() as $key=>$value) {
    $container->setParameter('mautic.'.$key, $value);
}
$subscriber = new PlandalfSubscriber(new CoreParametersHelper($container));
$builder = new PageBuilderEvent(null);
$subscriber->builder($builder);
$tokens = array_keys($builder->getTokens(false));
check(3 === count($tokens));
$plain = '<html><head></head><body>Aperture School $249</body></html>';
foreach (['present', 'mount', 'promo', 'plain'] as $i=>$attribute) {
    $token = str_replace('course', 'photography-course-bundle-ZJqYbR5lP36', $tokens[$i] ?? 'Course');
    $source = str_replace('</body>', '<p>'.$token.'</p></body>', $plain);
    $page = new Page();
    $page->setCustomHtml($source);
    $event = new PageDisplayEvent($source, $page);
    $subscriber->page($event);
    $html = $event->getContent();
    check(str_contains($html, '$249'));
    if (3 === $i) {
        check($source === $html);
    } else {
        check(str_contains($html, 'data-plandalf-'.$attribute.'="'));
        check(1 === substr_count($html, 'https://webflow-review-studio.plandalf.dev/js/plandalf-sdk.js'));
        check(2 === $i || str_contains($html, 'mode="test"'));
        echo explode('<script>', $html)[0].PHP_EOL;
    }
    $mail = new EmailSendEvent(null, ['content'=>$token, 'plainText'=>$token, 'subject'=>$token]);
    $subscriber->email($mail);
    check(3 === $i || '' === $mail->getContent().$mail->getPlainText().$mail->getSubject());
}
$comment = '<p>'.$tokens[0].'</p>';
check(Tokens::page($plain, $plain.$comment, 'shop.plandalf.dev', 'live', false) === $plain.$comment);
check(str_contains(Tokens::page($plain, $plain, 'shop.plandalf.dev', 'live', true), 'sdk.js'));
foreach (['', 'a..plandalf.dev', 'evil.plandalf.dev/x', 'plandalf.dev'] as $bad) {
    check(!Markup::host($bad));
}
foreach (['', 'a"b', 'https://x.test/', 'no slug'] as $bad) {
    check('' === Markup::render('embed', ['link'=>$bad]));
    check('' === Markup::render('timer', ['timer'=>$bad]));
}
check(!str_contains(Markup::render('checkout', ['link'=>'https://example.org/c/a?x', 'label'=>'<script>', 'css'=>'" onfocus="x']), '<script>'));
$container = new Symfony\Component\DependencyInjection\ContainerBuilder();
(new MauticPlugin\MauticPlandalfBundle\MauticPlandalfBundle())->getContainerExtension()?->load([], $container);
check($container->has(MauticPlugin\MauticPlandalfBundle\EventSubscriber\PlandalfSubscriber::class));
$page = static fn (string $body): string => Tokens::page('<html><body>'.$body.'</body></html>', '<html><body>'.$body.'</body></html>', 'shop.plandalf.dev', 'live', false);
$buy = '{plandalf:buy|link=course|label=Tea &amp; cake}';
foreach (["<p>$buy&nbsp;</p>", "<p>$buy\u{A0}</p>", "<p class=\"a\"> $buy<br></p>", "<div><span>$buy</span></div>"] as $body) {
    check(str_contains($page($body), 'data-plandalf-present="course"') && str_contains($page($body), '>Tea &amp; cake</button>'));
}
foreach (["<!-- <p>$buy</p> -->", "<script>let a = '<p>$buy</p>'</script>", "<textarea><p>$buy</p></textarea>", "<p title=\"$buy\">x</p>"] as $body) {
    check(!str_contains($page($body), 'data-plandalf'));
}
check(str_contains($page("<p>Keep {pagetitle} &eacute;</p><p>$buy</p>"), '<p>Keep {pagetitle} &eacute;</p>'));
check('<html><body><p>a</p></body></html>' === $page('<p>a</p><p>{plandalf:buy|label=x}&nbsp;</p>'));
echo "Passed\n";
