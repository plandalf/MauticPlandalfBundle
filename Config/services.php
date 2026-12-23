<?php

declare(strict_types=1);

use MauticPlugin\MauticPlandalfBundle\EventSubscriber\PlandalfSubscriber;
use MauticPlugin\MauticPlandalfBundle\Form\Type\ConfigType;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services()->defaults()->autowire()->autoconfigure()->public();
    $services->set(PlandalfSubscriber::class);
    $services->set(ConfigType::class);
};
