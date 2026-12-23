<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPlandalfBundle\Form\Type;

use Mautic\CoreBundle\Form\Type\YesNoButtonGroupType;
use MauticPlugin\MauticPlandalfBundle\Markup;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class ConfigType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('plandalf_host', TextType::class, [
            'label' => 'Plandalf host',
            'attr' => ['class'=>'form-control'],
            'help' => "Deadline timers need your shop's own host ending in .plandalf.dev.",
            'help_attr' => ['class'=>'text-muted small'],
            'constraints' => [new Assert\NotBlank(), new Assert\Callback(static function (?string $value, ExecutionContextInterface $context): void {
                if (!Markup::host($value)) {
                    $context->addViolation('Enter a hostname such as shop.plandalf.dev.');
                }
            })],
        ]);
        $builder->add('plandalf_mode', ChoiceType::class, [
            'label'=>'Default mode',
            'choices'=>array_flip(Markup::MODES),
            'attr'=>['class'=>'form-control'],
            'help'=>"For Test, add your site's address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account; without both the checkout is live even when you choose Test.",
            'help_attr'=>['class'=>'text-muted small'],
        ]);
        $builder->add('plandalf_every', YesNoButtonGroupType::class, [
            'label'=>'Load on every page',
            'data'=>(bool) $options['data']['plandalf_every'],
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'plandalfconfig';
    }
}
